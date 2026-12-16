document.addEventListener("DOMContentLoaded", function () {

    // --- FUNCIONES OFFLINE ---
    function isOfflineMode() {
        return typeof SyncEngine !== 'undefined' && !SyncEngine.isOnline();
    }

    function renderTablaOffline(productos, totalFiltro, totalRegistros) {
        let html = '';
        if (productos.length === 0) {
            html = '<tr><td colspan="12">Sin resultados</td></tr>';
        } else {
            productos.forEach(row => {
                let tr = 'data-id="' + (row.codigoprod || '') + '" ';
                tr += 'data-nombre="' + (row.nombre || '').replace(/"/g, '&quot;') + '" ';
                tr += 'data-costo="' + (row.costo || 0) + '" ';
                tr += 'data-precio1="' + (row.precio1 || 0) + '" ';
                tr += 'data-codbar="' + (row.codbar || '').replace(/"/g, '&quot;') + '" ';
                tr += 'data-anotacion="' + (row.anotacion || '').replace(/"/g, '&quot;') + '" ';
                tr += 'data-selecc="' + (row.selecc || 0) + '" ';

                html += '<tr ' + tr + '>';
                html += '<td class="puntero-celda"></td>';
                html += '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary camera-btn" data-codigo="' + (row.codigoprod || '') + '" data-nombre="' + (row.nombre || '').replace(/"/g, '&quot;') + '" data-foto="' + (row.foto || '').replace(/"/g, '&quot;') + '">📸</button></td>';
                html += '<td contenteditable="true" data-col="CODNUMERI" data-id="' + (row.codigoprod || '') + '">' + (row.CODNUMERI || '') + '</td>';
                html += '<td>' + (row.codigoprod || '') + '</td>';
                html += '<td contenteditable="true" data-col="nombre" data-id="' + (row.codigoprod || '') + '">' + (row.nombre || '') + '</td>';
                html += '<td contenteditable="true" data-col="precio1" data-id="' + (row.codigoprod || '') + '">' + numberFormat((row.precio1 || 0)) + '</td>';
                html += '<td contenteditable="true" data-col="codbar" data-id="' + (row.codigoprod || '') + '">' + (row.codbar || '') + '</td>';
                html += '<td class="text-center"><input type="checkbox" class="form-check-input selecc-checkbox" data-id="' + (row.codigoprod || '') + '" ' + (row.selecc == 1 ? 'checked' : '') + '></td>';
                html += '<td contenteditable="true" data-col="costo" data-id="' + (row.codigoprod || '') + '">' + numberFormat(row.costo || 0) + '</td>';
                html += '<td contenteditable="true" data-col="anotacion" data-id="' + (row.codigoprod || '') + '">' + (row.anotacion || '') + '</td>';
                html += '<td data-col="foto" data-id="' + (row.codigoprod || '') + '">' + (row.foto || '') + '</td>';
                html += '</tr>';
            });
        }
        contentTbody.innerHTML = html;
        lblTotal.innerHTML = 'Mostrando ' + totalFiltro + ' de ' + totalRegistros + ' registros';
        navPaginacion.innerHTML = '';

        const firstRow = contentTbody.querySelector('tr');
        if (firstRow && !firstRow.querySelector('td[colspan]')) {
            setPointer(firstRow);
        }
    }

    function numberFormat(num) {
        return Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function procesarColaOffline() {
        if (typeof SyncEngine !== 'undefined' && SyncEngine.isOnline()) {
            SyncEngine.sincronizarCola()
                .then(data => {
                    if (data && data.procesados > 0) {
                        document.dispatchEvent(new CustomEvent('sync:completed', { detail: data }));
                    }
                })
                .catch(() => {});
        }
    }

    // --- ELEMENTOS DEL DOM ---
    const busquedaCodigoProdInput = document.getElementById("busqueda_codigoprod");
    const busquedaCodigoBarInput = document.getElementById("busqueda_codbar");
    const campoBusquedaInput = document.getElementById("campo");
    const numRegistrosSelect = document.getElementById("num_registros");
    const filtroSeleccHeader = document.getElementById("filtro-selecc");
    const contentTbody = document.getElementById("content");
    const lblTotal = document.getElementById("lbl-total");
    const navPaginacion = document.getElementById("nav-paginacion");

    // Estado: fila actualmente seleccionada (puntero)
    let selectedRow = null;

    // Botones
    const btnLimpiar = document.getElementById("btn-limpiar");
    const btnDuplicar = document.getElementById("btn-duplicar");
    const btnLectorCodbar = document.getElementById("btn-lector-codbar");
    const btnImprimir = document.getElementById("btn-imprimir");
    const btnEtiquetas = document.getElementById("btn-etiquetas");
    const btnResetSelecc = document.getElementById("btn-reset-selecc");

    // --- DIAGNÓSTICO RÁPIDO ---
    (function runDiagnostics() {
        console.group('productos.js diagnostics');
        try {
            console.log('LectorCodigoBarras disponible:', typeof LectorCodigoBarras !== 'undefined');
        } catch (e) {
            console.log('LectorCodigoBarras disponible: (error comprobando)', e);
        }

        console.log('Elementos clave presentes:', {
            btnLectorCodbar: !!btnLectorCodbar,
            lectorModal: !!document.getElementById('lectorModal'),
            lectorScriptTag: !!document.querySelector('script[src*="lector_codbar.js"]')
        });

        if (typeof LectorCodigoBarras === 'undefined') {
            console.warn('Aviso: `LectorCodigoBarras` no está definido. Verifica que `lector_codbar.js` se cargue antes de `productos.js`.');
        }
        if (!btnLectorCodbar) console.warn('Aviso: botón `btn-lector-codbar` no encontrado en el DOM.');
        console.groupEnd();
    })();

    // Modales
    const editaModalEl = document.getElementById('editaModal');
    const nuevoModalEl = document.getElementById('nuevoModal');
    const eliminaModalEl = document.getElementById('eliminaModal');
    const alertaModal = new bootstrap.Modal(document.getElementById('alertaModal'));
    const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
    const editaModal = editaModalEl ? new bootstrap.Modal(editaModalEl) : null;
    const nuevoModal = nuevoModalEl ? new bootstrap.Modal(nuevoModalEl) : null;

    // Asegurarse de que el foco se reinicie al cerrar los modales para evitar problemas de accesibilidad
    const alertaModalElement = document.getElementById('alertaModal');
    if (alertaModalElement) {
        alertaModalElement.addEventListener('hidden.bs.modal', function () {
            document.body.focus();
        });
    }

    // Formularios
    const formEdita = document.getElementById('form-edita');
    const formNuevo = document.getElementById('form-nuevo');

    // Lógica para mostrar longitud de anotación en modales
    function setupAnotacionLongitud(inputId, countId) {
        const input = document.getElementById(inputId);
        const count = document.getElementById(countId);
        if (input && count) {
            const updateCount = () => {
                count.textContent = input.value.length;
                count.style.display = 'inline-block';
            };
            input.addEventListener('focus', updateCount);
            input.addEventListener('click', updateCount);
            input.addEventListener('input', updateCount);
            input.addEventListener('blur', () => {
                // Opcional: ocultar al perder el foco si se desea, 
                // pero el usuario pidió "al hacer click", así que lo dejamos visible mientras edita.
            });
        }
    }

    setupAnotacionLongitud('edita-anotacion', 'edita-anotacion-longitud');
    setupAnotacionLongitud('nuevo-anotacion', 'nuevo-anotacion-longitud');

    // Inputs ocultos para estado
    const paginaInput = document.getElementById("pagina");
    const orderColInput = document.getElementById("orderCol");
    const orderTypeInput = document.getElementById("orderType");
    const filtroSeleccActivoInput = document.getElementById("filtroSeleccActivo");

    // --- FUNCIONES DE UTILIDAD (MODALES) ---
    function mostrarAlerta(mensaje) {
        document.getElementById('alertaModalBody').textContent = mensaje;
        alertaModal.show();
    }

    function mostrarConfirmacion(mensaje, callback) {
        document.getElementById('confirmModalBody').textContent = mensaje;
        const btnAceptar = document.getElementById('confirmModalBtnAceptar');

        // Clonar y reemplazar el botón para eliminar listeners anteriores
        const nuevoBtnAceptar = btnAceptar.cloneNode(true);
        btnAceptar.parentNode.replaceChild(nuevoBtnAceptar, btnAceptar);

        nuevoBtnAceptar.addEventListener('click', () => {
            callback();
            confirmModal.hide();
        });
        confirmModal.show();
    }

    // --- LÓGICA PRINCIPAL DE DATOS (FETCH) ---
    function getData(isPolling = false) {
        let savedSelectedId = null;
        if (isPolling && selectedRow) {
            savedSelectedId = selectedRow.dataset.id;
        }
        var activeEl = document.activeElement;

        // --- Modo offline: leer de IndexedDB ---
        if (isOfflineMode()) {
            const campo = campoBusquedaInput ? campoBusquedaInput.value.trim() : '';
            const busquedaCod = busquedaCodigoProdInput ? busquedaCodigoProdInput.value.trim() : '';
            const busquedaBar = busquedaCodigoBarInput ? busquedaCodigoBarInput.value.trim() : '';

            let promise;
            if (busquedaCod) {
                promise = OfflineDB.contarProductos().then(() => OfflineDB.obtenerProductos())
                    .then(prods => prods.filter(p => String(p.codigoprod) === busquedaCod));
            } else if (busquedaBar) {
                promise = OfflineDB.obtenerProductos()
                    .then(prods => prods.filter(p => p.codbar === busquedaBar));
            } else if (campo) {
                promise = OfflineDB.buscarProductos(campo);
            } else {
                promise = OfflineDB.obtenerProductos();
            }

            promise.then(productos => {
                const total = productos.length;
                const limit = numRegistrosSelect ? parseInt(numRegistrosSelect.value) : 10;
                const pagina = paginaInput ? parseInt(paginaInput.value) || 1 : 1;
                const start = (pagina - 1) * limit;
                const paginados = productos.slice(start, start + limit);

                // Filtro selecc
                const filtroSelecc = filtroSeleccActivoInput ? filtroSeleccActivoInput.value : '0';
                let filtrados = paginados;
                let totalFiltro = total;
                if (filtroSelecc === '1') {
                    filtrados = paginados.filter(p => p.selecc == 1);
                    totalFiltro = productos.filter(p => p.selecc == 1).length;
                }

                renderTablaOffline(filtrados, totalFiltro, total);

                if (!isPolling || (isPolling && !savedSelectedId)) {
                    const firstRow = contentTbody.querySelector('tr');
                    if (firstRow && !firstRow.querySelector('td[colspan]')) {
                        setPointer(firstRow);
                    }
                }
                if (isPolling && savedSelectedId) {
                    seleccionarFilaPorCodigo(savedSelectedId);
                }
                if (activeEl && (activeEl === campoBusquedaInput || activeEl === busquedaCodigoProdInput || activeEl === busquedaCodigoBarInput)) {
                    activeEl.focus();
                }
            });

            document.dispatchEvent(new CustomEvent('productos:tableUpdated'));
            return;
        }

        // --- Modo online: fetch al servidor ---
        let formaData = new FormData();
        formaData.append('campo', campoBusquedaInput ? campoBusquedaInput.value : '');
        formaData.append('busqueda_codigoprod', busquedaCodigoProdInput ? busquedaCodigoProdInput.value : '');
        formaData.append('busqueda_codbar', busquedaCodigoBarInput ? busquedaCodigoBarInput.value : '');
        formaData.append('registros', numRegistrosSelect ? numRegistrosSelect.value : 10);
        formaData.append('pagina', (paginaInput ? paginaInput.value : 1) || 1);
        formaData.append('orderCol', orderColInput ? orderColInput.value : '');
        formaData.append('orderType', orderTypeInput ? orderTypeInput.value : '');
        formaData.append('filtro_selecc', filtroSeleccActivoInput ? filtroSeleccActivoInput.value : '0');

        fetch("../backend/load.php", {
            method: "POST",
            body: formaData
        })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(`Servidor respondió con estado ${response.status}. ${text.substring(0, 100)}`);
                    });
                }
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Error al parsear JSON:', text);
                        throw new Error('La respuesta del servidor no tiene un formato válido (JSON).');
                    }
                });
            })
            .then(data => {
                if (data && data.status && data.status === 'error') {
                    console.error('load.php error:', data.detail || data.message || data);
                    mostrarAlerta('Error al cargar datos: ' + (data.detail || data.message || 'Error interno'));
                    return;
                }
                if (!data || typeof data.data !== 'string') {
                    console.error('Respuesta inesperada de load.php:', data);
                    mostrarAlerta('Respuesta inesperada del servidor al cargar datos.');
                    return;
                }

                contentTbody.innerHTML = data.data;
                lblTotal.innerHTML = `Mostrando ${data.totalFiltro} de ${data.totalRegistros} registros`;
                navPaginacion.innerHTML = data.paginacion;

                if (data.data.includes('Sin resultados') && parseInt(paginaInput.value) !== 1) {
                    nextPage(1);
                } else if (!isPolling || (isPolling && !savedSelectedId)) {
                    const firstRow = contentTbody.querySelector('tr');
                    if (firstRow && !firstRow.querySelector('td[colspan]')) {
                        setPointer(firstRow);
                    }
                }

                if (isPolling && savedSelectedId) {
                    seleccionarFilaPorCodigo(savedSelectedId);
                }

                if (activeEl && (activeEl === campoBusquedaInput || activeEl === busquedaCodigoProdInput || activeEl === busquedaCodigoBarInput)) {
                    activeEl.focus();
                }
            })
            .catch(err => {
                console.error('Error al cargar los datos:', err);
                if (!isPolling) {
                    mostrarAlerta('Error de conexión al cargar datos. Revisa la consola.');
                }
            });

        document.dispatchEvent(new CustomEvent('productos:tableUpdated'));
    }

    // --- FUNCIONES DE LA TABLA (PAGINACIÓN, ORDEN, PUNTERO) ---
    window.nextPage = function (pagina) {
        paginaInput.value = pagina;
        getData();
    }

    function ordenar(e) {
        let elemento = e.target;
        document.querySelectorAll(".sort").forEach(col => {
            if (col !== elemento) col.classList.remove("asc", "desc");
        });

        const orderType = elemento.classList.contains("asc") ? "desc" : "asc";
        elemento.classList.remove("asc", "desc");
        elemento.classList.add(orderType);

        orderColInput.value = elemento.cellIndex;
        orderTypeInput.value = orderType;
        getData();
    }

    function resetPagina() {
        paginaInput.value = 1;
        getData();
    }

    function clearPointer() {
        document.querySelectorAll('#content .puntero-celda').forEach(cell => cell.innerHTML = '');
        document.querySelectorAll('#content tr').forEach(r => r.classList.remove('table-active'));
        selectedRow = null;


    }

    function setPointer(row) {
        clearPointer();
        const pointerCell = row.querySelector('.puntero-celda');
        if (pointerCell) {
            pointerCell.innerHTML = '➤';
        }
        selectedRow = row;
        row.classList.add('table-active');
    }

    // --- MANEJO DE EVENTOS DE LA INTERFAZ ---

    // Filtros y búsqueda
    if (campoBusquedaInput) {
        campoBusquedaInput.addEventListener("keyup", resetPagina);
        campoBusquedaInput.addEventListener("focus", stopPolling);
        campoBusquedaInput.addEventListener("blur", function () {
            startPolling();
        });
    }
    if (busquedaCodigoProdInput) busquedaCodigoProdInput.addEventListener("keyup", resetPagina);
    if (busquedaCodigoBarInput) busquedaCodigoBarInput.addEventListener("keyup", resetPagina);
    if (numRegistrosSelect) numRegistrosSelect.addEventListener("change", resetPagina);

    if (filtroSeleccHeader) {
        filtroSeleccHeader.addEventListener("click", function () {
            const icono = document.getElementById("filtro-selecc-icono");
            if (filtroSeleccActivoInput && filtroSeleccActivoInput.value === "1") {
                filtroSeleccActivoInput.value = "0";
                if (icono) icono.innerHTML = "";
            } else {
                if (filtroSeleccActivoInput) filtroSeleccActivoInput.value = "1";
                if (icono) icono.innerHTML = " &#128279;";
            }
            resetPagina();
        });
    }

    // Botones de acción
    if (btnLimpiar) {
        btnLimpiar.addEventListener("click", function () {
            if (busquedaCodigoProdInput) busquedaCodigoProdInput.value = "";
            if (busquedaCodigoBarInput) busquedaCodigoBarInput.value = "";
            if (campoBusquedaInput) campoBusquedaInput.value = "";
            resetPagina();
        });
    }

    // Función auxiliar para seleccionar la fila por código de producto (Accesible globalmente)
    function seleccionarFilaPorCodigo(codigo) {
        const filas = contentTbody.querySelectorAll('tr');
        // Quitar puntero previo
        filas.forEach(f => {
            const primeraCelda = f.querySelector('td');
            if (primeraCelda) primeraCelda.innerHTML = '';
            f.classList.remove('table-active');
        });

        for (const fila of filas) {
            const cellCode = fila.dataset.id; // Uso más seguro con dataset.id
            if (cellCode === codigo) {
                // marcar visualmente
                fila.classList.add('table-active');
                const primera = fila.querySelector('td');
                if (primera) primera.innerHTML = '<span class="puntero-celda">▶</span>';
                // setear selectedRow global para otras acciones
                selectedRow = fila;
                // asegurar visibilidad
                fila.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // opcional: poner foco en el primer botón dentro de la fila (si existe)
                const boton = fila.querySelector('button, a, input');
                if (boton) boton.focus();
                return true;
            }
        }
        return false;
    }

    btnDuplicar.addEventListener("click", function () {

        if (!selectedRow || selectedRow.querySelector('td[colspan]')) {
            mostrarAlerta("Por favor, seleccione un producto de la tabla para duplicar.");
            return;
        }

        const id_duplicar = selectedRow.dataset.id;
        
        if (!id_duplicar) {
            mostrarAlerta("Error: no se pudo obtener el ID del producto a duplicar.");
            return;
        }

        // --- Modo offline ---
        if (isOfflineMode()) {
            OfflineDB.obtenerProducto(parseInt(id_duplicar)).then(prod => {
                if (!prod) {
                    mostrarAlerta("Producto no encontrado en la base local.");
                    return;
                }
                const tempId = -(Date.now());
                const copia = Object.assign({}, prod, { codigoprod: tempId });
                return OfflineDB.guardarProducto(copia)
                    .then(() => OfflineDB.agregarACola({ tipo: 'crear', temp_id: tempId, datos: copia }))
                    .then(() => {
                        mostrarAlerta('Producto duplicado offline. Se sincronizará al conectar.');
                        getData();
                    });
            });
            return;
        }

        // --- Modo online ---
        let formaData = new FormData();
        formaData.append('id_duplicar', id_duplicar);

        fetch('../backend/crear_registro.php', {
            method: 'POST',
            body: formaData
        })
            .then(response => {
                if (!response.ok) return response.text().then(t => { throw new Error('HTTP ' + response.status + ' - ' + t); });
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    const new_id = data.new_id ? String(data.new_id) : null;
                    
                    if (new_id) {
                        const onUpdated = () => {
                            seleccionarFilaPorCodigo(new_id);
                            document.removeEventListener('productos:tableUpdated', onUpdated);
                        };
                        document.addEventListener('productos:tableUpdated', onUpdated);
                    }

                    getData();
                    
                    if (new_id) {
                        setTimeout(() => {
                            seleccionarFilaPorCodigo(new_id);
                            document.removeEventListener('productos:tableUpdated', () => {});
                        }, 700);
                    }

                    mostrarAlerta(data.message || 'Producto duplicado con éxito.');
                } else {
                    mostrarAlerta(data.message || 'Error al duplicar el producto.');
                }
            })
            .catch(err => {
                console.error('Error al duplicar:', err);
                mostrarAlerta('Error de conexión al duplicar el producto. ' + (err.message || ''));
            });

    });



    btnResetSelecc.addEventListener("click", function () {
        const mensaje = "¿Está seguro de que desea poner a cero la columna 'selecc' para todos los registros?";
        mostrarConfirmacion(mensaje, () => {
            fetch('../backend/reset_selecc.php', {
                method: 'POST'
            })
                .then(response => response.json())
                .then(data => {
                    mostrarAlerta(data.message || (data.status === 'success' ? "Operación completada." : "Ocurrió un error."));
                    if (data.status === 'success') {
                        getData();
                    }
                })
                .catch(err => {
                    console.error(err);
                    mostrarAlerta("Hubo un error de red.");
                });
        });
    });

    // Impresión
    btnImprimir.addEventListener("click", function () {
        const tablaContainer = document.querySelector(".table-responsive").cloneNode(true);
        const printArea = document.getElementById("print-area");
        printArea.innerHTML = "";
        printArea.appendChild(tablaContainer);
        window.print();
    });

    btnEtiquetas.addEventListener("click", function () {
        var filas = document.querySelectorAll("#content tr");
        var ids = {};

        var labelsHtml = '<html><head><meta charset="utf-8"><title>Etiquetas</title>';
        labelsHtml += '<style>';
        labelsHtml += 'body { margin: 0; padding: 10px; }';
        labelsHtml += '.label-print-container { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0; width: 100%; }';
        labelsHtml += '.label-item { border: 1px solid #000; padding: 10px; text-align: center; font-family: Arial, sans-serif; page-break-inside: avoid; }';
        labelsHtml += '.label-code { text-align: left; font-size: 22pt; }';
        labelsHtml += '.label-name { font-weight: bold; font-size: 16pt; text-transform: uppercase; margin: 10px 0; min-height: 50px; }';
        labelsHtml += '.label-price { font-weight: bold; font-size: 22pt; text-align: right; }';
        labelsHtml += '@media print { body { margin: 0; padding: 10px; } }';
        labelsHtml += '</style></head><body>';
        labelsHtml += '<div class="label-print-container">';

        filas.forEach(function(fila) {
            if (fila.cells.length > 4 && !fila.querySelector('td[colspan]')) {
                var id = fila.dataset.id;
                if (id && ids[id]) return;
                if (id) ids[id] = true;
                labelsHtml +=
                    '<div class="label-item">' +
                        '<div class="label-code">' + fila.cells[2].textContent + '</div>' +
                        '<div class="label-name">' + fila.cells[3].textContent + '</div>' +
                        '<div class="label-price">' + fila.cells[4].textContent + '</div>' +
                    '</div>';
            }
        });

        labelsHtml += '</div></body></html>';

        var win = window.open('', '_blank');
        win.document.write(labelsHtml);
        win.document.close();
        win.focus();
        win.print();
    });

    // --- MANEJO DE EVENTOS DE LA TABLA ---

    // Click en fila para poner puntero
    contentTbody.addEventListener('click', event => {
        const clickedRow = event.target.closest('tr');
        if (clickedRow && !clickedRow.querySelector('td[colspan]')) {
            setPointer(clickedRow);

            // Actualizar el preview de la foto
            // El código relacionado con la vista previa de la foto se ha eliminado.

        }
    });

    // Doble click en fila para abrir modal de edición
    contentTbody.addEventListener('dblclick', event => {
        const clickedRow = event.target.closest('tr');
        if (clickedRow && !clickedRow.querySelector('td[colspan]')) {
            if (editaModal) {
                // Poblar el formulario con los datos de la fila
                const form = document.getElementById('form-edita');
                form.querySelector('#edita-id').value = clickedRow.dataset.id;
                form.querySelector('#edita-nombre').value = clickedRow.dataset.nombre;
                form.querySelector('#edita-precio1').value = clickedRow.dataset.precio1;
                form.querySelector('#edita-codbar').value = clickedRow.dataset.codbar;
                form.querySelector('#edita-costo').value = clickedRow.dataset.costo;
                form.querySelector('#edita-anotacion').value = clickedRow.dataset.anotacion;
                form.querySelector('#edita-CODNUMERI').value = clickedRow.dataset.codnumeri;
                form.querySelector('#edita-selecc').checked = clickedRow.dataset.selecc == '1';

                editaModal.show();
            } else {
                console.error('El modal de edición no está disponible.');
            }
        }
    });


    // Edición en línea
    contentTbody.addEventListener('blur', function (e) {
        const target = e.target;
        if (target.tagName === 'TD' && target.isContentEditable) {
            const id = target.dataset.id;
            const columna = target.dataset.col;
            let valor = target.textContent.trim();

            if (columna === 'precio1' || columna === 'costo') {
                valor = valor.replace(/\./g, '');
            }

            const originalValue = target.innerHTML;

            // --- Modo offline ---
            if (isOfflineMode()) {
                const idInt = parseInt(id);
                const datos = {};
                datos[columna] = columna === 'selecc' ? parseInt(valor) : (columna === 'precio1' || columna === 'costo' ? parseFloat(valor) : valor);

                // Actualizar IndexedDB local
                OfflineDB.obtenerProducto(idInt).then(prod => {
                    if (prod) {
                        prod[columna] = datos[columna];
                        return OfflineDB.guardarProducto(prod);
                    }
                }).then(() => OfflineDB.agregarACola({ tipo: 'editar_celda', id: idInt, columna, valor }))
                  .then(() => mostrarAlerta('Cambio guardado offline.'));
                return;
            }

            // --- Modo online ---
            let formData = new FormData();
            formData.append('id', id);
            formData.append('columna', columna);
            formData.append('valor', valor);

            fetch('../backend/actualizar_celda.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status !== 'success') {
                        mostrarAlerta('Error al actualizar: ' + data.message);
                        target.innerHTML = originalValue;
                    }
                })
                .catch(err => {
                    console.error(err);
                    mostrarAlerta('Error de red al actualizar.');
                    target.innerHTML = originalValue;
                });
        }
    }, true);

    // Checkbox 'selecc'
    contentTbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('selecc-checkbox')) {
            const id = e.target.dataset.id;
            const valor = e.target.checked ? 1 : 0;

            // --- Modo offline ---
            if (isOfflineMode()) {
                const idInt = parseInt(id);
                OfflineDB.obtenerProducto(idInt).then(prod => {
                    if (prod) {
                        prod.selecc = valor;
                        return OfflineDB.guardarProducto(prod);
                    }
                }).then(() => OfflineDB.agregarACola({ tipo: 'editar_celda', id: idInt, columna: 'selecc', valor }));
                return;
            }

            // --- Modo online ---
            let formData = new FormData();
            formData.append('id', id);
            formData.append('columna', 'selecc');
            formData.append('valor', valor);

            fetch('../backend/actualizar_celda.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status !== 'success') {
                        mostrarAlerta('Error al actualizar "selecc".');
                        e.target.checked = !e.target.checked;
                    }
                })
                .catch(err => {
                    console.error(err);
                    mostrarAlerta('Error de red al actualizar "selecc".');
                    e.target.checked = !e.target.checked;
                });
        }
    });

    // --- MANEJO DE EVENTOS DE TECLADO ---

    document.addEventListener('keydown', function (e) {
        const activeElement = document.activeElement;
        const isEditing = activeElement.tagName === 'INPUT' || activeElement.tagName === 'TEXTAREA' || activeElement.isContentEditable;

        if (e.key === '+' && e.altKey && !isEditing) {
            e.preventDefault();
            nuevoModal.show();
        }

        if (e.key === 'Delete' && !isEditing) {
            const pointerCell = document.querySelector('.puntero-celda:not(:empty)');
            const selectedRowKey = pointerCell ? pointerCell.closest('tr') : null;

            if (selectedRowKey) {
                // Intento robusto de obtener el ID: dataset primero, luego celda 2 (Cód. Prod.) como respaldo
                const id = selectedRowKey.dataset.id || selectedRowKey.cells[2]?.textContent?.trim();
                const nombre = selectedRowKey.dataset.nombre || selectedRowKey.cells[3]?.textContent?.trim();

                if (!id) {
                    mostrarAlerta("No se pudo identificar el código del producto seleccionado.");
                    return;
                }

                mostrarConfirmacion(`¿Seguro que desea eliminar el producto "${nombre}" (ID: ${id})?`, () => {

                    // --- Modo offline ---
                    if (isOfflineMode()) {
                        const idInt = parseInt(id);
                        OfflineDB.eliminarProducto(idInt)
                            .then(() => OfflineDB.agregarACola({ tipo: 'eliminar', id: idInt }))
                            .then(() => {
                                mostrarAlerta('Producto eliminado offline. Se sincronizará al conectar.');
                                getData();
                            });
                        return;
                    }

                    // --- Modo online ---
                    let formData = new FormData();
                    formData.append('id', id);

                    fetch('../backend/eliminar_registro.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                mostrarAlerta(data.message || 'Producto eliminado.');
                                getData();
                            } else {
                                mostrarAlerta(data.message || 'Error al eliminar el producto.');
                            }
                        })
                        .catch(err => {
                            console.error('Error en la solicitud de eliminación:', err);
                            mostrarAlerta('Error de red al intentar eliminar.');
                        });
                });
            }
        }

        if (e.key === 'Enter' && !isEditing) {
            const pointerCell = document.querySelector('.puntero-celda:not(:empty)');
            const selectedRowKey = pointerCell ? pointerCell.closest('tr') : null;
            if (selectedRowKey && !selectedRowKey.querySelector('td[colspan]')) {
                e.preventDefault();
                if (editaModal) {
                    const form = document.getElementById('form-edita');
                    form.querySelector('#edita-id').value = selectedRowKey.dataset.id;
                    form.querySelector('#edita-nombre').value = selectedRowKey.dataset.nombre;
                    form.querySelector('#edita-precio1').value = selectedRowKey.dataset.precio1;
                    form.querySelector('#edita-codbar').value = selectedRowKey.dataset.codbar;
                    form.querySelector('#edita-costo').value = selectedRowKey.dataset.costo;
                    form.querySelector('#edita-anotacion').value = selectedRowKey.dataset.anotacion;
                    form.querySelector('#edita-CODNUMERI').value = selectedRowKey.dataset.codnumeri;
                    form.querySelector('#edita-selecc').checked = selectedRowKey.dataset.selecc == '1';
                    
                    editaModal.show();
                }
            }
        }
    });

    contentTbody.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            const target = e.target;
            if (target.tagName === 'TD' && target.isContentEditable) {
                e.preventDefault();
                const currentRow = target.closest('tr');
                const cells = Array.from(currentRow.querySelectorAll('td[contenteditable="true"]'));
                const currentIndex = cells.indexOf(target);

                if (currentIndex > -1 && currentIndex < cells.length - 1) {
                    cells[currentIndex + 1].focus();
                } else {
                    target.blur();
                }
            }
        }
    });

    // --- MANEJO DE MODALES Y FORMULARIOS ---

    // Modal de Nuevo Producto
    if (nuevoModalEl) {
        nuevoModalEl.addEventListener('hidden.bs.modal', () => {
            formNuevo.reset();
            const checkMargen = document.getElementById('check-calcular-margen');
            if (checkMargen) checkMargen.checked = false;
        });
        nuevoModalEl.addEventListener('shown.bs.modal', () => document.getElementById('nuevo-nombre').focus());
        
        // --- LÓGICA DE AUTO-CALCULAR MARGEN ---
        const checkCalcularMargen = document.getElementById('check-calcular-margen');
        if (checkCalcularMargen) {
            checkCalcularMargen.addEventListener('change', function() {
                if (this.checked) {
                    const precio1Input = document.getElementById('nuevo-precio1');
                    const costoInput = document.getElementById('nuevo-costo');
                    let auxprecost = parseFloat(precio1Input.value);

                    if (!isNaN(auxprecost) && auxprecost > 0) {
                        // 1. Guardar el valor original en 'Costo'
                        costoInput.value = auxprecost;
                        
                        // 2. Leer el porcentaje dinámico, aplicar y reescribir 'Precio1'
                        const margenInput = document.getElementById('nuevo-porcentaje-margen');
                        let porcentaje = parseFloat(margenInput.value) || 0;
                        let factor = 1 + (porcentaje / 100);
                        let nuevoPrecio = auxprecost * factor;
                        
                        precio1Input.value = nuevoPrecio; // Usamos la misma precisión numérica
                        
                        // Permite al usuario editar libremente el campo después del cálculo
                        this.checked = false;
                    } else {
                        mostrarAlerta("Por favor, introduzca un valor válido en Precio 1 antes de calcular el margen.");
                        this.checked = false;
                    }
                }
            });
        }
    }

    formNuevo.addEventListener('submit', function (e) {
        e.preventDefault();
        let formaData = new FormData(this);

        if (!formaData.get('nombre').trim() || formaData.get('precio1') === '') {
            mostrarAlerta('El nombre y el precio son obligatorios.');
            return;
        }

        // --- Modo offline: guardar en IndexedDB + cola de sync ---
        if (isOfflineMode()) {
            const tempId = -(Date.now());
            const nuevoProducto = {
                codigoprod: tempId,
                nombre: formaData.get('nombre').trim(),
                precio1: parseFloat(formaData.get('precio1')) || 0,
                costo: parseFloat(formaData.get('costo')) || 0,
                codbar: formaData.get('codbar') || '',
                selecc: formaData.has('selecc') ? 1 : 0,
                anotacion: formaData.get('anotacion') || '',
                foto: ''
            };

            OfflineDB.guardarProducto(nuevoProducto)
                .then(() => OfflineDB.agregarACola({
                    tipo: 'crear',
                    temp_id: tempId,
                    datos: nuevoProducto
                }))
                .then(() => {
                    nuevoModal.hide();
                    mostrarAlerta('Producto creado offline. Se sincronizará al conectar.');
                    getData();
                });
            return;
        }

        // --- Modo online ---
        fetch('../backend/crear_registro.php', {
            method: 'POST',
            body: formaData
        })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(`HTTP ${response.status}: ${text.substring(0, 200)}`);
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    nuevoModal.hide();
                    mostrarAlerta(data.message || 'Producto creado con éxito.');
                    getData();
                } else {
                    mostrarAlerta(data.message || 'Error al crear el producto.');
                }
            })
            .catch(err => {
                console.error('Error completo:', err);
                mostrarAlerta('Error: ' + err.message);
            });
    });

    // Modal de Edición
    if (editaModalEl) {
        editaModalEl.addEventListener('hidden.bs.modal', () => {
            const checkMargenEdita = document.getElementById('check-calcular-margen-edita');
            if (checkMargenEdita) checkMargenEdita.checked = false;
        });

        // --- LÓGICA DE AUTO-CALCULAR MARGEN EDITA ---
        const checkCalcularMargenEdita = document.getElementById('check-calcular-margen-edita');
        if (checkCalcularMargenEdita) {
            checkCalcularMargenEdita.addEventListener('change', function() {
                if (this.checked) {
                    const precio1Input = document.getElementById('edita-precio1');
                    const costoInput = document.getElementById('edita-costo');
                    let auxprecost = parseFloat(precio1Input.value);

                    if (!isNaN(auxprecost) && auxprecost > 0) {
                        // 1. Guardar el valor original en 'Costo'
                        costoInput.value = auxprecost;
                        
                        // 2. Leer el porcentaje dinámico, aplicar y reescribir 'Precio1'
                        const margenInput = document.getElementById('edita-porcentaje-margen');
                        let porcentaje = parseFloat(margenInput.value) || 0;
                        let factor = 1 + (porcentaje / 100);
                        let nuevoPrecio = auxprecost * factor;
                        
                        precio1Input.value = nuevoPrecio; // Usamos la misma precisión numérica
                        
                        // Permite al usuario editar libremente el campo después del cálculo
                        this.checked = false;
                    } else {
                        mostrarAlerta("Por favor, introduzca un valor válido en Precio 1 antes de calcular el margen.");
                        this.checked = false;
                    }
                }
            });
        }

        // --- CALCULAR PORCENTAJE AL PERDER FOCO EN PRECIO1 ---
        const precio1Input = document.getElementById('edita-precio1');
        const costoInputEdita = document.getElementById('edita-costo');
        const margenInputEdita = document.getElementById('edita-porcentaje-margen');
        if (precio1Input && costoInputEdita && margenInputEdita) {
            precio1Input.addEventListener('blur', function() {
                let precio1 = parseFloat(this.value);
                let costo = parseFloat(costoInputEdita.value);
                if (!isNaN(precio1) && !isNaN(costo) && costo > 0) {
                    let porcentaje = ((precio1 - costo) / costo) * 100;
                    margenInputEdita.value = Math.round(porcentaje);
                }
            });
        }

        formEdita.addEventListener('submit', function (e) {
            e.preventDefault();
            let formData = new FormData(this);
            if (!formData.has('selecc')) {
                formData.append('selecc', '0');
            } else {
                formData.set('selecc', '1');
            }

            // --- Modo offline ---
            if (isOfflineMode()) {
                const id = parseInt(formData.get('id'));
                const datos = {
                    nombre: formData.get('nombre'),
                    precio1: parseFloat(formData.get('precio1')) || 0,
                    costo: parseFloat(formData.get('costo')) || 0,
                    codbar: formData.get('codbar') || '',
                    selecc: parseInt(formData.get('selecc')) || 0,
                    anotacion: formData.get('anotacion') || ''
                };

                const productoActualizado = { codigoprod: id, ...datos, foto: '' };
                OfflineDB.guardarProducto(productoActualizado)
                    .then(() => OfflineDB.agregarACola({ tipo: 'editar', id, datos }))
                    .then(() => {
                        editaModal.hide();
                        mostrarAlerta('Producto actualizado offline. Se sincronizará al conectar.');
                        getData();
                    });
                return;
            }

            // --- Modo online ---
            fetch('../backend/actualizar_registro.php', {
                method: 'POST',
                body: formData
            }).then(response => response.json()).then(data => {
                if (data.status === 'success') {
                    editaModal.hide();
                    mostrarAlerta(data.message || 'Producto actualizado con éxito.');
                    getData();
                } else {
                    mostrarAlerta(data.message || 'Error al actualizar el producto.');
                }
            }).catch(err => mostrarAlerta('Error de conexión al actualizar el producto.'));
        });
    }

    // --- INICIALIZACIÓN ---
    document.querySelectorAll(".sort").forEach(column => {
        column.addEventListener("click", ordenar);
    });

    // Instancia global del lector de código de barras
    let lectorCodigoBarras = null;

    // Manejo del Lector de Código de Barras
    const btnIniciarLector = document.getElementById('btn-iniciar-lector');
    const btnCopiarCodigo = document.getElementById('btn-copiar-codigo');
    const btnBuscarCodigo = document.getElementById('btn-buscar-codigo');
    const btnCerrarLector = document.getElementById('btn-cerrar-lector');
    const lectorResultado = document.getElementById('lector-resultado');
    const lectorModal = document.getElementById('lectorModal');

    // Mostrar modal del lector al hacer click (fallback programático)
    if (btnLectorCodbar && lectorModal) {
        btnLectorCodbar.addEventListener('click', function (e) {
            console.log('btnLectorCodbar clicked', e);
            try {
                const modalInstance = bootstrap.Modal.getOrCreateInstance(lectorModal);
                // Reiniciar interfaz del lector por si quedó en estado previo
                const video = document.getElementById('lector-video');
                const canvas = document.getElementById('lector-canvas');
                const placeholder = document.getElementById('lector-placeholder');
                const resultado = document.getElementById('lector-resultado');
                const btnInicio = document.getElementById('btn-iniciar-lector');
                const btnCopiar = document.getElementById('btn-copiar-codigo');
                const btnBuscar = document.getElementById('btn-buscar-codigo');

                if (video) video.style.display = 'none';
                if (canvas) canvas.style.display = 'none';
                if (placeholder) placeholder.style.display = 'block';
                if (resultado) resultado.value = '';
                if (btnInicio) { btnInicio.disabled = false; btnInicio.textContent = 'Iniciar Lector'; }
                if (btnCopiar) btnCopiar.disabled = true;
                if (btnBuscar) btnBuscar.disabled = true;

                // Asegurar que el modal esté al final de <body> para evitar problemas de stacking/contexto
                try {
                    if (lectorModal && lectorModal.parentElement !== document.body) {
                        document.body.appendChild(lectorModal);
                    }

                    // Añadir listeners una sola vez para ajustar z-index del modal y del backdrop
                    if (!lectorModal.dataset.zHandled) {
                        lectorModal.addEventListener('shown.bs.modal', function () {
                            try {
                                lectorModal.style.zIndex = '1060';
                                const backdrop = document.querySelector('.modal-backdrop');
                                if (backdrop) backdrop.style.zIndex = '1050';
                            } catch (e) {
                                console.warn('No se pudo ajustar z-index del modal/backdrop', e);
                            }
                        });

                        lectorModal.addEventListener('hidden.bs.modal', function () {
                            try {
                                lectorModal.style.zIndex = '';
                                const backdrop = document.querySelector('.modal-backdrop');
                                if (backdrop) backdrop.style.zIndex = '';
                            } catch (e) {
                                console.warn('Error al limpiar z-index del modal/backdrop', e);
                            }
                        });

                        lectorModal.dataset.zHandled = '1';
                    }

                } catch (err) {
                    console.warn('Advertencia al reposicionar modal:', err);
                }

                modalInstance.show();
            } catch (err) {
                console.error('Error al abrir modal lector:', err);
                mostrarAlerta('No se pudo abrir el lector. Revisa la consola para más detalles.');
            }
        });
    }

    if (btnIniciarLector) {
        btnIniciarLector.addEventListener('click', async function () {
            lectorCodigoBarras = new LectorCodigoBarras({
                onCodigoDetectado: function (codigo) {
                    lectorResultado.value = codigo;
                    btnCopiarCodigo.disabled = false;
                    btnBuscarCodigo.disabled = false;
                    console.log('Código de barras detectado:', codigo);
                },
                onError: function (mensaje) {
                    mostrarAlerta('Error en el lector: ' + mensaje);
                }
            });

            const iniciado = await lectorCodigoBarras.inicializar('lector-video', 'lector-canvas');
            if (iniciado) {
                document.getElementById('lector-video').style.display = 'block';
                document.getElementById('lector-canvas').style.display = 'none'; // Asegurarse de que el canvas no oculte el video
                document.getElementById('lector-placeholder').style.display = 'none';
                btnIniciarLector.disabled = true;
                btnIniciarLector.textContent = 'Lector Activo...';
            }
        });
    }

    if (btnCopiarCodigo) {
        btnCopiarCodigo.addEventListener('click', function () {
            lectorResultado.select();
            document.execCommand('copy');
            mostrarAlerta('Código copiado al portapapeles.');
        });
    }

    if (btnBuscarCodigo) {
        btnBuscarCodigo.addEventListener('click', function () {
            const codigo = lectorResultado.value.trim();
            if (!codigo) {
                mostrarAlerta('No hay código para buscar.');
                return;
            }

            // Buscar en la tabla (por código de barra)
            const filas = contentTbody.querySelectorAll('tr');
            let encontrada = false;

            filas.forEach(fila => {
                // Columna de código de barra (índice 5)
                const cellCodbar = fila.cells[5];
                if (cellCodbar && cellCodbar.textContent.trim() === codigo) {
                    setPointer(fila);
                    fila.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    encontrada = true;
                }
            });

            if (encontrada) {
                // Cerrar el modal del lector
                const modal = bootstrap.Modal.getInstance(lectorModal);
                if (modal) modal.hide();
                mostrarAlerta('Producto encontrado y seleccionado.');
            } else {
                mostrarAlerta('Código no encontrado en la tabla.');
            }
        });
    }

    if (btnCerrarLector) {
        btnCerrarLector.addEventListener('click', function () {
            if (lectorCodigoBarras) {
                lectorCodigoBarras.detener();
                lectorCodigoBarras = null;
            }

            // Restablecer interfaz del lector
            document.getElementById('lector-video').style.display = 'none';
            document.getElementById('lector-canvas').style.display = 'none';
            document.getElementById('lector-placeholder').style.display = 'block';
            if (btnIniciarLector) {
                btnIniciarLector.disabled = false;
                btnIniciarLector.textContent = 'Iniciar Lector';
            }
            lectorResultado.value = '';
            btnCopiarCodigo.disabled = true;
            btnBuscarCodigo.disabled = true;
        });
    }

    // Manejar cierre del modal cuando se cierra desde el botón X
    if (lectorModal) {
        lectorModal.addEventListener('hidden.bs.modal', function () {
            if (lectorCodigoBarras) {
                lectorCodigoBarras.detener();
                lectorCodigoBarras = null;
            }
        });
    }

    // Llamada inicial para cargar datos y ayuda a depurar
    if (typeof getData === 'function') {
        console.log('Invocando getData() para cargar tabla');
        getData();
    } else {
        console.error('getData() no está definida. Revisa productos.js');
    }

    // --- POLLING PARA ACTUALIZACIONES EN TIEMPO REAL ---
    let pollingIntervalId; // Declarar aquí para acceso global en el scope

    function startPolling() {
        if (!pollingIntervalId) { // Evitar iniciar múltiples intervalos
            console.log('Polling: Iniciando...');
            pollingIntervalId = setInterval(() => {
                console.log('Polling: Recargando datos de la tabla...');
                getData(true);
            }, 10000); // Cada 10 segundos
        }
    }

    function stopPolling() {
        if (pollingIntervalId) {
            console.log('Polling: Deteniendo...');
            clearInterval(pollingIntervalId);
            pollingIntervalId = null;
        }
    }

    // Iniciar polling al cargar la página
    startPolling();

    // Pausar polling durante la edición en línea
    contentTbody.addEventListener('focusin', function (e) {
        if (e.target.tagName === 'TD' && e.target.isContentEditable) {
            stopPolling();
        }
    });

    contentTbody.addEventListener('focusout', function (e) {
        if (e.target.tagName === 'TD' && e.target.isContentEditable) {
            startPolling();
        }
    });

    // Pausar/Reanudar polling con modales
    if (editaModalEl) {
        editaModalEl.addEventListener('shown.bs.modal', stopPolling);
        editaModalEl.addEventListener('hidden.bs.modal', startPolling);
    }
    if (nuevoModalEl) {
        nuevoModalEl.addEventListener('shown.bs.modal', stopPolling);
        nuevoModalEl.addEventListener('hidden.bs.modal', startPolling);
    }

});