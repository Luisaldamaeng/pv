<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
ini_set('display_errors', 0);

try {
    require 'config.php';

    // Intentar una consulta simple para verificar que la DB responde
    $result = $conn->query("SELECT 1 AS ok");
    if ($result === false) {
        throw new Exception('Consulta fallida: ' . $conn->error);
    }

    $row = $result->fetch_assoc();
    $conn->close();

    echo json_encode([
        'status' => 'ok',
        'message' => 'Base de datos conectada',
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode([
        'status' => 'error',
        'message' => 'Error de conexión a la base de datos',
        'detail' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
