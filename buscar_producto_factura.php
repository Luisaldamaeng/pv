<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

if ($q === '') {
    echo json_encode([]);
    exit;
}

$conn->set_charset("utf8");

$select_columns = "SELECT CODIGOPROD AS id, NOMBRE, PRECIO1, CODBAR, EXISTENCIA";

if (is_numeric($q)) {
    $sql = "$select_columns FROM producto WHERE CODIGOPROD = ? OR CODBAR = ? LIMIT 10";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('ss', $q, $q);
    }
} else {
    $sql = "$select_columns FROM producto WHERE LOWER(NOMBRE) LIKE ? LIMIT 10";
    $param = "%" . mb_strtolower($q, 'UTF-8') . "%";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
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

echo json_encode($data, JSON_UNESCAPED_UNICODE);

$stmt->close();
$conn->close();
?>