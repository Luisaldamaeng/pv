<?php
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

$id = $_GET['id'] ?? null;

if (!$id || $id === '0') {
    echo json_encode(['status' => 'error', 'message' => 'Falta el ID del producto']);
    exit;
}

$sql = "SELECT * FROM costo_mercaderia WHERE codigoprod = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['status' => 'error', 'message' => 'Error en la consulta: ' . $conn->error]);
    exit;
}
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

$data = $result->fetch_assoc();

if ($data) {
    echo json_encode(['status' => 'success', 'data' => $data]);
} else {
    echo json_encode(['status' => 'empty']);
}

$stmt->close();
$conn->close();
?>