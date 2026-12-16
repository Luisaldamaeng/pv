<?php
/**
 * API Principal de Reportes de Ventas
 * 
 * Parametros GET:
 * - fecha_desde: fecha de inicio (opcional)
 * - fecha_hasta: fecha de fin (opcional, default = hoy)
 * - forma_pago: todos | contado | credito
 * - producto_id: filtrar por producto especifico (opcional)
 * - accion: resumen | detalle | grafico
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

$conn = new mysqli("localhost", "root", "", "pv");
if ($conn->connect_error) {
    echo json_encode(["error" => "Error de conexion: " . $conn->connect_error]);
    exit;
}

$fecha_desde = isset($_GET['fecha_desde']) && $_GET['fecha_desde'] !== '' ? $_GET['fecha_desde'] : date('Y-m-d');
$fecha_hasta = isset($_GET['fecha_hasta']) && $_GET['fecha_hasta'] !== '' ? $_GET['fecha_hasta'] : date('Y-m-d');
$forma_pago = isset($_GET['forma_pago']) ? $_GET['forma_pago'] : 'todos';
$producto_id = isset($_GET['producto_id']) ? intval($_GET['producto_id']) : null;
$accion = isset($_GET['accion']) ? $_GET['accion'] : 'resumen';

$fecha_inicio = $fecha_desde;
$fecha_fin = $fecha_hasta;

function filtrarFormaPago($fp) {
    if ($fp === 'credito') {
        return "AND EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT)";
    } elseif ($fp === 'contado') {
        return "AND NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT)";
    }
    return "";
}

$filtro_fp = filtrarFormaPago($forma_pago);

// Resumen general
if ($accion === 'resumen') {
    $sql = "SELECT 
        COUNT(DISTINCT h.MOVIFACT) AS cantidad_facturas,
        COALESCE(SUM(h.TOTAL), 0) AS total_ventas,
        COALESCE(AVG(h.TOTAL), 0) AS promedio_factura,
        COALESCE(SUM(CASE WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) THEN h.TOTAL ELSE 0 END), 0) AS total_credito,
        COALESCE(SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) THEN h.TOTAL ELSE 0 END), 0) AS total_contado,
        COUNT(DISTINCT CASE WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) THEN h.MOVIFACT END) AS facturas_credito,
        COUNT(DISTINCT CASE WHEN NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) THEN h.MOVIFACT END) AS facturas_contado,
        COALESCE(SUM(h.TOTEXENTA), 0) AS total_exenta,
        COALESCE(SUM(h.TOTGRAV10), 0) AS total_grav10,
        COALESCE(SUM(h.TOTGRAV5), 0) AS total_grav5,
        COALESCE(SUM(h.IVA10), 0) AS iva10,
        COALESCE(SUM(h.IVA5), 0) AS iva5
    FROM head_fact h
    WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    $filtro_fp";
    
    $result = $conn->query($sql);
    $resumen = $result->fetch_assoc();
    
    // Top 5 productos del periodo
    $sql_top = "SELECT 
        d.producto AS CODIGOPROD,
        p.NOMBRE AS PRODUCTO,
        SUM(d.cantidad) AS UNIDADES_VENDIDAS,
        SUM(d.total) AS MONTO_TOTAL
    FROM detalle d
    JOIN head_fact h ON d.movifact = h.MOVIFACT
    LEFT JOIN producto p ON d.producto = p.CODIGOPROD
    WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    $filtro_fp
    GROUP BY d.producto, p.NOMBRE
    ORDER BY UNIDADES_VENDIDAS DESC
    LIMIT 5";
    
    $result_top = $conn->query($sql_top);
    $top_productos = [];
    while ($row = $result_top->fetch_assoc()) {
        $top_productos[] = $row;
    }
    
    // Ventas por dia (si es mes o anio)
    $sql_diario = "SELECT 
        h.FECHA,
        COUNT(DISTINCT h.MOVIFACT) AS cantidad_facturas,
        SUM(h.TOTAL) AS total_ventas
    FROM head_fact h
    WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    $filtro_fp
    GROUP BY h.FECHA
    ORDER BY h.FECHA";
    
    $result_diario = $conn->query($sql_diario);
    $ventas_diarias = [];
    while ($row = $result_diario->fetch_assoc()) {
        $ventas_diarias[] = $row;
    }
    
    echo json_encode([
        "resumen" => $resumen,
        "top_productos" => $top_productos,
        "ventas_diarias" => $ventas_diarias,
        "periodo" => [
            "inicio" => $fecha_inicio,
            "fin" => $fecha_fin
        ]
    ]);
}

// Detalle de facturas
elseif ($accion === 'detalle') {
    $sql = "SELECT 
        h.MOVIFACT,
        h.FECHA,
        h.TOTAL,
        h.TIPO,
        h.BOLETA,
        h.CLIENTE AS CLIENTE_COD,
        COALESCE(c.NOMBRE, '') AS CLIENTE_NOMBRE,
        CASE 
            WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) 
            THEN 'CREDITO' 
            ELSE 'CONTADO' 
        END AS FORMA_PAGO,
        h.IVA10,
        h.IVA5
    FROM head_fact h
    LEFT JOIN clientes c ON h.CLIENTE = c.codigo
    WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    $filtro_fp
    ORDER BY h.FECHA ASC, h.MOVIFACT ASC";
    
    $result = $conn->query($sql);
    $facturas = [];
    while ($row = $result->fetch_assoc()) {
        $facturas[] = $row;
    }
    
    echo json_encode(["facturas" => $facturas]);
}

// Datos para graficos
elseif ($accion === 'grafico') {
    // Ventas por forma de pago
    $sql_forma = "SELECT 
        CASE 
            WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) 
            THEN 'CREDITO' 
            ELSE 'CONTADO' 
        END AS FORMA_PAGO,
        COUNT(DISTINCT h.MOVIFACT) AS cantidad,
        SUM(h.TOTAL) AS total
    FROM head_fact h
    WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    GROUP BY FORMA_PAGO";
    
    $result_forma = $conn->query($sql_forma);
    $por_forma_pago = [];
    while ($row = $result_forma->fetch_assoc()) {
        $por_forma_pago[] = $row;
    }
    
    // Top 10 productos
    $sql_top = "SELECT 
        p.NOMBRE AS PRODUCTO,
        SUM(d.cantidad) AS UNIDADES,
        SUM(d.total) AS MONTO
    FROM detalle d
    JOIN head_fact h ON d.movifact = h.MOVIFACT
    LEFT JOIN producto p ON d.producto = p.CODIGOPROD
    WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    GROUP BY d.producto, p.NOMBRE
    ORDER BY UNIDADES DESC
    LIMIT 10";
    
    $result_top = $conn->query($sql_top);
    $top_10 = [];
    while ($row = $result_top->fetch_assoc()) {
        $top_10[] = $row;
    }
    
    echo json_encode([
        "por_forma_pago" => $por_forma_pago,
        "top_10_productos" => $top_10
    ]);
}

$conn->close();
?>