<?php
/**
 * API de Reporte de Contado
 * 
 * Parametros GET:
 * - periodo: dia | mes | anio
 * - fecha: fecha especifica
 * - accion: resumen | detalle | horas
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

$conn = new mysqli("localhost", "root", "", "pv");
if ($conn->connect_error) {
    echo json_encode(["error" => "Error de conexion"]);
    exit;
}

$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : 'dia';
$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$accion = isset($_GET['accion']) ? $_GET['accion'] : 'resumen';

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

if ($accion === 'resumen') {
    $sql = "SELECT 
        COUNT(DISTINCT h.MOVIFACT) AS cantidad_facturas,
        COALESCE(SUM(h.TOTAL), 0) AS total_contado,
        COALESCE(AVG(h.TOTAL), 0) AS promedio_factura,
        COALESCE(SUM(h.TOTEXENTA), 0) AS total_exenta,
        COALESCE(SUM(h.TOTGRAV10), 0) AS total_grav10,
        COALESCE(SUM(h.TOTGRAV5), 0) AS total_grav5,
        COALESCE(SUM(h.IVA10), 0) AS iva10,
        COALESCE(SUM(h.IVA5), 0) AS iva5,
        MIN(h.TOTAL) AS venta_minima,
        MAX(h.TOTAL) AS venta_maxima
    FROM head_fact h
    WHERE NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT)
    AND h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'";
    
    $result = $conn->query($sql);
    $resumen = $result->fetch_assoc();
    
    // Ventas por dia
    $sql_diario = "SELECT 
        h.FECHA,
        COUNT(DISTINCT h.MOVIFACT) AS cantidad_facturas,
        SUM(h.TOTAL) AS total_ventas
    FROM head_fact h
    WHERE NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT)
    AND h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    GROUP BY h.FECHA
    ORDER BY h.FECHA";
    
    $result_d = $conn->query($sql_diario);
    $ventas_diarias = [];
    while ($row = $result_d->fetch_assoc()) {
        $ventas_diarias[] = $row;
    }
    
    echo json_encode([
        "resumen" => $resumen,
        "ventas_diarias" => $ventas_diarias
    ]);
}

elseif ($accion === 'detalle') {
    $sql = "SELECT 
        h.MOVIFACT,
        h.FECHA,
        h.BOLETA,
        h.TOTAL,
        h.TIPO,
        COALESCE(c.NOMBRE, '') AS CLIENTE_NOMBRE,
        h.IVA10,
        h.IVA5
    FROM head_fact h
    LEFT JOIN clientes c ON h.CLIENTE = c.codigo
    WHERE NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT)
    AND h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    ORDER BY h.FECHA DESC, h.MOVIFACT DESC";
    
    $result = $conn->query($sql);
    $facturas = [];
    while ($row = $result->fetch_assoc()) {
        $facturas[] = $row;
    }
    
    echo json_encode(["facturas" => $facturas]);
}

$conn->close();
?>