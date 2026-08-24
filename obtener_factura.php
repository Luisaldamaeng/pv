<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$movifact = intval($_GET['movifact'] ?? 0);

if (!$movifact) {
    echo json_encode(['success' => false, 'message' => 'Numero de factura no valido']);
    exit;
}

$conn->set_charset("utf8");

$sql = "SELECT h.*, c.NOMBRE, c.APELLIDO, c.CEDULA, c.RUC, c.NOM_EMPRE
        FROM head_fact h
        LEFT JOIN clientes c ON h.CLIENTE = c.codigo
        WHERE h.MOVIFACT = $movifact";
$result = $conn->query($sql);

if (!$result || $result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Factura no encontrada']);
    exit;
}

$factura = $result->fetch_assoc();

$nomCli = trim(($factura['NOMBRE'] ?? '') . ' ' . ($factura['APELLIDO'] ?? ''));
if ($nomCli === '' && !empty($factura['NOM_EMPRE'])) {
    $nomCli = trim($factura['NOM_EMPRE']);
}
$factura['CLIENTE_NOMBRE'] = $nomCli;
$factura['RUC'] = !empty($factura['RUC']) ? $factura['RUC'] : ($factura['CEDULA'] ?? '');

$sqlDet = "SELECT * FROM detalle WHERE movifact = $movifact";
$resultDet = $conn->query($sqlDet);

$detalle = [];
if ($resultDet) {
    while ($row = $resultDet->fetch_assoc()) {
        $detalle[] = $row;
    }
}

echo json_encode([
    'success' => true,
    'factura' => $factura,
    'detalle' => $detalle
], JSON_UNESCAPED_UNICODE);

$conn->close();
?>