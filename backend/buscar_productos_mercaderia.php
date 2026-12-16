<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

if ($q === '') {
    echo json_encode([]);
    exit;
}

$conn->set_charset("utf8");

$select_columns = "SELECT codigoprod AS id, nombre, codbar";

if (is_numeric($q)) {
    $sql = "$select_columns FROM producto WHERE codigoprod = ? OR codbar = ? LIMIT 10";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('ss', $q, $q);
    }
} else {
    $sql = "$select_columns FROM producto WHERE LOWER(nombre) LIKE ? LIMIT 10";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $param = "%" . mb_strtolower($q, 'UTF-8') . "%";
        $stmt->bind_param('s', $param);
    }
}

if (!$stmt) {
    echo json_encode([]);
    exit;
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);

$stmt->close();
$conn->close();
?>
