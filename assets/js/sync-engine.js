/**
 * SyncEngine - Sincronización automática offline/online para productos
 * Incluye verificación de conexión a base de datos MySQL
 */
const SyncEngine = (function () {
    let isSyncing = false;
    let syncIntervalId = null;
    let dbCheckIntervalId = null;
    let dbConnected = true; // asumir conectado al inicio
    let lastDBError = null;
    let notificarDBError = true; // controlar si ya se mostró la notificación

    const SYNC_INTERVAL = 15000;
    const DB_CHECK_INTERVAL = 30000; // chequear DB cada 30 segundos
    const SYNC_URL = '../backend/sync_productos.php';
    const CATALOG_URL = '../backend/obtener_productos_json.php';
    const PING_URL = '../backend/ping_db.php';

    // --- Estado de conexión de red ---
    function isOnline() {
        return navigator.onLine;
    }

    // --- Estado de conexión a la DB ---
    function isDBConnected() {
        return dbConnected;
    }

    function getLastError() {
        return lastDBError;
    }

    // --- Verificar conexión a la base de datos ---
    function checkDBConnection() {
        return fetch(PING_URL, { method: 'GET', cache: 'no-store' })
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(data => {
                if (data.status === 'ok') {
                    if (!dbConnected) {
                        // Se recuperó la conexión a la DB
                        dbConnected = true;
                        lastDBError = null;
                        notificarDBError = true;
                        console.log('SyncEngine: Conexión a base de datos restaurada');
                        document.dispatchEvent(new CustomEvent('db:restored'));
                    }
                    return true;
                }
                throw new Error(data.message || 'DB no disponible');
            })
            .catch(err => {
                if (dbConnected) {
                    // Se perdió la conexión a la DB
                    dbConnected = false;
                    lastDBError = err.message || 'Error de conexión';
                    console.error('SyncEngine: Error de conexión a la DB:', err.message);

                    // Notificar al usuario solo una vez
                    if (notificarDBError) {
                        notificarDBError = false;
                        mostrarNotificacionDB('Sin conexión a la base de datos. Los datos se guardarán localmente.', 'error');
                        document.dispatchEvent(new CustomEvent('db:error', { detail: { message: err.message } }));
                    }
                }
                return false;
            });
    }

    // --- Notificación visual de error de DB ---
    function mostrarNotificacionDB(mensaje, tipo) {
        // Crear notificación toast si no existe
        let container = document.getElementById('sync-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'sync-toast-container';
            container.style.cssText = 'position:fixed;top:50px;right:10px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = 'sync-toast sync-toast-' + tipo;
        toast.innerHTML = '<strong>' + (tipo === 'error' ? '⚠️ Error de DB' : '✅ DB Conectada') + '</strong><br>' + mensaje;
        toast.style.cssText = 'padding:12px 16px;border-radius:8px;color:#fff;font-size:0.85em;max-width:320px;box-shadow:0 4px 12px rgba(0,0,0,0.3);animation:toastIn 0.3s ease;cursor:pointer;';

        if (tipo === 'error') {
            toast.style.backgroundColor = '#dc3545';
        } else {
            toast.style.backgroundColor = '#198754';
        }

        toast.addEventListener('click', () => {
            toast.style.animation = 'toastOut 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        });

        container.appendChild(toast);

        // Auto-ocultar después de 8 segundos
        setTimeout(() => {
            if (toast.parentNode) {
                toast.style.animation = 'toastOut 0.3s ease forwards';
                setTimeout(() => toast.remove(), 300);
            }
        }, 8000);
    }

    // --- Carga inicial del catálogo ---
    function cargarCatalogoCompleto() {
        return fetch(CATALOG_URL)
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(data => {
                if (data.status !== 'success') throw new Error(data.message || 'Error cargando catálogo');
                return OfflineDB.guardarProductos(data.productos)
                    .then(() => OfflineDB.setMeta('lastSync', Date.now()))
                    .then(() => data.productos);
            });
    }

    // --- Sincronización de cola de cambios ---
    function sincronizarCola() {
        if (isSyncing || !isOnline() || !dbConnected) return Promise.resolve();
        isSyncing = true;

        return OfflineDB.obtenerCola()
            .then(cola => {
                if (cola.length === 0) {
                    isSyncing = false;
                    return { procesados: 0 };
                }

                return fetch(SYNC_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ cambios: cola })
                })
                .then(r => {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(data => {
                    if (data.status !== 'success') throw new Error(data.message || 'Error en sync');

                    return OfflineDB.limpiarCola()
                        .then(() => {
                            if (data.productos_actualizados && data.productos_actualizados.length > 0) {
                                return OfflineDB.guardarProductos(data.productos_actualizados);
                            }
                        })
                        .then(() => OfflineDB.setMeta('lastSync', Date.now()))
                        .then(() => {
                            isSyncing = false;
                            return data;
                        });
                })
                .catch(err => {
                    isSyncing = false;
                    console.error('SyncEngine: Error en sincronización:', err);
                    throw err;
                });
            });
    }

    // --- Auto-sync periódico ---
    function startAutoSync() {
        if (syncIntervalId) return;
        syncIntervalId = setInterval(() => {
            if (isOnline() && dbConnected) {
                sincronizarCola().catch(() => {});
            }
        }, SYNC_INTERVAL);
    }

    function stopAutoSync() {
        if (syncIntervalId) {
            clearInterval(syncIntervalId);
            syncIntervalId = null;
        }
    }

    // --- Chequeo periódico de DB ---
    function startDBCheck() {
        if (dbCheckIntervalId) return;
        dbCheckIntervalId = setInterval(() => {
            checkDBConnection();
        }, DB_CHECK_INTERVAL);
    }

    function stopDBCheck() {
        if (dbCheckIntervalId) {
            clearInterval(dbCheckIntervalId);
            dbCheckIntervalId = null;
        }
    }

    // --- Sync al recuperar conexión de red ---
    function syncOnReconnect() {
        window.addEventListener('online', () => {
            console.log('SyncEngine: Red recuperada, verificando DB...');
            checkDBConnection().then(ok => {
                if (ok) {
                    sincronizarCola()
                        .then(data => {
                            if (data && data.procesados > 0) {
                                console.log('SyncEngine: Sync completado:', data.procesados, 'cambios aplicados');
                                document.dispatchEvent(new CustomEvent('sync:completed', { detail: data }));
                            }
                        })
                        .catch(err => console.error('SyncEngine: Error al reconectar:', err));
                }
            });
        });

        window.addEventListener('offline', () => {
            console.log('SyncEngine: Red perdida');
            actualizarIndicador();
        });
    }

    // --- Estado de la cola ---
    function contarColaPendiente() {
        return OfflineDB.obtenerCola().then(cola => cola.length);
    }

    // --- UI: Indicador de estado ---
    function actualizarIndicador() {
        const indicator = document.getElementById('sync-indicator');
        if (!indicator) return;

        if (!isOnline()) {
            indicator.className = 'sync-indicator offline';
            indicator.title = 'Sin conexión a red - Los cambios se guardarán localmente';
            indicator.innerHTML = '<span class="sync-dot offline"></span> Sin Red';
        } else if (!dbConnected) {
            indicator.className = 'sync-indicator db-error';
            indicator.title = 'Conectado a red pero sin acceso a la base de datos';
            indicator.innerHTML = '<span class="sync-dot db-error"></span> Sin DB';
        } else {
            contarColaPendiente().then(pendientes => {
                if (pendientes > 0) {
                    indicator.className = 'sync-indicator syncing';
                    indicator.title = pendientes + ' cambios pendientes de sincronizar';
                    indicator.innerHTML = '<span class="sync-dot syncing"></span> Sync (' + pendientes + ')';
                } else {
                    indicator.className = 'sync-indicator online';
                    indicator.title = 'Conectado y sincronizado';
                    indicator.innerHTML = '<span class="sync-dot online"></span> Online';
                }
            });
        }
    }

    // --- Inicialización ---
    function init() {
        // Agregar estilos de toast dinámicamente
        const style = document.createElement('style');
        style.textContent = '@keyframes toastIn{from{opacity:0;transform:translateX(50px)}to{opacity:1;transform:translateX(0)}}@keyframes toastOut{from{opacity:1;transform:translateX(0)}to{opacity:0;transform:translateX(50px)}}';
        document.head.appendChild(style);

        return OfflineDB.open()
            .then(() => checkDBConnection())
            .then(() => OfflineDB.contarProductos())
            .then(count => {
                if (count === 0 && isOnline() && dbConnected) {
                    console.log('SyncEngine: Base local vacía, descargando catálogo completo...');
                    return cargarCatalogoCompleto();
                }
                return null;
            })
            .then(() => {
                startAutoSync();
                startDBCheck();
                syncOnReconnect();
                actualizarIndicador();
                setInterval(actualizarIndicador, 5000);
            });
    }

    return {
        init,
        isOnline,
        isDBConnected,
        getLastError,
        checkDBConnection,
        cargarCatalogoCompleto,
        sincronizarCola,
        contarColaPendiente,
        actualizarIndicador,
        startAutoSync,
        stopAutoSync,
        startDBCheck,
        stopDBCheck
    };
})();
