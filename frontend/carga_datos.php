
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="../assets/img/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Libreta de Crédito</title>
    <!-- CSS de Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body {
            font-family: sans-serif;
            padding: 20px;
        }
        h1 {
            text-align: center;
            color: #333;
        }
        .button-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .button-container a, .button-container button {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            color: white;
            text-decoration: none;
            text-align: center;
        }
        #volver-pv-btn { background-color: #6c757d; }
        #gestion-clientes-btn { background-color: #5a6268; }
        #agregar-fila-btn { background-color: #28a745; }
        #guardar-btn { background-color: #007bff; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        td[contenteditable="true"] {
            background-color: #f9f9f9;
        }
        select {
            width: 100%;
            border: none;
            background: transparent;
        }
        .total-cell {
            font-weight: bold;
            background-color: #e9f5e9;
        }
        .puntero-celda {
            width: 20px;
            font-weight: bold;
            color: red;
            font-size: 1.2rem;
            text-align: center;
        }
        /* 1. Ocultar columnas no deseadas */
        .ocultar-col {
            display: none;
        }
        #carga_datos th:nth-child(2), #carga_datos td:nth-child(2), /* Cód. Cliente */
        #carga_datos th:nth-child(4), #carga_datos td:nth-child(4), /* Cód. Prod */
        #carga_datos th:nth-child(9), #carga_datos td:nth-child(9), /* Salida */
        #carga_datos th:nth-child(10), #carga_datos td:nth-child(10) { /* Saldo */
            display: none;
        }
    </style>
</head>
<body>

<?php
// --- CONFIGURACIÓN DE LA BASE DE DATOS ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "pv";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("<h1>Error de Conexión: " . $conn->connect_error . "</h1><p>Asegúrate de que la base de datos 'pv' exista y los datos de acceso sean correctos.</p>");
}

// --- OBTENER DATOS PARA LISTAS DESPLEGABLES ---

// 1. Obtener Clientes
$clientes = [];
// La tabla de clientes se llama `clientes` con las columnas `codigo` y `NOM_EMPRE`
$sql_clientes = "SELECT codigo, NOM_EMPRE FROM clientes"; 
$result_clientes = $conn->query($sql_clientes);
if ($result_clientes && $result_clientes->num_rows > 0) {
    while($row = $result_clientes->fetch_assoc()) {
        $clientes[] = $row;
    }
}

// 2. Obtener Productos
$productos = [];
// La tabla de productos se llama `productos` con `codigoprod`, `nombre` y `precio1`
$sql_productos = "SELECT codigoprod, nombre, precio1 FROM producto";
$result_productos = $conn->query($sql_productos);
if ($result_productos && $result_productos->num_rows > 0) {
    while($row = $result_productos->fetch_assoc()) {
        $productos[] = $row;
    }
}

// 2. Ya no se cargan datos existentes. La página es solo para nuevos registros.
$libreta_data = []; // Siempre empieza vacía

$conn->close();
?>

<h1>Carga Libreta de crédito </h1>

<div class="button-container">
    <a href="../index.php" id="volver-pv-btn">Volver a PV</a>
    <button id="limpiar-datos-btn" style="background-color: #dc3545;">Limpiar Datos</button>
    <a href="crud_clientes.php" id="gestion-clientes-btn">Gestionar Clientes</a>
    <button id="agregar-fila-btn">+ Agregar Fila</button>
    <button id="guardar-btn">Guardar Cambios</button>
</div>
<div id="mensaje" style="display:none; margin-top:15px; padding:10px; border-radius:5px;"></div>

<table id="carga_datos">
    <thead>
        <tr>
            <th></th>
            <th>Cód. Cliente</th>
            <th>Cliente</th>
            <th>Cód. Prod</th>
            <th>Cantidad</th>
            <th>Nombre Producto</th>
            <th>Precio</th>
            <th>Entrada</th>
            <th>Salida</th>
            <th>Saldo</th>
            <th>Fecha Carga</th>
        </tr>
    </thead>
    <tbody>
        <!-- La tabla empieza vacía. El usuario agrega filas con el botón "+ Agregar Fila" -->
        <tr>
            <td colspan="11" style="text-align:center;">Haga clic en "+ Agregar Fila" para comenzar.</td>
        </tr>
    </tbody>
</table>

<!-- jQuery para facilitar la manipulación del DOM -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- JS de Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    // Pasar los datos de PHP (clientes y productos) a variables de JavaScript
    const clientes = <?= json_encode($clientes) ?>;
    const productos = <?= json_encode($productos) ?>;
</script>

<script>
$(document).ready(function() {
    
    // Función para mostrar mensajes de feedback al usuario
    function mostrarMensaje(texto, esError = false) {
        const $mensajeDiv = $('#mensaje');
        $mensajeDiv.text(texto);
        $mensajeDiv.css('background-color', esError ? '#f8d7da' : '#d4edda');
        $mensajeDiv.css('color', esError ? '#721c24' : '#155724');
        $mensajeDiv.fadeIn();
        setTimeout(() => $mensajeDiv.fadeOut(), 5000);
    }

    // Función para formatear números con separador de miles
    function formatNumber(num) {
        // Elimina puntos o comas existentes para el cálculo y convierte a número
        const number = parseInt(String(num).replace(/[.,]/g, ''), 10);
        if (isNaN(number)) return '0';
        return number.toLocaleString('de-DE'); // Usar un locale que use puntos como separador de miles (ej: alemán)
    }

    // Función para calcular la entrada
    function calcularEntrada(row) {
        const cantidad = parseFloat(String(row.find('.cantidad').text()).replace(/[.,]/g, '')) || 0;
        const precio = parseFloat(String(row.find('.precio').text()).replace(/[.,]/g, '')) || 0;
        const entrada = Math.round(cantidad * precio); // Redondear al entero más cercano
        row.find('.entrada').text(formatNumber(entrada)); // Aplicar formato sin decimales
    }

    // Función para limpiar todos los punteros
    function clearPointer() {
        $('#carga_datos .puntero-celda').html('');
    }

    // Función para establecer el puntero en una fila
    function setPointer(row) {
        clearPointer();
        const pointerCell = row.find('.puntero-celda');
        if (pointerCell.length) {
            pointerCell.html('➤');
        }
    }
    // --- MANEJADORES DE EVENTOS ---

    // Evento para cuando se cambia el cliente en la lista desplegable
    $('#carga_datos').on('change', '.cliente-select', function() {
        const selectedCodigo = $(this).val();
        const row = $(this).closest('tr');
        row.find('.cliecodignom').text(selectedCodigo);
    });

    // Evento para cuando se cambia el producto en la lista desplegable
    $('#carga_datos').on('change', '.producto-select', function() {
        const selectedOption = $(this).find('option:selected');
        const row = $(this).closest('tr');
        
        const codProd = selectedOption.val();
        const precio = selectedOption.data('precio') || 0;
        
        const today = new Date();
        const fechaActual = String(today.getDate()).padStart(2, '0') + '/' + String(today.getMonth() + 1).padStart(2, '0') + '/' + today.getFullYear();

        row.find('.codprod').text(codProd);
        row.find('.precio').text(formatNumber(precio));
        row.find('.fecha_carga').text(fechaActual);
        
        // Calcular la entrada después de actualizar el precio
        calcularEntrada(row);
    });

    // Evento para formatear números al dejar de editar una celda
    $('#carga_datos').on('blur', '.cantidad, .precio, .entrada, .saldo', function() {
        const $cell = $(this);
        const formattedValue = formatNumber($cell.text());
        $cell.text(formattedValue);
    });

    // Evento para cuando se edita la cantidad o el precio (cálculo en tiempo real)
    $('#carga_datos').on('input', '.cantidad, .precio', function() {
        const row = $(this).closest('tr');
        calcularEntrada(row);
    });

    // Evento para establecer el puntero al hacer clic en una fila
    $('#carga_datos').on('click', 'tbody tr', function(event) {
        const clickedRow = $(this);
        // Asegurarse de que no es la fila "No hay datos"
        if (clickedRow.find('td').length > 1) {
            setPointer(clickedRow);
        }
    });
    // --- INICIALIZACIÓN al cargar la página ---
    $('.producto-select').select2(); // Activar en las filas existentes
    // Formatear los números en las celdas editables al cargar
    $('.cantidad, .precio, .entrada, .saldo').each(function() {
        const formattedValue = formatNumber($(this).text());
        $(this).text(formattedValue);
    });

    // --- LÓGICA DE AGREGAR FILA ---
    $('#agregar-fila-btn').on('click', function() {
        // Primero, verificar si la tabla está vacía (mostrando el mensaje "No hay datos")
        const $tbody = $('#carga_datos tbody');
        const lastRow = $tbody.find('tr:last');
        let lastCustomerCode = '';
        if (lastRow.length > 0) {
            lastCustomerCode = lastRow.find('.cliente-select').val();
        }
        const noDataRow = $('#carga_datos tbody').find('td[colspan="11"]');
        if (noDataRow.length > 0) {
            $('#carga_datos tbody').empty();
        }

        // Construir las opciones del dropdown de clientes
        let clienteOptions = '<option value="">Seleccione un cliente</option>';
        clientes.forEach(cliente => {
            clienteOptions += `<option value="${cliente.codigo}">${cliente.NOM_EMPRE}</option>`;
        });

        // Construir las opciones del dropdown de productos
        let productoOptions = '<option value="">Seleccione un producto</option>';
        productos.forEach(producto => {
            productoOptions += `<option value="${producto.codigoprod}" data-precio="${producto.precio1}">${producto.nombre}</option>`;
        });

        // Crear el HTML de la nueva fila
        const today = new Date();
        const fechaActual = String(today.getDate()).padStart(2, '0') + '/' + String(today.getMonth() + 1).padStart(2, '0') + '/' + today.getFullYear();

        const newRow = `
            <tr data-id=""> 
                <td class="puntero-celda"></td>
                <td class="cliecodignom"></td>
                <td><select class="cliente-select">${clienteOptions}</select></td>
                <td class="codprod"></td>
                <td class="cantidad" contenteditable="true">1</td>
                <td><select class="producto-select">${productoOptions}</select></td>
                <td class="precio" contenteditable="true">0</td>
                <td class="entrada" contenteditable="true">0</td>
                <td class="salida total-cell">0</td>
                <td class="saldo" contenteditable="true">0</td>
                <td class="fecha_carga">${fechaActual}</td>
            </tr>
        `;

        // Añadir la nueva fila al cuerpo de la tabla
        const newRowElement = $(newRow);
        $tbody.append(newRowElement);

        // Activar Select2 en la nueva fila
        newRowElement.find('.producto-select').select2();

        // Preseleccionar el cliente de la fila anterior, si existe
        if (lastCustomerCode) {
            newRowElement.find('.cliente-select').val(lastCustomerCode);
            newRowElement.find('.cliecodignom').text(lastCustomerCode);
        }
    });

    // --- LÓGICA DE LIMPIAR DATOS (LIMPIAR TABLA EN PANTALLA) ---
    $('#limpiar-datos-btn').on('click', function() {
        // Solo actuar si hay filas de datos para limpiar
        if ($('#carga_datos tbody tr').find('td[colspan]').length === 0) {
            if (confirm('¿Estás seguro de que deseas limpiar todas las filas de la tabla? Los datos no guardados se perderán.')) {
                const $tbody = $('#carga_datos tbody');
                $tbody.empty(); // Vaciar el cuerpo de la tabla
                
                // Añadir la fila inicial de marcador de posición
                const placeholderRow = '<tr><td colspan="11" style="text-align:center;">Haga clic en "+ Agregar Fila" para comenzar.</td></tr>';
                $tbody.append(placeholderRow);

                datosHanCambiado = false; // Restablecer el indicador de cambios
                mostrarMensaje('Tabla limpiada. Puedes empezar de nuevo.');
            }
        }
    });

    // --- ADVERTENCIA ANTES DE RECARGAR O CERRAR LA PÁGINA ---
    let datosHanCambiado = false;

    // Marcar que hay cambios cuando se agrega una fila
    $('#agregar-fila-btn').on('click', function() {
        datosHanCambiado = true;
    });

    $(window).on('beforeunload', function(e) {
        // Si hay filas en la tabla y no se han guardado, mostrar advertencia
        if (datosHanCambiado && $('#carga_datos tbody tr').find('td[colspan]').length === 0) {
            const confirmationMessage = 'Has añadido datos sin guardar. ¿Estás seguro de que quieres salir?';
            (e || window.event).returnValue = confirmationMessage; // Para navegadores antiguos
            return confirmationMessage; // Para navegadores modernos
        }
    });

    // --- LÓGICA DE GUARDADO ---
    $('#guardar-btn').on('click', function() {
        // Limpiar resaltados de errores anteriores
        $('#carga_datos tbody tr').css('background-color', '');

        const dataParaGuardar = [];
        let esValido = true;
        let mensajeError = '';
        
        // Recorrer cada fila de la tabla para obtener sus datos
        $('#carga_datos tbody tr').each(function(index) {
            const row = $(this);

            // Ignorar la fila de "No hay datos"
            if (row.find('td[colspan]').length > 0) {
                return true; // Continuar con la siguiente iteración
            }

            const clienteSeleccionado = row.find('.cliente-select').val();
            const productoSeleccionado = row.find('.producto-select').val();
            const cantidad = row.find('.cantidad').text().trim().replace(/[.,]/g, '');
            const precio = row.find('.precio').text().trim().replace(/[.,]/g, '');

            if (!clienteSeleccionado) {
                mensajeError = `Error en la fila ${index + 1}: Debe seleccionar un cliente.`;
                esValido = false;
            } else if (!productoSeleccionado) {
                mensajeError = `Error en la fila ${index + 1}: Debe seleccionar un producto.`;
                esValido = false;
            } else if (cantidad === '' || parseFloat(cantidad) <= 0) {
                mensajeError = `Error en la fila ${index + 1}: La cantidad no puede estar vacía o ser cero.`;
                esValido = false;
            }

            if (!esValido) {
                row.css('background-color', '#f8d7da'); // Resaltar la fila con error
                return false; // Detener el bucle .each()
            }
            
            // Ignorar la fila de "No hay datos"
            if (row.find('td').length > 1) {
                const rowData = {
                    id: row.data('id'), // <-- ¡NUEVO! Obtenemos el ID de la fila
                    cliecodignom: row.find('.cliecodignom').text().trim(),
                    cliente: row.find('.cliente-select option:selected').text().trim(),
                    codprod: row.find('.codprod').text().trim(),
                    cantidad: row.find('.cantidad').text().trim().replace(/[.,]/g, ''), // Quitar separadores antes de enviar
                    nombre: row.find('.producto-select option:selected').text().trim(),
                    precio: row.find('.precio').text().trim().replace(/[.,]/g, ''), // Quitar separadores antes de enviar
                    Entrada: row.find('.entrada').text().trim().replace(/[.,]/g, ''), // Quitar separadores antes de enviar
                    salida: row.find('.salida').text().trim().replace(/[.,]/g, ''), // Quitar separadores antes de enviar
                    Saldo: row.find('.saldo').text().trim().replace(/[.,]/g, ''), // Quitar separadores antes de enviar
                    fecha_carga: (function(fecha) {
                        if (!fecha) return '';
                        // Convertir D/M/Y a Y-M-D para la base de datos
                        const parts = fecha.split('/');
                        if (parts.length === 3) return `${parts[2]}-${parts[1]}-${parts[0]}`;
                        return fecha; // Devolver como está si no tiene el formato esperado
                    })(row.find('.fecha_carga').text().trim())
                };
                dataParaGuardar.push(rowData);
            }
        });

        // Si la validación falló, mostrar el mensaje y detener
        if (!esValido) {
            mostrarMensaje(mensajeError, true);
            return;
        }

        if (dataParaGuardar.length === 0) {
            mostrarMensaje('No hay datos en la tabla para guardar.', true);
            return;
        }

        // Enviar los datos al servidor usando AJAX
        $.ajax({
            url: '../backend/guardar_datos.php',
            type: 'POST',
            data: { libretaData: JSON.stringify(dataParaGuardar) },
            success: function(response) {
                mostrarMensaje(response);
                datosHanCambiado = false; // Resetear el estado después de guardar

                // Limpiar la tabla en pantalla después de guardar exitosamente
                const $tbody = $('#carga_datos tbody');
                $tbody.empty(); // Vaciar el cuerpo de la tabla
                // Añadir la fila inicial de marcador de posición
                const placeholderRow = '<tr><td colspan="11" style="text-align:center;">Haga clic en "+ Agregar Fila" para comenzar.</td></tr>';
                $tbody.append(placeholderRow);
            },
            error: function(jqXHR, textStatus, errorThrown) {
                mostrarMensaje('Error al guardar los datos: ' + textStatus + ' ' + errorThrown, true);
            }
        });
    });
});
</script>


</body>
</html>
