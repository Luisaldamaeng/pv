<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="../assets/img/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Libreta de Crédito</title>
    
    <!-- CSS de Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body {
            font-family: sans-serif; /* Mantener la fuente */
            padding: 20px; /* Mantener el padding */
            background-color: lightblue; /* Fondo Celeste */
        }
        h1 {
            text-align: center;
            color: red; /* Título en color Rojo */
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

// --- OBTENER DATOS DE LA LIBRETA (SI EXISTEN) ---
$libreta_data = [];
$sql_libreta = "SELECT id, cliecodignom, cliente, codprod, cantidad, concepto AS nombre, precio, entrada AS Entrada, salida, saldo AS Saldo, fecha_carga FROM libreta ORDER BY id ASC"; // La tabla principal de datos
$result_libreta = $conn->query($sql_libreta);
if ($result_libreta && $result_libreta->num_rows > 0) {
    while($row = $result_libreta->fetch_assoc()) {
        $libreta_data[] = $row;
    }
}

$conn->close();
?>

<h1>Editar Libreta de Crédito de Clientes</h1>

<div class="button-container">
    <a href="../index.php" id="volver-pv-btn">Volver a PV</a>
    <a href="creditocrud_clientes.html" id="gestion-clientes-btn">Gestionar Clientes</a>
    <button id="agregar-fila-btn">+ Agregar Fila</button>
    <button id="guardar-btn">Guardar Cambios</button>
</div>
<div id="mensaje" style="display:none; margin-top:15px; padding:10px; border-radius:5px;"></div>

<table id="carga_datos">
    <thead>
        <tr>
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
        <?php if (!empty($libreta_data)): ?>
            <?php foreach ($libreta_data as $row): ?>
                <tr data-id="<?= htmlspecialchars($row['id']) ?>">
                    <td class="cliecodignom"><?= htmlspecialchars($row['cliecodignom']) ?></td>
                    <td>
                        <select class="cliente-select">
                            <option value="">Seleccione un cliente</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?= $cliente['codigo'] ?>" <?= ($cliente['codigo'] == $row['cliecodignom']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cliente['NOM_EMPRE']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="codprod"><?= htmlspecialchars($row['codprod']) ?></td>
                    <td class="cantidad" contenteditable="true"><?= htmlspecialchars($row['cantidad']) ?></td>
                    <td>
                        <select class="producto-select">
                            <option value="">Seleccione un producto</option>                            
                            <?php foreach ($productos as $producto): ?>
                                <option 
                                    value="<?= $producto['codigoprod'] ?>" 
                                    data-precio="<?= $producto['precio1'] ?>"
                                    <?= ($producto['codigoprod'] == $row['codprod']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($producto['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="precio" contenteditable="true"><?= number_format((int)$row['precio'], 0, ',', '.') ?></td>
                    <td class="entrada" contenteditable="true"><?= number_format((int)$row['Entrada'], 0, ',', '.') ?></td>
                    <td class="salida total-cell"><?= number_format((int)$row['salida'], 0, ',', '.') ?></td>
                    <td class="saldo" contenteditable="true"><?= number_format((int)$row['Saldo'], 0, ',', '.') ?></td>
                    <td class="fecha_carga">
                        <?php 
                            echo !empty($row['fecha_carga']) ? date('d/m/Y', strtotime($row['fecha_carga'])) : ''; 
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="10" style="text-align:center;">No hay registros en la libreta para editar.</td>
            </tr>
        <?php endif; ?>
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
        const noDataRow = $('#carga_datos tbody').find('td[colspan="10"]');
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

    // --- LÓGICA DE GUARDADO ---
    $('#guardar-btn').on('click', function() {
        const dataParaGuardar = [];
        
        // Recorrer cada fila de la tabla para obtener sus datos
        $('#carga_datos tbody tr').each(function() {
            const row = $(this);
            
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
                // Opcional: recargar la página para ver los datos frescos de la BD
                // setTimeout(() => location.reload(), 2000);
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