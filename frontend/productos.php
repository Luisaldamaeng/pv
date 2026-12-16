<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../backend/config.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <link rel="icon" href="../assets/img/favicon.ico?v=<?php echo APP_VERSION; ?>" type="image/x-icon">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Buscar datos en tiempo real con PHP, MySQL y AJAX">
    <meta name="author" content="Marco Robles">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <script src="../assets/js/select-on-focus.js?v=<?php echo APP_VERSION; ?>"></script>
    <title>Almacen v<?php echo APP_VERSION; ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/chatbot.css?v=<?php echo APP_VERSION; ?>">

    <style>
        #software-version {
            position: fixed;
            top: 10px;
            right: 10px;
            background-color: #333;
            color: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8em;
            z-index: 1000;
            cursor: pointer;
            /* Asegurar que esté por encima de otros elementos */
        }

        body {
            background-color: #add8e6;
        }

        .modal-custom .modal-content {
            background-color: #ffffe0;
        }

        .modal-custom .modal-body,
        .modal-custom .modal-title {
            color: red;
        }

        .modal-custom .form-control {
            border: 1px solid #000;
        }

        .modal-custom label {
            color: red;
        }

        .puntero-celda {
            width: 20px;
            font-weight: bold;
            color: red;
            font-size: 1.2rem;
            text-align: center;
        }

        .label-naranja {
            background-color: orange;
            color: black;
            font-weight: bold;
            border-color: orange;
        }

        /* --- Estilos para tabla con encabezado fijo y cuerpo scrollable --- */
        .table-responsive {
            overflow-y: visible;
            /* Permitir que .table-body-scroll maneje el scroll vertical */
        }

        .table-body-scroll {
            max-height: 400px;
            /* Altura máxima antes de que aparezca el scroll */
            overflow-y: auto;
            /* Habilitar scroll vertical */
            border-bottom: 1px solid #dee2e6;
            /* Borde inferior para separar visualmente */
        }

        .table-responsive table {
            margin-bottom: 0 !important;
            /* Eliminar margen inferior de la tabla */
            width: 100%;
            table-layout: fixed;
            /* Asegurar anchos de columna consistentes */
        }

        .table-responsive thead,
        .table-responsive tbody {
            display: table;
            /* Cambiado a table para mejor alineación */
            width: 100%;
            table-layout: fixed;
        }

        .table-responsive thead tr {
            position: sticky;
            /* Fija el encabezado */
            top: 0;
            background-color: #f8f9fa;
            /* Fondo para el encabezado fijo */
            z-index: 1;
            box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.1);
            /* Sombra para resaltar */
        }

        .table-responsive th,
        .table-responsive td {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            padding: 0.75rem;
            /* Ajustar padding si es necesario */
            vertical-align: middle;
            border-top: 1px solid #dee2e6;
            border-left: 1px solid #dee2e6;
            /* Añadir borde izquierdo */
            border-right: 1px solid #dee2e6;
            /* Añadir borde derecho */
        }

        .table-responsive th:first-child,
        .table-responsive td:first-child {
            border-left: none;
        }

        .table-responsive th:last-child,
        .table-responsive tbody tr td:last-child {
            border-right: none;
        }

        /* Anchos específicos para cada columna (ajustar según el contenido) */
        .table-responsive th:nth-child(1),
        .table-responsive tbody td:nth-child(1) {
            width: 30px;
        }

        /* Puntero */
        .table-responsive th:nth-child(2),
        .table-responsive tbody td:nth-child(2) {
            width: 60px;
        }

        /* Foto */
        .table-responsive th:nth-child(3),
        .table-responsive tbody td:nth-child(3) {
            width: 100px;
        }

        /* Cód. Interno */
        .table-responsive th:nth-child(4),
        .table-responsive tbody td:nth-child(4) {
            width: 100px;
        }

        /* Cód. Prod. */
        .table-responsive th:nth-child(5),
        .table-responsive tbody td:nth-child(5) {
            width: 450px;
        }

        /* Nombre */
        .table-responsive th:nth-child(6),
        .table-responsive tbody td:nth-child(6) {
            width: 100px;
        }

        /* Precio 1 */
        .table-responsive th:nth-child(7),
        .table-responsive tbody td:nth-child(7) {
            width: 150px;
        }

        /* Cód. Barra */
        .table-responsive th:nth-child(8),
        .table-responsive tbody td:nth-child(8) {
            width: 80px;
        }

        /* Selecc */
        .table-responsive th:nth-child(9),
        .table-responsive tbody td:nth-child(9) {
            width: 100px;
        }

        /* Costo */
        .table-responsive th:nth-child(10),
        .table-responsive tbody td:nth-child(10) {
            width: 150px;
        }

        /* Anotación */
        .table-responsive th:nth-child(11),
        .table-responsive tbody td:nth-child(11) {
            width: 150px;
        }

        /* Ruta Foto */
        /* Fin de anchos específicos */

        @media print {
            body * {
                visibility: hidden;
            }

            #print-area,
            #print-area * {
                visibility: visible;
            }

            #print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            /* --- Estilos para Impresión de Tabla --- */
            #print-area .table .btn,
            #print-area .puntero-celda,
            #print-area thead th:first-child,
            #print-area thead th:nth-last-child(1),
            #print-area thead th:nth-last-child(2) {
                display: none;
            }

            /* --- Estilos para Impresión de Etiquetas --- */
            #print-area .label-print-container {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 0;
                width: 100%;
            }

            #print-area .label-item {
                border: 1px solid #000;
                padding: 10px;
                text-align: center;
                font-family: Arial, sans-serif;
                page-break-inside: avoid;
            }

            #print-area .label-code {
                text-align: left;
                font-size: 22pt;
            }

            #print-area .label-name {
                font-weight: bold;
                font-size: 16pt;
                text-transform: uppercase;
                margin: 10px 0;
                min-height: 50px;
                /* Para alinear precios */
            }

            #print-area .label-price {
                font-weight: bold;
                font-size: 22pt;
                text-align: right;
            }

            .footer-controls {
                display: flex;
                justify-content: space-between;
            }
        }

        /* --- Sync Indicator --- */
        .sync-indicator {
            position: fixed;
            top: 10px;
            left: 10px;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 0.8em;
            font-weight: bold;
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: default;
        }
        .sync-indicator.online { background-color: #198754; color: #fff; }
        .sync-indicator.offline { background-color: #dc3545; color: #fff; }
        .sync-indicator.syncing { background-color: #ffc107; color: #000; }
        .sync-indicator.db-error { background-color: #fd7e14; color: #fff; }
        .sync-dot {
            width: 8px; height: 8px; border-radius: 50%; display: inline-block;
        }
        .sync-dot.online { background-color: #fff; }
        .sync-dot.offline { background-color: #fff; }
        .sync-dot.db-error { background-color: #fff; }
        .sync-dot.syncing { background-color: #000; animation: pulse 1s infinite; }
        @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: 0.3; } }
    </style>
</head>

<body>
    <!-- Indicador de estado offline/online -->
    <div id="sync-indicator" class="sync-indicator online">
        <span class="sync-dot online"></span> Online
    </div>
    <!-- Estructura del Chatbot -->
    <div id="chatbot-bubble" class="chatbot-bubble" style="z-index: 99999 !important;">
        <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" alt="WhatsApp"
            style="width: 35px; height: 35px;">
    </div>

    <div id="chat-window" class="chat-window" style="z-index: 99999 !important;">
        <div class="chat-header">
            <span>WhatsApp PV</span>
            <span id="chat-close" class="chat-close">&times;</span>
        </div>
        <div id="chat-menu" class="chat-menu-persistent">
            <!-- Los botones fijos aparecerán aquí -->
        </div>
        <div id="chat-messages" class="chat-messages">
            <!-- Los mensajes aparecerán aquí -->
        </div>
        <div class="chat-input-area">
            <input type="file" id="chat-file" accept="image/*" style="display: none;">
            <button id="chat-image" title="Subir imagen"
                style="background: none; border: none; font-size: 20px; cursor: pointer;">📷</button>
            <input type="text" id="chat-input" placeholder="Escribe un mensaje...">
            <button id="chat-send">▶</button>
        </div>
    </div>

    <div id="software-version" onclick="limpiarCache()" title="Click para limpiar caché">v<?php echo APP_VERSION; ?>
    </div>

    <main>
        <div class="container py-4 text-center">
            <div class="row">
                <div class="col-12 text-center">
                    <h2>Productos <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                            data-bs-target="#nuevoModal">Nuevo</button></h2>
                </div>
            </div>

            <!-- Fila de controles de búsqueda y acciones -->
            <div class="row g-3 justify-content-center pt-3">
                <div class="col-md-6">
                    <div class="input-group input-group-sm">
                        <label for="campo" class="input-group-text">Buscar:</label>
                        <input type="text" name="campo" id="campo" class="form-control">
                    </div>
                </div>
            </div>
            <div class="row g-2 justify-content-center pt-2">
                <div class="col-auto">
                    <button type="button" id="btn-limpiar" class="btn btn-secondary btn-sm">Limpiar</button>
                    <button type="button" id="btn-duplicar" class="btn btn-success btn-sm">Duplicar en Tabla</button>
                    <button type="button" id="btn-lector-codbar" class="btn btn-danger btn-sm" data-bs-toggle="modal"
                        data-bs-target="#lectorModal">📱 Lector</button>
                    <button type="button" id="btn-imprimir" class="btn btn-info btn-sm">Imprimir</button>
                    <button type="button" id="btn-etiquetas" class="btn btn-success btn-sm">Etiquetas</button>
                    <button type="button" id="btn-reset-selecc" class="btn btn-warning btn-sm">Poner Selecc a
                        Cero</button>
                    <button type="button" class="btn btn-primary btn-sm"
                        onclick="window.open('costo_mercaderia.html', '_blank')">
                        Costo
                        Mercaderia</button>
                    <button type="button" class="btn btn-dark btn-sm"
                        onclick="window.open('costo_caramelo.php', '_blank')">
                        Costo
                        Caramelo</button>
                </div>
            </div>

            <div class="row py-4">
                <div class="col">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th class="sort asc">Foto</th>
                                    <th class="sort asc">Cód. Interno</th>
                                    <th class="sort asc">Cód. Prod.</th>
                                    <th class="sort asc">Nombre</th>
                                    <th class="sort asc">Precio 1</th>
                                    <th class="sort asc">Cód. Barra</th>
                                    <th class="sort asc" id="filtro-selecc" style="cursor: pointer;">Selecc <span
                                            id="filtro-selecc-icono"></span></th>
                                    <th class="sort asc">Costo</th>
                                    <th class="sort asc">Anotación</th>
                                    <th class="sort asc">Ruta Foto</th>
                                </tr>
                            </thead>
                            <div class="table-body-scroll">
                                <tbody id="content"></tbody>
                            </div>
                        </table>
                    </div>
                </div>
            </div>



            <div class="row justify-content-between footer-controls">
                <div class="col-auto">
                    <label id="lbl-total"></label>
                </div>
                <div class="col-auto" id="nav-paginacion"></div>
                <div class="col-auto">
                    <div class="row g-2">
                        <div class="col-auto">
                            <label for="num_registros" class="col-form-label">Mostrar:</label>
                        </div>
                        <div class="col-auto">
                            <select name="num_registros" id="num_registros" class="form-select form-select-sm">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label for="num_registros" class="col-form-label">registros</label>
                        </div>
                    </div>
                </div>
                <input type="hidden" id="pagina" value="1">
                <input type="hidden" id="orderCol" value="2"> <!-- Columna 'nombre' -->
                <input type="hidden" id="orderType" value="asc"> <!-- Orden ascendente -->
                <input type="hidden" id="filtroSeleccActivo" value="0">
            </div>

        </div>
    </main>

    <!-- Modal de la Cámara -->
    <div class="modal fade" id="cameraModal" tabindex="-1" aria-labelledby="cameraModalLabel" aria-hidden="true"
        data-bs-focus="false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cameraModalLabel">Tomar Foto del Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <video id="camera-stream" width="100%" height="auto" autoplay playsinline
                        style="display: none;"></video>
                    <canvas id="camera-canvas" style="display: none;"></canvas>
                    <div id="camera-placeholder">Presiona "Abrir Cámara" para iniciar.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                        id="btn-close-camera">Cerrar</button>
                    <button type="button" class="btn btn-primary" id="btn-open-camera">Abrir Cámara</button>
                    <button type="button" class="btn btn-success" id="btn-take-photo" disabled>Tomar Foto</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edita -->
    <div class="modal fade" id="editaModal" tabindex="-1" aria-labelledby="editaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-custom">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editaModalLabel">Editar Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="form-edita">
                        <input type="hidden" id="edita-id" name="id">
                        <div class="mb-3">
                            <label for="edita-nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="edita-nombre" name="nombre" required
                                x-webkit-speech speech>
                        </div>
                        <div class="mb-3">
                            <label for="edita-precio1" class="form-label">Precio 1 (Monto) e Utilidad (%)</label>
                            <div class="row g-2">
                                <div class="col-8">
                                    <input type="number" step="any" class="form-control" id="edita-precio1" name="precio1" placeholder="Digite el monto">
                                </div>
                                <div class="col-4">
                                    <div class="input-group">
                                        <span class="input-group-text">%</span>
                                        <input type="number" step="any" class="form-control text-center" id="edita-porcentaje-margen" value="25" title="Porcentaje de Margen">
                                    </div>
                                </div>
                            </div>
                            <div class="form-check mt-2 mb-2 p-2" style="background-color: #e8f8f5; border: 1px solid #117a65; border-radius: 5px;">
                                <input class="form-check-input border-dark" type="checkbox" id="check-calcular-margen-edita" style="transform: scale(1.4); margin-left: -1em; margin-top: 0.25em;">
                                <label class="form-check-label ms-2" for="check-calcular-margen-edita" style="color: #000; font-weight: 700; cursor: pointer;">
                                    Aplicar % de utilidad y enviar a Costo
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edita-codbar" class="form-label">Código de Barra</label>
                            <input type="text" class="form-control" id="edita-codbar" name="codbar" x-webkit-speech
                                speech>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="edita-selecc" name="selecc">
                            <label for="edita-selecc" class="form-check-label">Seleccionado</label>
                        </div>
                        <div class="mb-3">
                            <label for="edita-costo" class="form-label">Costo</label>
                            <input type="number" step="any" class="form-control" id="edita-costo" name="costo">
                        </div>
                        <div class="mb-3">
                            <label for="edita-anotacion" class="form-label">Anotación <span
                                    id="edita-anotacion-longitud" class="badge bg-secondary ms-2"
                                    style="display:none">0</span></label>
                            <input type="text" class="form-control" id="edita-anotacion" name="anotacion">
                        </div>
                        <div class="mb-3">
                            <label for="edita-CODNUMERI" class="form-label">Código Numérico</label>
                            <input type="number" class="form-control" id="edita-CODNUMERI" name="CODNUMERI">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary" form="form-edita">Guardar cambios</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Eliminar -->
    <div class="modal fade" id="eliminaModal" tabindex="-1" aria-labelledby="eliminaModalLabel" aria-hidden="true">
        <!-- Contenido del modal de eliminación como en archivos anteriores -->
    </div>

    <!-- Modal Alerta -->
    <div class="modal fade" id="alertaModal" tabindex="-1" aria-labelledby="alertaModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="alertaModalLabel">Aviso</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="alertaModalBody">
                    <!-- El mensaje se insertará aquí -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Aceptar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Confirmación -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalLabel">Confirmación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="confirmModalBody">
                    <!-- El mensaje de confirmación se insertará aquí -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="confirmModalBtnAceptar">Aceptar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Nuevo Producto -->
    <div class="modal fade" id="nuevoModal" tabindex="-1" aria-labelledby="nuevoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-custom">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="nuevoModalLabel">Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="form-nuevo" action="../backend/crear_registro.php" method="post">

                        <div class="mb-3">
                            <label for="nuevo-nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nuevo-nombre" name="nombre" required
                                x-webkit-speech speech>
                        </div>
                        <div class="mb-3">
                            <label for="nuevo-precio1" class="form-label">Precio 1 (Monto) e Utilidad (%)</label>
                            <div class="row g-2">
                                <div class="col-8">
                                    <input type="number" step="any" class="form-control" id="nuevo-precio1" name="precio1" placeholder="Digite el monto">
                                </div>
                                <div class="col-4">
                                    <div class="input-group">
                                        <span class="input-group-text">%</span>
                                        <input type="number" step="any" class="form-control text-center" id="nuevo-porcentaje-margen" value="25" title="Porcentaje de Margen">
                                    </div>
                                </div>
                            </div>
                            <div class="form-check mt-2 mb-2 p-2" style="background-color: #e8f8f5; border: 1px solid #117a65; border-radius: 5px;">
                                <input class="form-check-input border-dark" type="checkbox" id="check-calcular-margen" style="transform: scale(1.4); margin-left: -1em; margin-top: 0.25em;">
                                <label class="form-check-label ms-2" for="check-calcular-margen" style="color: #000; font-weight: 700; cursor: pointer;">
                                    Aplicar % de utilidad y enviar a Costo
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="nuevo-codbar" class="form-label">Código de Barra</label>
                            <input type="text" class="form-control" id="nuevo-codbar" name="codbar" x-webkit-speech
                                speech>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="nuevo-selecc" name="selecc">
                            <label for="nuevo-selecc" class="form-check-label">Seleccionado</label>
                        </div>
                        <div class="mb-3">
                            <label for="nuevo-costo" class="form-label">Costo</label>
                            <input type="number" step="any" class="form-control" id="nuevo-costo" name="costo">
                        </div>
                        <div class="mb-3">
                            <label for="nuevo-anotacion" class="form-label">Anotación <span
                                    id="nuevo-anotacion-longitud" class="badge bg-secondary ms-2"
                                    style="display:none">0</span></label>
                            <input type="text" class="form-control" id="nuevo-anotacion" name="anotacion">
                        </div>
                        <div class="mb-3">
                            <label for="nuevo-codnumeri" class="form-label">Código Numérico</label>
                            <input type="number" class="form-control" id="nuevo-codnumeri" name="CODNUMERI">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-success">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>


        <div id="print-area"></div>
        <input type="file" id="camera-input" accept="image/*" capture="environment" style="display: none;">

        <!-- Modal Lector de Código de Barras -->
        <div class="modal fade" id="lectorModal" tabindex="-1" aria-labelledby="lectorModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="lectorModalLabel">Lector de Código de Barras</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="lector-container" class="text-center">
                            <video id="lector-video" width="100%"
                                style="border: 2px solid #dee2e6; display: none;"></video>
                            <canvas id="lector-canvas" width="640" height="480" style="display: none;"></canvas>
                            <div id="lector-placeholder" class="alert alert-info">
                                Presiona "Iniciar Lector" para escanear un código de barras.
                            </div>
                        </div>
                        <div class="mt-3">
                            <label for="lector-resultado" class="form-label">Código Detectado:</label>
                            <input type="text" class="form-control" id="lector-resultado" readonly>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" id="btn-iniciar-lector" class="btn btn-primary">Iniciar Lector</button>
                        <button type="button" id="btn-copiar-codigo" class="btn btn-success" disabled>Copiar
                            Código</button>
                        <button type="button" id="btn-buscar-codigo" class="btn btn-info" disabled>Buscar en
                            Tabla</button>
                        <button type="button" id="btn-cerrar-lector" class="btn btn-secondary"
                            data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"></script>
        <script src="../assets/js/lector_codbar.js?v=<?php echo APP_VERSION; ?>" defer></script>
        <script src="../assets/js/offline-db.js?v=<?php echo APP_VERSION; ?>"></script>
        <script src="../assets/js/sync-engine.js?v=<?php echo APP_VERSION; ?>"></script>
        <script src="../assets/js/productos.js?v=<?php echo APP_VERSION; ?>" defer></script>
        <script src="../assets/js/camara.js?v=<?php echo APP_VERSION; ?>" defer></script>
        <script src="../assets/js/chatbot.js?v=<?php echo APP_VERSION; ?>" defer></script>
        <script>
            // Inicializar SyncEngine para soporte offline
            if (typeof SyncEngine !== 'undefined') {
                SyncEngine.init().then(() => {
                    console.log('SyncEngine: Inicializado correctamente');
                }).catch(err => {
                    console.error('SyncEngine: Error al inicializar:', err);
                });
            }

            function limpiarCache() {
                if (confirm('¿Desea limpiar la caché de la aplicación y recargar?')) {
                    localStorage.clear();
                    sessionStorage.clear();
                    if ('caches' in window) {
                        caches.keys().then((names) => {
                            for (let name of names) caches.delete(name);
                        });
                    }
                    alert('Caché limpiada. Recargando...');
                    window.location.reload(true);
                }
            }
        </script>

</body>

</html>