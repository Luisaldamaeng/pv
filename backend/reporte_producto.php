<?php
/**
 * API de Reporte por Producto
 * 
 * Parametros GET:
 * - producto_id: codigo del producto
 * - fecha_desde: fecha de inicio
 * - fecha_hasta: fecha de fin
 * - accion: resumen | detalle | evolucion
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

$conn = new mysqli("localhost", "root", "", "pv");
if ($conn->connect_error) {
    echo json_encode(["error" => "Error de conexion"]);
    exit;
}

$producto_id = isset($_GET['producto_id']) ? intval($_GET['producto_id']) : null;
$fecha_desde = isset($_GET['fecha_desde']) && $_GET['fecha_desde'] !== '' ? $_GET['fecha_desde'] : date('Y-m-d');
$fecha_hasta = isset($_GET['fecha_hasta']) && $_GET['fecha_hasta'] !== '' ? $_GET['fecha_hasta'] : date('Y-m-d');
$accion = isset($_GET['accion']) ? $_GET['accion'] : 'resumen';

$fecha_inicio = $fecha_desde;
$fecha_fin = $fecha_hasta;

if ($accion === 'resumen') {
    if (!$producto_id) {
        // Listar todos los productos vendidos en el periodo
        $sql = "SELECT 
            d.producto AS CODIGOPROD,
            p.NOMBRE AS PRODUCTO,
            p.COSTO,
            p.PRECIO1,
            SUM(d.cantidad) AS UNIDADES_VENDIDAS,
            SUM(d.total) AS MONTO_TOTAL,
            COUNT(DISTINCT d.movifact) AS CANTIDAD_FACTURAS,
            CASE 
                WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = d.movifact) 
                THEN 'CREDITO' 
                ELSE 'CONTADO' 
            END AS FORMA_PAGO
        FROM detalle d
        JOIN head_fact h ON d.movifact = h.MOVIFACT
        LEFT JOIN producto p ON d.producto = p.CODIGOPROD
        WHERE h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
        GROUP BY d.producto, p.NOMBRE, p.COSTO, p.PRECIO1, FORMA_PAGO
        ORDER BY UNIDADES_VENDIDAS DESC";
        
        $result = $conn->query($sql);
        $productos = [];
        while ($row = $result->fetch_assoc()) {
            $productos[] = $row;
        }
        
        echo json_encode(["productos" => $productos]);
    } else {
        // Resumen de un producto especifico
        $sql = "SELECT 
            p.CODIGOPROD,
            p.NOMBRE,
            p.COSTO,
            p.PRECIO1 AS PRECIO_VENTA,
            p.EXISTENCIA,
            SUM(d.cantidad) AS UNIDADES_VENDIDAS,
            SUM(d.total) AS MONTO_TOTAL,
            (p.PRECIO1 - p.COSTO) AS GANANCIA_UNITARIA,
            ((p.PRECIO1 - p.COSTO) * SUM(d.cantidad)) AS GANANCIA_TOTAL
        FROM producto p
        LEFT JOIN detalle d ON p.CODIGOPROD = d.producto
        LEFT JOIN head_fact h ON d.movifact = h.MOVIFACT AND h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
        WHERE p.CODIGOPROD = $producto_id
        GROUP BY p.CODIGOPROD, p.NOMBRE, p.COSTO, p.PRECIO1, p.EXISTENCIA";
        
        $result = $conn->query($sql);
        $producto = $result->fetch_assoc();
        
        // Desglose por forma de pago
        $sql_fp = "SELECT 
            CASE 
                WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = d.movifact) 
                THEN 'CREDITO' 
                ELSE 'CONTADO' 
            END AS FORMA_PAGO,
            SUM(d.cantidad) AS UNIDADES,
            SUM(d.total) AS MONTO
        FROM detalle d
        JOIN head_fact h ON d.movifact = h.MOVIFACT
        WHERE d.producto = $producto_id AND h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
        GROUP BY FORMA_PAGO";
        
        $result_fp = $conn->query($sql_fp);
        $desglose_fp = [];
        while ($row = $result_fp->fetch_assoc()) {
            $desglose_fp[] = $row;
        }
        
        echo json_encode([
            "producto" => $producto,
            "desglose_forma_pago" => $desglose_fp
        ]);
    }
}

elseif ($accion === 'detalle') {
    $sql = "SELECT 
        d.movifact,
        h.FECHA,
        h.BOLETA,
        d.cantidad,
        d.precio,
        d.total,
        COALESCE(c.NOMBRE, '') AS CLIENTE,
        CASE 
            WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = d.movifact) 
            THEN 'CREDITO' 
            ELSE 'CONTADO' 
        END AS FORMA_PAGO
    FROM detalle d
    JOIN head_fact h ON d.movifact = h.MOVIFACT
    LEFT JOIN clientes c ON h.CLIENTE = c.codigo
    WHERE d.producto = $producto_id AND h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    ORDER BY h.FECHA DESC";
    
    $result = $conn->query($sql);
    $ventas = [];
    while ($row = $result->fetch_assoc()) {
        $ventas[] = $row;
    }
    
    echo json_encode(["ventas" => $ventas]);
}

elseif ($accion === 'evolucion') {
    $sql = "SELECT 
        h.FECHA,
        SUM(d.cantidad) AS UNIDADES,
        SUM(d.total) AS MONTO
    FROM detalle d
    JOIN head_fact h ON d.movifact = h.MOVIFACT
    WHERE d.producto = $producto_id AND h.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    GROUP BY h.FECHA
    ORDER BY h.FECHA";
    
    $result = $conn->query($sql);
    $evolucion = [];
    while ($row = $result->fetch_assoc()) {
        $evolucion[] = $row;
    }
    
    echo json_encode(["evolucion" => $evolucion]);
}

$conn->close();
?>