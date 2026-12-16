<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$results = [];

// 1. Agregar campos a tabla libreta
$campos_nuevos = [
    "ALTER TABLE libreta ADD COLUMN fecha_pago DATE NULL AFTER saldo",
    "ALTER TABLE libreta ADD COLUMN metodo_pago VARCHAR(20) NULL AFTER fecha_pago",
    "ALTER TABLE libreta ADD COLUMN referencia VARCHAR(100) NULL AFTER metodo_pago",
    "ALTER TABLE libreta ADD COLUMN estado VARCHAR(15) DEFAULT 'pendiente' AFTER referencia",
    "ALTER TABLE libreta ADD COLUMN usuario VARCHAR(50) NULL AFTER estado"
];

foreach ($campos_nuevos as $sql) {
    if ($conn->query($sql)) {
        $results[] = ['success' => true, 'sql' => $sql];
    } else {
        // Ignorar error si el campo ya existe
        if (strpos($conn->error, 'Duplicate column') === false) {
            $results[] = ['success' => false, 'sql' => $sql, 'error' => $conn->error];
        }
    }
}

// 2. Crear tabla libreta_pagos
$sql_pagos = "CREATE TABLE IF NOT EXISTS libreta_pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libreta_id INT NOT NULL,
    movifact INT,
    monto INT NOT NULL,
    metodo VARCHAR(20) NOT NULL,
    referencia VARCHAR(100),
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    usuario VARCHAR(50),
    INDEX idx_libreta (libreta_id),
    INDEX idx_movifact (movifact)
)";

if ($conn->query($sql_pagos)) {
    $results[] = ['success' => true, 'sql' => 'CREATE TABLE libreta_pagos'];
} else {
    $results[] = ['success' => false, 'sql' => 'CREATE TABLE libreta_pagos', 'error' => $conn->error];
}

// 3. Migrar datos existentes - calcular saldo y estado
$sql_migrar = "UPDATE libreta SET 
    saldo = entrada - salida,
    estado = CASE 
        WHEN (entrada - salida) <= 0 THEN 'pagado'
        WHEN salida > 0 THEN 'parcial'
        ELSE 'pendiente'
    END
WHERE saldo IS NULL OR estado IS NULL";

if ($conn->query($sql_migrar)) {
    $results[] = ['success' => true, 'sql' => 'Migrar datos existentes', 'affected' => $conn->affected_rows];
} else {
    $results[] = ['success' => false, 'sql' => 'Migrar datos', 'error' => $conn->error];
}

$conn->close();

echo json_encode(['success' => true, 'results' => $results], JSON_UNESCAPED_UNICODE);
?>
