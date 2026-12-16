<?php
/**
 * Script para crear vistas de reportes de ventas
 * Ejecutar una sola vez para configurar las vistas en la BD
 */

require_once 'config.php';

$conn = new mysqli("localhost", "root", "", "pv");

if ($conn->connect_error) {
    die("Error de conexion: " . $conn->connect_error);
}

// Vista resumen de ventas
$sql1 = "CREATE OR REPLACE VIEW vista_ventas AS
SELECT 
    h.MOVIFACT,
    h.FECHA,
    h.CLIENTE AS CLIENTE_COD,
    c.NOMBRE AS CLIENTE_NOMBRE,
    h.TOTAL,
    h.TIPO,
    CASE 
        WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) 
        THEN 'CREDITO' 
        ELSE 'CONTADO' 
    END AS FORMA_PAGO,
    h.IVA10,
    h.IVA5,
    h.TOTEXENTA,
    h.TOTGRAV10,
    h.TOTGRAV5
FROM head_fact h
LEFT JOIN clientes c ON h.CLIENTE = c.codigo;";

// Vista detalle de ventas por producto
$sql2 = "CREATE OR REPLACE VIEW vista_detalle_ventas AS
SELECT 
    d.movifact,
    d.fecha,
    d.producto AS CODIGOPROD,
    p.NOMBRE AS PRODUCTO,
    d.cantidad,
    d.precio,
    d.total,
    CASE 
        WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = d.movifact) 
        THEN 'CREDITO' 
        ELSE 'CONTADO' 
    END AS FORMA_PAGO
FROM detalle d
JOIN head_fact h ON d.movifact = h.MOVIFACT
LEFT JOIN producto p ON d.producto = p.CODIGOPROD;";

// Vista de credito pendiente (una fila por registro en libreta)
$sql3 = "CREATE OR REPLACE VIEW vista_credito_pendiente AS
SELECT 
    l.id AS LIBRETA_ID,
    l.codigofact AS MOVIFACT,
    l.cliente AS CLIENTE_NOMBRE,
    l.concepto,
    l.cantidad,
    l.entrada AS MONTO_TOTAL,
    l.salida AS TOTAL_PAGADO,
    l.saldo AS SALDO_PENDIENTE,
    l.fecha_carga AS FECHA,
    l.estado,
    l.metodo_pago,
    l.usuario
FROM libreta l;";

// Vista resumen credito por factura
$sql4 = "CREATE OR REPLACE VIEW vista_credito_resumen AS
SELECT 
    l.codigofact AS MOVIFACT,
    l.cliente AS CLIENTE_NOMBRE,
    MIN(l.fecha_carga) AS FECHA,
    SUM(l.entrada) AS MONTO_TOTAL,
    SUM(l.salida) AS TOTAL_PAGADO,
    SUM(l.saldo) AS SALDO_PENDIENTE,
    CASE 
        WHEN SUM(l.saldo) <= 0 THEN 'PAGADO'
        WHEN SUM(l.saldo) > 0 THEN 'PENDIENTE'
    END AS ESTADO
FROM libreta l
GROUP BY l.codigofact, l.cliente;";

$views = [
    'vista_ventas' => $sql1,
    'vista_detalle_ventas' => $sql2,
    'vista_credito_pendiente' => $sql3,
    'vista_credito_resumen' => $sql4,
];

foreach ($views as $name => $sql) {
    echo "Creando $name... ";
    if ($conn->query($sql) === TRUE) {
        echo "OK\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}

$conn->close();
echo "\nVistas creadas exitosamente!";
?>