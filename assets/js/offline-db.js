/**
 * OfflineDB - IndexedDB wrapper para productos offline y cola de sincronización
 */
const OfflineDB = (function () {
    const DB_NAME = 'pv_offline';
    const DB_VERSION = 1;
    const STORE_PRODUCTOS = 'productos';
    const STORE_SYNC_QUEUE = 'sync_queue';
    const STORE_META = 'meta';
    let db = null;

    function open() {
        return new Promise((resolve, reject) => {
            if (db) { resolve(db); return; }
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = function (e) {
                const database = e.target.result;
                if (!database.objectStoreNames.contains(STORE_PRODUCTOS)) {
                    const store = database.createObjectStore(STORE_PRODUCTOS, { keyPath: 'codigoprod' });
                    store.createIndex('nombre', 'nombre', { unique: false });
                    store.createIndex('codbar', 'codbar', { unique: false });
                }
                if (!database.objectStoreNames.contains(STORE_SYNC_QUEUE)) {
                    const qStore = database.createObjectStore(STORE_SYNC_QUEUE, { keyPath: 'id', autoIncrement: true });
                    qStore.createIndex('timestamp', 'timestamp', { unique: false });
                }
                if (!database.objectStoreNames.contains(STORE_META)) {
                    database.createObjectStore(STORE_META, { keyPath: 'key' });
                }
            };
            req.onsuccess = function (e) { db = e.target.result; resolve(db); };
            req.onerror = function (e) { reject(e.target.error); };
        });
    }

    function tx(storeName, mode) {
        return db.transaction(storeName, mode).objectStore(storeName);
    }

    // --- Productos ---
    function guardarProductos(productos) {
        return open().then(database => {
            return new Promise((resolve, reject) => {
                const transaction = database.transaction(STORE_PRODUCTOS, 'readwrite');
                const store = transaction.objectStore(STORE_PRODUCTOS);
                productos.forEach(p => store.put(p));
                transaction.oncomplete = () => resolve();
                transaction.onerror = e => reject(e.target.error);
            });
        });
    }

    function obtenerProductos() {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_PRODUCTOS, 'readonly');
                const req = store.getAll();
                req.onsuccess = () => resolve(req.result);
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function obtenerProducto(codigoprod) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_PRODUCTOS, 'readonly');
                const req = store.get(codigoprod);
                req.onsuccess = () => resolve(req.result);
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function guardarProducto(producto) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_PRODUCTOS, 'readwrite');
                const req = store.put(producto);
                req.onsuccess = () => resolve();
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function eliminarProducto(codigoprod) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_PRODUCTOS, 'readwrite');
                const req = store.delete(codigoprod);
                req.onsuccess = () => resolve();
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function contarProductos() {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_PRODUCTOS, 'readonly');
                const req = store.count();
                req.onsuccess = () => resolve(req.result);
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function buscarProductos(campo) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_PRODUCTOS, 'readonly');
                const req = store.getAll();
                req.onsuccess = () => {
                    const term = campo.toLowerCase().trim();
                    if (!term) { resolve(req.result); return; }
                    const filtered = req.result.filter(p =>
                        (p.nombre && p.nombre.toLowerCase().includes(term)) ||
                        (p.codbar && p.codbar.includes(term)) ||
                        (String(p.codigoprod) === term)
                    );
                    resolve(filtered);
                };
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    // --- Cola de sincronización ---
    function agregarACola(accion) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_SYNC_QUEUE, 'readwrite');
                accion.timestamp = Date.now();
                const req = store.add(accion);
                req.onsuccess = () => resolve(req.result);
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function obtenerCola() {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_SYNC_QUEUE, 'readonly');
                const req = store.getAll();
                req.onsuccess = () => resolve(req.result);
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function limpiarCola() {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const transaction = db.transaction(STORE_SYNC_QUEUE, 'readwrite');
                const store = transaction.objectStore(STORE_SYNC_QUEUE);
                store.clear();
                transaction.oncomplete = () => resolve();
                transaction.onerror = e => reject(e.target.error);
            });
        });
    }

    function eliminarDeCola(id) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_SYNC_QUEUE, 'readwrite');
                const req = store.delete(id);
                req.onsuccess = () => resolve();
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    // --- Meta (para控制同步状态) ---
    function setMeta(key, value) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_META, 'readwrite');
                const req = store.put({ key, value, updated: Date.now() });
                req.onsuccess = () => resolve();
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    function getMeta(key) {
        return open().then(() => {
            return new Promise((resolve, reject) => {
                const store = tx(STORE_META, 'readonly');
                const req = store.get(key);
                req.onsuccess = () => resolve(req.result ? req.result.value : null);
                req.onerror = e => reject(e.target.error);
            });
        });
    }

    return {
        open,
        guardarProductos,
        obtenerProductos,
        obtenerProducto,
        guardarProducto,
        eliminarProducto,
        contarProductos,
        buscarProductos,
        agregarACola,
        obtenerCola,
        limpiarCola,
        eliminarDeCola,
        setMeta,
        getMeta
    };
})();
