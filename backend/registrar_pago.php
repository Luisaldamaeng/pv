<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Datos invalidos']);
    exit;
}

$movifact = intval($input['movifact'] ?? 0);
$monto = intval($input['monto'] ?? 0);
$metodo = $conn->real_escape_string($input['metodo'] ?? '');
$referencia = $conn->real_escape_string($input['referencia'] ?? '');

if ($movifact <= 0 || $monto <= 0 || empty($metodo)) {
    echo json_encode(['success' => false, 'message' => 'Campos obligatorios incompletos']);
    exit;
}

if (!in_array($metodo, ['efectivo', 'tarjeta', 'transferencia', 'cheque'])) {
    echo json_encode(['success' => false, 'message' => 'Metodo de pago invalido']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO pagos (movifact, monto, metodo, referencia) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiss", $movifact, $monto, $metodo, $referencia);

if ($stmt->execute()) {
    $pagoId = $stmt->insert_id;

    // Actualizar PAGADO en head_fact
    $conn->query("UPDATE head_fact SET PAGADO = PAGADO + $monto WHERE MOVIFACT = $movifact");

    // Verificar saldo
    $res = $conn->query("SELECT TOTAL, PAGADO FROM head_fact WHERE MOVIFACT = $movifact");
    $row = $res->fetch_assoc();
    $saldo = $row['TOTAL'] - $row['PAGADO'];

    echo json_encode([
        'success' => true,
        'pago_id' => $pagoId,
        'total' => intval($row['TOTAL']),
        'pagado' => intval($row['PAGADO']),
        'saldo' => intval($saldo)
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al registrar pago: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>
