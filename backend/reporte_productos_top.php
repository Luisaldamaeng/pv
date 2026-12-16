<?php
/**
 * API de Top Productos
 * 
 * Parametros GET:
 * - periodo: dia | mes | anio
 * - fecha: fecha especifica
 * - limite: cantidad de productos (default 10)
 * - orden: cantidad | monto
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

$conn = new mysqli("localhost", "root", "", "pv");
if ($conn->connect_error) {
    echo json_encode(["error" => "Error de conexion"]);
    exit;
}

$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : 'mes';
$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$limite = isset($_GET['limite']) ? intval($_GET['limite']) : 10;
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'cantidad';

switch ($periodo) {
    case 'dia':
        $fecha_inicio = $fecha;
        $fecha_fin = $fecha;
        break;
    case 'mes':
        $fecha_inicio = date('Y-m-01', strtotime($fecha));
        $fecha_fin = date('Y-m-t', strtotime($fecha));
        break;
    case 'anio':
        $fecha_inicio = date('Y-01-01', strtotime($fecha));
        $fecha_fin = date('Y-12-31', strtotime($fecha));
        break;
    default:
        $fecha_inicio = $fecha;
        $fecha_fin = $fecha;
}

$orden_sql = $orden === 'monto' ? 'MONTO_TOTAL' : 'UNIDADES_VENDIDAS';

$sql = "SELECT 
    d.producto AS CODIGOPROD,
    p.NOMBRE AS PRODUCTO,
    p.COSTO,
    p.PRECIO1 AS PRECIO_VENTA,
    SUM(d.cantidad) AS UNIDADES_VENDIDAS,
    SUM(d.total) AS MONTO_TOTAL,
    COUNT(DISTINCT d.movifact) AS CANTIDAD_FACTURAS,
    ROUND((p.PRECIO1 - p.COSTO), 0) AS GANANCIA_UNITARIA,
    ROUND(((p.PRECIO1 - p.COSTO) * SUM(d.cantidad)), 0) AS GANANCIA_TOTAL
FROM detalle d
JOIN head_fact h ON d.movifact = h.MOVIFACT
LEFT JOIN producto p ON d.producto = p.CODIGOPROD
WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
GROUP BY d.producto, p.NOMBRE, p.COSTO, p.PRECIO1
ORDER BY $orden_sql DESC
LIMIT $limite";

$result = $conn->query($sql);
$productos = [];
$total_unidades = 0;
$total_monto = 0;

while ($row = $result->fetch_assoc()) {
    $total_unidades += $row['UNIDADES_VENDIDAS'];
    $total_monto += $row['MONTO_TOTAL'];
    $productos[] = $row;
}

// Calcular porcentaje de participacion
foreach ($productos as &$p) {
    $p['PORCENTAJE_UNIDADES'] = $total_unidades > 0 ? round(($p['UNIDADES_VENDIDAS'] / $total_unidades) * 100, 1) : 0;
    $p['PORCENTAJE_MONTO'] = $total_monto > 0 ? round(($p['MONTO_TOTAL'] / $total_monto) * 100, 1) : 0;
}

echo json_encode([
    "productos" => $productos,
    "totales" => [
        "unidades" => $total_unidades,
        "monto" => $total_monto
    ],
    "periodo" => [
        "inicio" => $fecha_inicio,
        "fin" => $fecha_fin
    ]
]);

$conn->close();
?>