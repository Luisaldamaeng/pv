<?php
/**
 * API de Reporte de Credito
 * 
 * Parametros GET:
 * - fecha_desde: fecha de inicio
 * - fecha_hasta: fecha de fin
 * - estado: pendiente | pagado | todos
 * - accion: resumen | detalle | clientes
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

$conn = new mysqli("localhost", "root", "", "pv");
if ($conn->connect_error) {
    echo json_encode(["error" => "Error de conexion"]);
    exit;
}

$fecha_desde = isset($_GET['fecha_desde']) && $_GET['fecha_desde'] !== '' ? $_GET['fecha_desde'] : date('Y-m-d');
$fecha_hasta = isset($_GET['fecha_hasta']) && $_GET['fecha_hasta'] !== '' ? $_GET['fecha_hasta'] : date('Y-m-d');
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
$accion = isset($_GET['accion']) ? $_GET['accion'] : 'resumen';

$fecha_inicio = $fecha_desde;
$fecha_fin = $fecha_hasta;

$filtro_estado = "";
if ($estado === 'pendiente') {
    $filtro_estado = "WHERE SALDO_PENDIENTE > 0";
} elseif ($estado === 'pagado') {
    $filtro_estado = "WHERE SALDO_PENDIENTE <= 0";
}

if ($accion === 'resumen') {
    $sql = "SELECT 
        COUNT(*) AS total_creditos,
        SUM(MONTO_TOTAL) AS total_otorgado,
        SUM(TOTAL_PAGADO) AS total_pagado,
        SUM(SALDO_PENDIENTE) AS total_pendiente,
        COUNT(CASE WHEN SALDO_PENDIENTE > 0 THEN 1 END) AS creditos_pendientes,
        COUNT(CASE WHEN SALDO_PENDIENTE <= 0 THEN 1 END) AS creditos_pagados
    FROM vista_credito_resumen
    WHERE FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'";
    
    $result = $conn->query($sql);
    $resumen = $result->fetch_assoc();
    
    // Credito por cliente
    $sql_clientes = "SELECT 
        CLIENTE_NOMBRE,
        COUNT(*) AS CANTIDAD_CREDITOS,
        SUM(MONTO_TOTAL) AS MONTO_TOTAL,
        SUM(SALDO_PENDIENTE) AS SALDO_PENDIENTE
    FROM vista_credito_resumen
    WHERE FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    GROUP BY CLIENTE_NOMBRE
    ORDER BY MONTO_TOTAL DESC";
    
    $result_c = $conn->query($sql_clientes);
    $por_cliente = [];
    while ($row = $result_c->fetch_assoc()) {
        $por_cliente[] = $row;
    }
    
    echo json_encode([
        "resumen" => $resumen,
        "por_cliente" => $por_cliente
    ]);
}

elseif ($accion === 'detalle') {
    $sql = "SELECT 
        v.LIBRETA_ID,
        v.MOVIFACT,
        v.CLIENTE_NOMBRE,
        v.concepto,
        v.cantidad,
        v.MONTO_TOTAL,
        v.TOTAL_PAGADO,
        v.SALDO_PENDIENTE,
        v.FECHA,
        v.estado,
        v.metodo_pago,
        v.usuario
    FROM vista_credito_pendiente v
    WHERE v.FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    $filtro_estado
    ORDER BY v.FECHA DESC";
    
    $result = $conn->query($sql);
    $creditos = [];
    while ($row = $result->fetch_assoc()) {
        $creditos[] = $row;
    }
    
    echo json_encode(["creditos" => $creditos]);
}

elseif ($accion === 'clientes') {
    $sql = "SELECT 
        CLIENTE_NOMBRE,
        COUNT(*) AS CANTIDAD_CREDITOS,
        SUM(MONTO_TOTAL) AS MONTO_TOTAL,
        SUM(TOTAL_PAGADO) AS TOTAL_PAGADO,
        SUM(SALDO_PENDIENTE) AS SALDO_PENDIENTE,
        MIN(FECHA) AS PRIMER_CREDITO,
        MAX(FECHA) AS ULTIMO_CREDITO
    FROM vista_credito_resumen
    WHERE FECHA BETWEEN '$fecha_inicio' AND '$fecha_fin'
    GROUP BY CLIENTE_NOMBRE
    ORDER BY SALDO_PENDIENTE DESC";
    
    $result = $conn->query($sql);
    $clientes = [];
    while ($row = $result->fetch_assoc()) {
        $clientes[] = $row;
    }
    
    echo json_encode(["clientes" => $clientes]);
}

$conn->close();
?>