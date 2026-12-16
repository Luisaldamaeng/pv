<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$accion = $_GET['accion'] ?? 'por_cajero';
$fecha_desde = isset($_GET['fecha_desde']) && $_GET['fecha_desde'] !== '' ? $_GET['fecha_desde'] : date('Y-m-d');
$fecha_hasta = isset($_GET['fecha_hasta']) && $_GET['fecha_hasta'] !== '' ? $_GET['fecha_hasta'] : date('Y-m-d');
$orden = isset($_GET['orden']) && $_GET['orden'] === 'nombre' ? 'nombre' : 'total';

switch ($accion) {

    // Ventas por cajero en un rango de fechas (facturas sin cajero agrupadas en "Sin cajero")
    case 'por_cajero':
        $sql = "SELECT
                    h.CAJERO AS id_cajero,
                    COALESCE(c.nombre, 'Sin cajero') AS nombre,
                    COUNT(DISTINCT h.MOVIFACT) AS facturas,
                    COALESCE(SUM(h.TOTAL), 0) AS total,
                    COALESCE(SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) THEN h.TOTAL ELSE 0 END), 0) AS efectivo,
                    COALESCE(SUM(CASE WHEN EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) THEN h.TOTAL ELSE 0 END), 0) AS otros
                FROM head_fact h
                LEFT JOIN cajeros c ON c.id = h.CAJERO
                WHERE h.FECHA BETWEEN ? AND ?
                GROUP BY h.CAJERO, c.nombre";

        $orderSql = ($orden === 'nombre')
            ? "ORDER BY nombre ASC"
            : "ORDER BY total DESC, nombre ASC";

        $stmt = $conn->prepare("$sql $orderSql");
        $stmt->bind_param('ss', $fecha_desde, $fecha_hasta);
        $stmt->execute();
        $result = $stmt->get_result();

        $data = [];
        $totales = ['facturas' => 0, 'total' => 0, 'efectivo' => 0, 'otros' => 0];
        while ($row = $result->fetch_assoc()) {
            $fila = [
                'id_cajero' => $row['id_cajero'] !== null ? intval($row['id_cajero']) : null,
                'nombre' => $row['nombre'],
                'facturas' => intval($row['facturas']),
                'total' => intval(round(floatval($row['total']))),
                'efectivo' => intval(round(floatval($row['efectivo']))),
                'otros' => intval(round(floatval($row['otros'])))
            ];
            $totales['facturas'] += $fila['facturas'];
            $totales['total'] += $fila['total'];
            $totales['efectivo'] += $fila['efectivo'];
            $totales['otros'] += $fila['otros'];
            $data[] = $fila;
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'reporte' => 'por_cajero',
            'rango' => ['desde' => $fecha_desde, 'hasta' => $fecha_hasta],
            'orden' => $orden,
            'data' => $data,
            'totales' => $totales
        ], JSON_UNESCAPED_UNICODE);
        break;

    // Ventas y arqueo por turno (sesion de caja) en un rango de fechas
    case 'por_turno':
        $sql = "SELECT
                    a.id,
                    a.id_cajero,
                    COALESCE(c.nombre, 'Sin cajero') AS nombre,
                    a.fecha_apertura,
                    a.fecha_cierre,
                    a.estado,
                    a.fondo_inicial,
                    a.esperado_cierre,
                    a.contado_cierre,
                    a.diferencia,
                    COALESCE((SELECT SUM(h.TOTAL) FROM head_fact h WHERE h.IDTURNO = a.id), 0) AS ventas,
                    COALESCE((SELECT SUM(m.monto) FROM caja_movimientos m
                              WHERE m.id_apertura = a.id AND m.tipo = 'EGRESO'), 0) AS egresos
                FROM cajas_aperturas a
                LEFT JOIN cajeros c ON c.id = a.id_cajero
                WHERE DATE(a.fecha_apertura) BETWEEN ? AND ?
                ORDER BY a.fecha_apertura DESC, a.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $fecha_desde, $fecha_hasta);
        $stmt->execute();
        $result = $stmt->get_result();

        $data = [];
        while ($row = $result->fetch_assoc()) {
            $abierta = ($row['estado'] === 'ABIERTA');
            $data[] = [
                'id' => intval($row['id']),
                'id_cajero' => $row['id_cajero'] !== null ? intval($row['id_cajero']) : null,
                'nombre' => $row['nombre'],
                'fecha_apertura' => $row['fecha_apertura'],
                'fecha_cierre' => $row['fecha_cierre'],
                'estado' => $row['estado'],
                'fondo_inicial' => intval(round(floatval($row['fondo_inicial']))),
                'ventas' => intval(round(floatval($row['ventas']))),
                'egresos' => intval(round(floatval($row['egresos']))),
                'esperado_cierre' => $abierta ? null : intval(round(floatval($row['esperado_cierre']))),
                'contado_cierre' => $abierta ? null : intval(round(floatval($row['contado_cierre']))),
                'diferencia' => $abierta ? null : intval(round(floatval($row['diferencia'])))
            ];
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'reporte' => 'por_turno',
            'rango' => ['desde' => $fecha_desde, 'hasta' => $fecha_hasta],
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Accion no valida']);
        break;
}

$conn->close();
?>
