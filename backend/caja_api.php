<?php
require 'config.php';

session_start();

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$input_data = json_decode(file_get_contents('php://input'), true);
$accion = $_GET['accion'] ?? $_POST['accion'] ?? ($input_data['accion'] ?? '');

switch ($accion) {

    // Identificar cajero con PIN -> sesion PHP con cajero_id
    case 'identificar':
        $id_cajero = intval($input_data['id_cajero'] ?? 0);
        $pin = trim($input_data['pin'] ?? '');

        if ($id_cajero <= 0) {
            echo json_encode(['success' => false, 'message' => 'Cajero invalido']);
            break;
        }
        if ($pin === '') {
            echo json_encode(['success' => false, 'message' => 'Ingrese el PIN']);
            break;
        }

        $stmt = $conn->prepare("SELECT id, nombre, pin_hash, activo FROM cajeros WHERE id = ?");
        $stmt->bind_param('i', $id_cajero);
        $stmt->execute();
        $cajero = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$cajero) {
            echo json_encode(['success' => false, 'message' => 'Cajero no encontrado']);
            break;
        }
        if (intval($cajero['activo']) !== 1) {
            echo json_encode(['success' => false, 'message' => 'El cajero no esta activo']);
            break;
        }
        if (!password_verify($pin, $cajero['pin_hash'])) {
            echo json_encode(['success' => false, 'message' => 'PIN incorrecto']);
            break;
        }

        $_SESSION['cajero_id'] = intval($cajero['id']);
        $_SESSION['cajero_nombre'] = $cajero['nombre'];

        echo json_encode([
            'success' => true,
            'message' => 'Cajero identificado',
            'cajero' => ['id' => intval($cajero['id']), 'nombre' => $cajero['nombre']]
        ], JSON_UNESCAPED_UNICODE);
        break;

    // Abrir sesion de caja (turno)
    case 'abrir':
        $cajero_id = intval($_SESSION['cajero_id'] ?? 0);
        if ($cajero_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Debe identificarse con PIN para abrir caja']);
            break;
        }

        $fondo_raw = $input_data['fondo_inicial'] ?? null;
        if ($fondo_raw === null || $fondo_raw === '' || !is_numeric($fondo_raw) || floatval($fondo_raw) < 0) {
            echo json_encode(['success' => false, 'message' => 'Fondo inicial invalido: debe ser un numero mayor o igual a cero']);
            break;
        }
        $fondo = round(floatval($fondo_raw), 2);

        $conn->begin_transaction();
        try {
            $conn->query("SELECT GET_LOCK('caja_apertura', 5)");

            $stmt = $conn->prepare("SELECT id FROM cajas_aperturas WHERE id_cajero = ? AND estado = 'ABIERTA' LIMIT 1");
            $stmt->bind_param('i', $cajero_id);
            $stmt->execute();
            $yaAbierta = $stmt->get_result()->num_rows > 0;
            $stmt->close();
            if ($yaAbierta) {
                throw new Exception('Ese cajero ya tiene caja abierta');
            }

            $res = $conn->query("SELECT id FROM cajas_aperturas WHERE estado = 'ABIERTA' LIMIT 1");
            if ($res->num_rows > 0) {
                throw new Exception('Ya hay una sesion abierta en la caja');
            }

            $stmt = $conn->prepare("INSERT INTO cajas_aperturas (id_cajero, fondo_inicial, fecha_apertura, estado) VALUES (?, ?, NOW(), 'ABIERTA')");
            $stmt->bind_param('id', $cajero_id, $fondo);
            if (!$stmt->execute()) {
                throw new Exception('Error al abrir caja: ' . $stmt->error);
            }
            $nueva_apertura = $stmt->insert_id;
            $stmt->close();

            $conn->query("SELECT RELEASE_LOCK('caja_apertura')");
            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Caja abierta',
                'id_apertura' => $nueva_apertura,
                'fondo_inicial' => $fondo,
                'fecha_apertura' => date('Y-m-d H:i:s')
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            $conn->query("SELECT RELEASE_LOCK('caja_apertura')");
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    // Identificar automaticamente al cajero predeterminado (sin PIN) y responder el estado
    case 'predeterminado':
        $cajero_id_sesion = intval($_SESSION['cajero_id'] ?? 0);
        if ($cajero_id_sesion <= 0) {
            $nombreDefault = CAJERO_PREDETERMINADO;
            $stmt = $conn->prepare("SELECT id, nombre FROM cajeros WHERE LOWER(nombre) = LOWER(?) AND activo = 1 LIMIT 1");
            $stmt->bind_param('s', $nombreDefault);
            $stmt->execute();
            $cajeroDefault = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($cajeroDefault) {
                $_SESSION['cajero_id'] = intval($cajeroDefault['id']);
                $_SESSION['cajero_nombre'] = $cajeroDefault['nombre'];
            }
        }
        // Continua con la misma logica que estado

    // Consultar estado de la caja y de la sesion del cajero identificado
    case 'estado':
        $cajero_id = intval($_SESSION['cajero_id'] ?? 0);
        $cajero_nombre = $_SESSION['cajero_nombre'] ?? null;

        $sql = "SELECT a.id, a.id_cajero, c.nombre, a.fondo_inicial, a.fecha_apertura, a.estado
                FROM cajas_aperturas a
                JOIN cajeros c ON c.id = a.id_cajero
                WHERE a.estado = 'ABIERTA'
                LIMIT 1";
        $res = $conn->query($sql);
        $sesion = $res ? $res->fetch_assoc() : null;

        $ventasTurno = 0;
        $ventasEfectivo = 0;
        $facturasTurno = 0;

        if ($sesion) {
            $idSesion = intval($sesion['id']);
            $idCajeroSesion = intval($sesion['id_cajero']);

            // Ventas del cajero en su turno (sesion de caja)
            // Efectivo = factura sin fila en libreta (misma convencion que el arqueo)
            $stmtV = $conn->prepare("SELECT
                    COUNT(*) AS facturas,
                    COALESCE(SUM(h.TOTAL), 0) AS total,
                    COALESCE(SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT) THEN h.TOTAL ELSE 0 END), 0) AS efectivo
                FROM head_fact h
                WHERE h.IDTURNO = ? AND h.CAJERO = ?");
            $stmtV->bind_param('ii', $idSesion, $idCajeroSesion);
            $stmtV->execute();
            $ventasRow = $stmtV->get_result()->fetch_assoc();
            $stmtV->close();

            $facturasTurno = intval($ventasRow['facturas']);
            $ventasTurno = floatval($ventasRow['total']);
            $ventasEfectivo = floatval($ventasRow['efectivo']);

            $sesion = [
                'id' => $idSesion,
                'id_cajero' => $idCajeroSesion,
                'nombre' => $sesion['nombre'],
                'fondo_inicial' => floatval($sesion['fondo_inicial']),
                'fecha_apertura' => $sesion['fecha_apertura'],
                'estado' => $sesion['estado'],
                'ventas_turno' => $ventasTurno,
                'ventas_efectivo' => $ventasEfectivo,
                'facturas_turno' => $facturasTurno
            ];
        }

        echo json_encode([
            'success' => true,
            'cajero' => ($cajero_id > 0) ? ['id' => $cajero_id, 'nombre' => $cajero_nombre] : null,
            'sesion_abierta' => $sesion,
            'caja_abierta' => $sesion !== null,
            'es_mia' => ($sesion !== null && $cajero_id > 0 && $sesion['id_cajero'] === $cajero_id),
            'ventas_turno' => $ventasTurno,
            'ventas_efectivo' => $ventasEfectivo,
            'facturas_turno' => $facturasTurno
        ], JSON_UNESCAPED_UNICODE);
        break;

    // Cerrar sesion con arqueo (esperado vs contado)
    case 'cerrar':
        $cajero_id = intval($_SESSION['cajero_id'] ?? 0);
        if ($cajero_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Debe identificarse con PIN para cerrar caja']);
            break;
        }

        $contado_raw = $input_data['contado_cierre'] ?? null;
        if ($contado_raw === null || $contado_raw === '' || !is_numeric($contado_raw) || floatval($contado_raw) < 0) {
            echo json_encode(['success' => false, 'message' => 'Debe registrar el conteo del arqueo (contado mayor o igual a cero) para cerrar la caja']);
            break;
        }
        $contado = round(floatval($contado_raw), 2);

        $conn->begin_transaction();
        try {
            $conn->query("SELECT GET_LOCK('caja_cierre', 5)");

            $stmt = $conn->prepare("SELECT id, id_cajero, fondo_inicial FROM cajas_aperturas WHERE estado = 'ABIERTA' LIMIT 1");
            $stmt->execute();
            $sesion = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$sesion) {
                throw new Exception('No hay sesion abierta para cerrar');
            }
            if (intval($sesion['id_cajero']) !== $cajero_id) {
                throw new Exception('La sesion abierta pertenece a otro cajero');
            }
            $id_apertura = intval($sesion['id']);

            // esperado = fondo + ingresos manuales + ventas contado - egresos
            // (contado = factura sin fila en libreta, misma convencion que reporte_ventas.php)
            $sqlArqueo = "SELECT
                    a.fondo_inicial,
                    COALESCE((SELECT SUM(m.monto) FROM caja_movimientos m WHERE m.id_apertura = a.id AND m.tipo = 'INGRESO'), 0) AS ingresos,
                    COALESCE((SELECT SUM(m.monto) FROM caja_movimientos m WHERE m.id_apertura = a.id AND m.tipo = 'EGRESO'), 0) AS egresos,
                    COALESCE((SELECT SUM(h.TOTAL) FROM head_fact h
                              WHERE h.IDTURNO = a.id
                              AND NOT EXISTS (SELECT 1 FROM libreta l WHERE l.codigofact = h.MOVIFACT)), 0) AS ventas_contado
                FROM cajas_aperturas a
                WHERE a.id = $id_apertura";
            $resArqueo = $conn->query($sqlArqueo);
            $arqueo = $resArqueo->fetch_assoc();

            $fondo = floatval($arqueo['fondo_inicial']);
            $ingresos = floatval($arqueo['ingresos']);
            $egresos = floatval($arqueo['egresos']);
            $ventasContado = floatval($arqueo['ventas_contado']);

            $esperado = round($fondo + $ingresos + $ventasContado - $egresos, 2);
            $diferencia = round($contado - $esperado, 2);

            $stmt = $conn->prepare("UPDATE cajas_aperturas
                                    SET fecha_cierre = NOW(), estado = 'CERRADA',
                                        esperado_cierre = ?, contado_cierre = ?, diferencia = ?
                                    WHERE id = ? AND estado = 'ABIERTA'");
            $stmt->bind_param('dddi', $esperado, $contado, $diferencia, $id_apertura);
            if (!$stmt->execute()) {
                throw new Exception('Error al cerrar caja: ' . $stmt->error);
            }
            if ($stmt->affected_rows === 0) {
                throw new Exception('No se pudo cerrar la sesion');
            }
            $stmt->close();

            $conn->query("SELECT RELEASE_LOCK('caja_cierre')");
            $conn->commit();

            $estado_arqueo = ($diferencia == 0) ? 'cuadrado' : ($diferencia < 0 ? 'faltante' : 'sobrante');

            echo json_encode([
                'success' => true,
                'message' => 'Caja cerrada',
                'id_apertura' => $id_apertura,
                'fondo_inicial' => $fondo,
                'ingresos' => $ingresos,
                'ventas_contado' => $ventasContado,
                'egresos' => $egresos,
                'esperado_cierre' => $esperado,
                'contado_cierre' => $contado,
                'diferencia' => $diferencia,
                'estado_arqueo' => $estado_arqueo,
                'fecha_cierre' => date('Y-m-d H:i:s')
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            $conn->query("SELECT RELEASE_LOCK('caja_cierre')");
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    // Registrar movimiento de caja (INGRESO/EGRESO) en la sesion abierta
    case 'movimiento':
        $cajero_id = intval($_SESSION['cajero_id'] ?? 0);
        if ($cajero_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Debe identificarse con PIN para registrar movimientos']);
            break;
        }

        $tipo = strtoupper(trim($input_data['tipo'] ?? ''));
        $monto_raw = $input_data['monto'] ?? null;
        $concepto = trim($input_data['concepto'] ?? '');

        if ($tipo !== 'INGRESO' && $tipo !== 'EGRESO') {
            echo json_encode(['success' => false, 'message' => 'Tipo de movimiento invalido: debe ser INGRESO o EGRESO']);
            break;
        }
        if ($monto_raw === null || $monto_raw === '' || !is_numeric($monto_raw) || floatval($monto_raw) <= 0) {
            echo json_encode(['success' => false, 'message' => 'El monto debe ser un numero mayor a cero']);
            break;
        }
        if ($concepto === '') {
            echo json_encode(['success' => false, 'message' => 'El concepto es obligatorio']);
            break;
        }
        $monto = round(floatval($monto_raw), 2);

        $stmt = $conn->prepare("SELECT id FROM cajas_aperturas WHERE id_cajero = ? AND estado = 'ABIERTA' LIMIT 1");
        $stmt->bind_param('i', $cajero_id);
        $stmt->execute();
        $sesion = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$sesion) {
            $resOtra = $conn->query("SELECT id FROM cajas_aperturas WHERE estado = 'ABIERTA' LIMIT 1");
            if ($resOtra->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'La sesion abierta pertenece a otro cajero']);
            } else {
                echo json_encode(['success' => false, 'message' => 'No hay sesion abierta: la sesion esta cerrada, abra caja para registrar movimientos']);
            }
            break;
        }
        $id_apertura = intval($sesion['id']);

        $stmt = $conn->prepare("INSERT INTO caja_movimientos (id_apertura, tipo, monto, concepto, fecha) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param('isds', $id_apertura, $tipo, $monto, $concepto);
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Movimiento registrado',
                'id' => $stmt->insert_id,
                'id_apertura' => $id_apertura,
                'tipo' => $tipo,
                'monto' => $monto,
                'concepto' => $concepto
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al registrar movimiento: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    // Historial de movimientos del turno (sesion)
    case 'movimientos':
        $cajero_id = intval($_SESSION['cajero_id'] ?? 0);
        if ($cajero_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Debe identificarse con PIN para ver los movimientos']);
            break;
        }

        $id_apertura_param = intval($input_data['id_apertura'] ?? ($_GET['id_apertura'] ?? 0));

        if ($id_apertura_param > 0) {
            $stmt = $conn->prepare("SELECT id FROM cajas_aperturas WHERE id = ? AND id_cajero = ?");
            $stmt->bind_param('ii', $id_apertura_param, $cajero_id);
            $stmt->execute();
            $valida = $stmt->get_result()->num_rows > 0;
            $stmt->close();
            if (!$valida) {
                echo json_encode(['success' => false, 'message' => 'Turno no encontrado para este cajero']);
                break;
            }
            $id_apertura = $id_apertura_param;
        } else {
            $stmt = $conn->prepare("SELECT id FROM cajas_aperturas WHERE id_cajero = ? AND estado = 'ABIERTA' LIMIT 1");
            $stmt->bind_param('i', $cajero_id);
            $stmt->execute();
            $sesion = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $id_apertura = $sesion ? intval($sesion['id']) : 0;
        }

        if ($id_apertura === 0) {
            echo json_encode([
                'success' => true,
                'id_apertura' => null,
                'data' => [],
                'total_ingresos' => 0,
                'total_egresos' => 0
            ], JSON_UNESCAPED_UNICODE);
            break;
        }

        $stmt = $conn->prepare("SELECT id, tipo, monto, concepto, fecha
                                FROM caja_movimientos
                                WHERE id_apertura = ?
                                ORDER BY fecha ASC, id ASC");
        $stmt->bind_param('i', $id_apertura);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        $totalIngresos = 0;
        $totalEgresos = 0;
        while ($row = $result->fetch_assoc()) {
            $monto = floatval($row['monto']);
            if ($row['tipo'] === 'INGRESO') {
                $totalIngresos += $monto;
            } else {
                $totalEgresos += $monto;
            }
            $data[] = [
                'id' => intval($row['id']),
                'tipo' => $row['tipo'],
                'monto' => $monto,
                'concepto' => $row['concepto'],
                'fecha' => $row['fecha']
            ];
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'id_apertura' => $id_apertura,
            'data' => $data,
            'total_ingresos' => round($totalIngresos, 2),
            'total_egresos' => round($totalEgresos, 2)
        ], JSON_UNESCAPED_UNICODE);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Accion no valida']);
        break;
}

$conn->close();
?>
