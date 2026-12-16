<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$sql = "SELECT MAX(MOVIFACT) AS maxmov FROM head_fact";
$result = $conn->query($sql);

$nextMovifact = 1;
if ($result && $row = $result->fetch_assoc()) {
    $nextMovifact = intval($row['maxmov']) + 1;
}

$sql2 = "SELECT numeracio FROM tipo_doc WHERE codigo = 1";
$result2 = $conn->query($sql2);

$nextBoleta = 1;
if ($result2 && $row2 = $result2->fetch_assoc()) {
    $nextBoleta = intval($row2['numeracio']) + 1;
}

echo json_encode([
    'movifact' => $nextMovifact,
    'boleta' => $nextBoleta
], JSON_UNESCAPED_UNICODE);

$conn->close();
?>