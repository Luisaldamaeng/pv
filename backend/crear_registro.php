<?php

require 'config.php';

header('Content-Type: application/json');

$id_duplicar = $_POST['id_duplicar'] ?? null;

if ($id_duplicar) {
    // 1. Obtener todas las columnas excepto CODIGOPROD
    $result = $conn->query("SHOW COLUMNS FROM producto");
    $columns = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if ($row['Field'] !== 'CODIGOPROD') {
                $columns[] = "`" . $row['Field'] . "`";
            }
        }
    }
    
    if (empty($columns)) {
        die(json_encode(['status' => 'error', 'message' => 'No se pudieron obtener las columnas de la tabla.']));
    }

    $colList = implode(", ", $columns);
    
    // 2. Insertar seleccionando desde el mismo registro
    $sql = "INSERT INTO producto ($colList) SELECT $colList FROM producto WHERE CODIGOPROD = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die(json_encode(['status' => 'error', 'message' => 'Error al preparar (duplicar_db): ' . $conn->error]));
    }
    $stmt->bind_param('i', $id_duplicar);
    
    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;
        echo json_encode(['status' => 'success', 'message' => 'Producto duplicado con éxito.', 'new_id' => $new_id]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// Lógica original de "Nuevo Producto"
$nombre = $_POST['nombre'] ?? null;
$precio1 = $_POST['precio1'] ?? null;
$codbar = $_POST['codbar'] ?? null;
$selecc = isset($_POST['selecc']) ? 1 : 0;
$costo = !empty($_POST['costo']) ? (float) $_POST['costo'] : 0;
$anotacion = $_POST['anotacion'] ?? '';
$codnumeri = !empty($_POST['CODNUMERI']) ? (int) $_POST['CODNUMERI'] : 0;
$codigoprod_temp = $_POST['codigoprod_temp'] ?? null;

if ($codigoprod_temp) {
    // Falback retrocompatibilidad temporal (ya no se usaría)
    $sql = "INSERT INTO producto (codigoprod, nombre, precio1, codbar, selecc, costo, anotacion, CODNUMERI) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die(json_encode(['status' => 'error', 'message' => 'Error al preparar (duplicar): ' . $conn->error]));
    }
    $stmt->bind_param('ssdsisss', $codigoprod_temp, $nombre, $precio1, $codbar, $selecc, $costo, $anotacion, $codnumeri);
} else {
    if (empty($nombre) || empty($precio1)) {
        die(json_encode(['status' => 'error', 'message' => 'Nombre y precio son obligatorios']));
    }
    $sql = "INSERT INTO producto (nombre, precio1, codbar, selecc, costo, anotacion, CODNUMERI) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die(json_encode(['status' => 'error', 'message' => 'Error al preparar (nuevo): ' . $conn->error]));
    }
    $stmt->bind_param('sdsisss', $nombre, $precio1, $codbar, $selecc, $costo, $anotacion, $codnumeri);
}

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => $codigoprod_temp ? 'Producto duplicado con éxito.' : 'Producto creado con éxito.']);
} else {
    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>