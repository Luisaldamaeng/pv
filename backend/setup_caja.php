<?php
require 'config.php';

$conn->set_charset("utf8");

$sqls = [];

$sqls['cajeros'] = "CREATE TABLE IF NOT EXISTS cajeros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    pin_hash VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

$sqls['cajas_aperturas'] = "CREATE TABLE IF NOT EXISTS cajas_aperturas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_cajero INT NOT NULL,
    fondo_inicial DECIMAL(15,2) NOT NULL DEFAULT 0,
    fecha_apertura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_cierre DATETIME NULL,
    estado VARCHAR(10) NOT NULL DEFAULT 'ABIERTA',
    esperado_cierre DECIMAL(15,2) NULL,
    contado_cierre DECIMAL(15,2) NULL,
    diferencia DECIMAL(15,2) NULL,
    INDEX idx_estado (estado),
    INDEX idx_cajero_estado (id_cajero, estado),
    CONSTRAINT fk_aperturas_cajero FOREIGN KEY (id_cajero) REFERENCES cajeros(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

$sqls['caja_movimientos'] = "CREATE TABLE IF NOT EXISTS caja_movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_apertura INT NOT NULL,
    tipo VARCHAR(10) NOT NULL,
    monto DECIMAL(15,2) NOT NULL,
    concepto VARCHAR(150) NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_apertura (id_apertura),
    CONSTRAINT fk_movimientos_apertura FOREIGN KEY (id_apertura) REFERENCES cajas_aperturas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

header('Content-Type: text/plain; charset=utf-8');

foreach ($sqls as $tabla => $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Tabla {$tabla} OK\n";
    } else {
        echo "Error en tabla {$tabla}: " . $conn->error . "\n";
    }
}

$columnas_head_fact = ['CAJERO', 'IDTURNO'];

foreach ($columnas_head_fact as $columna) {
    $col = $conn->real_escape_string($columna);
    $check = $conn->query(
        "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'head_fact' AND COLUMN_NAME = '$col'"
    );
    $existe = $check && $check->fetch_assoc()['total'] > 0;

    if ($existe) {
        echo "Columna head_fact.{$columna} ya existe, omitida\n";
        continue;
    }

    if ($conn->query("ALTER TABLE head_fact ADD COLUMN {$columna} INT NULL") === TRUE) {
        echo "Columna head_fact.{$columna} agregada OK\n";
    } else {
        echo "Error agregando head_fact.{$columna}: " . $conn->error . "\n";
    }
}

$conn->close();
?>
