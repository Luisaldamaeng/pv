<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

$conn->set_charset("utf8");

if ($q === '') {
    $sql = "SELECT codigo, NOMBRE, APELLIDO, NOM_EMPRE, CEDULA, DIRECCION, TELEFONO
            FROM clientes
            ORDER BY NOMBRE ASC, APELLIDO ASC
            LIMIT 100";
    $result = $conn->query($sql);
} else {
    $param = "%" . mb_strtolower($q, 'UTF-8') . "%";
    $sql = "SELECT codigo, NOMBRE, APELLIDO, NOM_EMPRE, CEDULA, DIRECCION, TELEFONO
            FROM clientes
            WHERE LOWER(NOMBRE) LIKE ? OR LOWER(APELLIDO) LIKE ? OR LOWER(NOM_EMPRE) LIKE ? OR LOWER(CEDULA) LIKE ?
            ORDER BY NOMBRE ASC
            LIMIT 20";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode([]);
        exit;
    }
    $stmt->bind_param('ssss', $param, $param, $param, $param);
    $stmt->execute();
    $result = $stmt->get_result();
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $nom = trim(($row['NOMBRE'] ?? '') . ' ' . ($row['APELLIDO'] ?? ''));
    if ($nom === '' && !empty($row['NOM_EMPRE'])) {
        $nom = trim($row['NOM_EMPRE']);
    } elseif ($nom !== '' && !empty($row['NOM_EMPRE'])) {
        $nom .= ' (' . trim($row['NOM_EMPRE']) . ')';
    }
    $data[] = [
        'codigo' => $row['codigo'],
        'nombre' => $nom,
        'nom_empre' => $row['NOM_EMPRE'] ?? '',
        'cedula' => $row['CEDULA'] ?? '',
        'direccion' => $row['DIRECCION'] ?? '',
        'telefono' => $row['TELEFONO'] ?? ''
    ];
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);

if (isset($stmt) && $stmt) {
    $stmt->close();
}
$conn->close();
?>