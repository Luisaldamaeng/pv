<?php
// Custom error handler to log all PHP errors
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    $log_file = dirname(__DIR__) . '/pv_debug.log';
    $error_message = "PHP Error: [$errno] $errstr in $errfile on line $errline\n";
    file_put_contents($log_file, $error_message, FILE_APPEND);
    // Don't execute PHP's internal error handler
    return true;
});

// --- CONFIGURACIÓN DE LA BASE DE DATOS ---

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "pv";

// Validar que la solicitud sea POST y que contenga los datos esperados
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['libretaData'])) {
    http_response_code(400); // Bad Request
    echo "Error: Solicitud no válida.";
    exit;
}

// Obtener y decodificar los datos JSON enviados desde el cliente
$libretaData = json_decode($_POST['libretaData'], true);

// --- INICIO: CÓDIGO DE DEPURACIÓN ---
$log_file = dirname(__DIR__) . '/pv_debug.log';
file_put_contents($log_file, "--- NUEVO INTENTO DE GUARDADO: " . date('Y-m-d H:i:s') . " ---\n", FILE_APPEND);
file_put_contents($log_file, "Datos recibidos: " . print_r($libretaData, true) . "\n", FILE_APPEND);
// --- FIN: CÓDIGO DE DEPURACIÓN ---

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo "Error: Datos JSON mal formados.";
    exit;
}

// --- CONEXIÓN A LA BASE DE DATOS ---
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500); // Internal Server Error
    echo "Error de Conexión a la BD: " . $conn->connect_error;
    exit;
}

// --- LÓGICA DE GUARDADO (INSERT O UPDATE) ---
$conn->begin_transaction();

try {
    // 1. Preparar las sentencias de inserción y actualización
    $stmt_update = $conn->prepare(
        "UPDATE libreta SET cliecodignom=?, cliente=?, codprod=?, cantidad=?, concepto=?, precio=?, Entrada=?, salida=?, Saldo=?, fecha_carga=? WHERE id=?"
    );
    
    $stmt_insert = $conn->prepare(
        "INSERT INTO libreta (cliecodignom, cliente, codprod, cantidad, concepto, precio, Entrada, salida, Saldo, fecha_carga) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    // 2. Recorrer los datos y ejecutar la operación correcta
    foreach ($libretaData as $row) {
        // Sanear y asignar los valores a variables, usando valores por defecto
        $id = !empty($row['id']) ? (int)$row['id'] : null;
        $cliecodignom = (int)($row['cliecodignom'] ?? 0);
        $cliente = $row['cliente'] ?? '';
        $codprod = (int)($row['codprod'] ?? 0);
        $cantidad = (int)($row['cantidad'] ?? 0);
        $nombre = $row['nombre'] ?? ''; // <-- CORRECCIÓN: Asignar el nombre a una variable
        $precio = (float)($row['precio'] ?? 0.0);
        $entrada = (float)($row['Entrada'] ?? 0.0);
        $salida = (float)($row['salida'] ?? 0.0);
        $saldo = (float)($row['Saldo'] ?? 0.0);
        $fecha_carga = !empty($row['fecha_carga']) ? $row['fecha_carga'] : null;

        // Si la fila tiene un ID, es una actualización (UPDATE)
        if ($id) {
            $stmt_update->bind_param(
                'isidsddddsi', // CORRECCIÓN: Tipos correctos (i=int, s=string, d=double)
                $cliecodignom, $cliente, $codprod, $cantidad, 
                $nombre, $precio, $entrada, $salida, $saldo, $fecha_carga, $id
            );
            $stmt_update->execute();
        } else { // Si no tiene ID, es un registro nuevo (INSERT)
            $stmt_insert->bind_param(
                'isidsdddds', // CORRECCIÓN: Tipos correctos (i=int, s=string, d=double)
                $cliecodignom, $cliente, $codprod, $cantidad, 
                $nombre, $precio, $entrada, $salida, $saldo, $fecha_carga
            );
            $stmt_insert->execute();
        }
    }

    // 3. Si todo fue bien, confirmar los cambios
    $conn->commit();
    echo "¡Datos guardados correctamente!";

} catch (mysqli_sql_exception $exception) {
    // Si algo falló, revertir todos los cambios
    $conn->rollback();
    http_response_code(500);
    $error_message = "Error al guardar los datos: " . $exception->getMessage();
    
    // --- INICIO: CÓDIGO DE DEPURACIÓN ---
    file_put_contents(dirname(__DIR__) . '/pv_debug.log', "Error de base de datos: " . $exception->getMessage() . "\n", FILE_APPEND);
    // --- FIN: CÓDIGO DE DEPURACIÓN ---

    echo $error_message;
}

// Cerrar las sentencias y la conexión
$stmt_update->close();
$stmt_insert->close();
$conn->close();

?>