<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$input_data = json_decode(file_get_contents('php://input'), true);
$accion = $_GET['accion'] ?? $_POST['accion'] ?? ($input_data['accion'] ?? '');

switch ($accion) {

    // Listar clientes con deuda
    case 'listar_clientes':
        $sql = "SELECT 
                    l.cliecodignom as codigo,
                    l.cliente,
                    COUNT(DISTINCT CASE WHEN l.entrada > 0 THEN l.codigofact END) as facturas,
                    SUM(CASE WHEN l.entrada > 0 THEN l.entrada ELSE 0 END) as total_deuda,
                    SUM(CASE WHEN l.entrada > 0 THEN l.salida ELSE 0 END) as total_pagado,
                    SUM(CASE WHEN l.entrada > 0 THEN (l.entrada - l.salida) ELSE 0 END) as saldo_pendiente
                FROM libreta l
                WHERE l.codigofact IS NOT NULL
                GROUP BY l.cliecodignom, l.cliente
                HAVING saldo_pendiente > 0
                ORDER BY l.cliente ASC";
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $row['total_deuda'] = intval($row['total_deuda']);
            $row['total_pagado'] = intval($row['total_pagado']);
            $row['saldo_pendiente'] = intval($row['saldo_pendiente']);
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    // Detalle de facturas por cliente
    case 'detalle_cliente':
        $cliente_codigo = intval($_GET['cliecodignom'] ?? 0);
        $sql = "SELECT 
                    l.id,
                    l.cliente,
                    l.codigofact as movifact,
                    l.tipo_doc,
                    l.fecha_carga,
                    l.concepto,
                    l.cantidad,
                    l.precio,
                    l.entrada,
                    l.salida,
                    (l.entrada - l.salida) as saldo,
                    l.estado,
                    l.fecha_pago,
                    l.metodo_pago,
                    l.referencia
                FROM libreta l
                WHERE l.cliecodignom = $cliente_codigo 
                AND l.codigofact IS NOT NULL
                ORDER BY l.fecha_carga ASC, l.id ASC";
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $row['entrada'] = intval($row['entrada']);
            $row['salida'] = intval($row['salida']);
            $row['saldo'] = intval($row['saldo']);
            $data[] = $row;
        }

        // Resumen del cliente
        $sqlRes = "SELECT 
                        SUM(entrada) as total_deuda,
                        SUM(salida) as total_pagado
                    FROM libreta 
                    WHERE cliecodignom = $cliente_codigo 
                    AND codigofact IS NOT NULL AND entrada > 0";
        $res = $conn->query($sqlRes);
        $resumen = $res->fetch_assoc();
        
        echo json_encode([
            'success' => true, 
            'data' => $data,
            'resumen' => [
                'total_deuda' => intval($resumen['total_deuda']),
                'total_pagado' => intval($resumen['total_pagado']),
                'saldo_pendiente' => intval($resumen['total_deuda'] - $resumen['total_pagado'])
            ]
        ], JSON_UNESCAPED_UNICODE);
        break;

    // Registrar pago
    case 'registrar_pago':
        $input = json_decode(file_get_contents('php://input'), true);
        $libreta_id = intval($input['libreta_id'] ?? 0);
        $movifact = intval($input['movifact'] ?? 0);
        $monto = intval($input['monto'] ?? 0);
        $metodo = $conn->real_escape_string($input['metodo'] ?? 'efectivo');
        $referencia = $conn->real_escape_string($input['referencia'] ?? '');

        if ($libreta_id <= 0 || $monto <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos invalidos']);
            break;
        }

        // Obtener saldo actual (siempre calcular como entrada - salida)
        $sqlSaldo = "SELECT entrada, salida, cliente, cliecodignom FROM libreta WHERE id = $libreta_id";
        $resSaldo = $conn->query($sqlSaldo);
        if ($resSaldo->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
            break;
        }
        $row = $resSaldo->fetch_assoc();
        $entrada = intval($row['entrada']);
        $salida = intval($row['salida']);
        $saldo_actual = $entrada - $salida;
        $cliente_nombre = $conn->real_escape_string($row['cliente']);
        $cliente_codigo = intval($row['cliecodignom']);
        
        if ($monto > $saldo_actual) {
            echo json_encode(['success' => false, 'message' => 'El monto excede el saldo pendiente']);
            break;
        }

        // Obtener siguiente número de recibo
        $sqlRecibo = "SELECT MAX(cast(codigofact as unsigned)) as max_recibo FROM libreta WHERE codigofact IS NOT NULL";
        $resRecibo = $conn->query($sqlRecibo);
        $rowRecibo = $resRecibo->fetch_assoc();
        $siguiente_recibo = intval($rowRecibo['max_recibo']) + 1;

        $nueva_salida_pago = $salida + $monto;
        $nuevo_saldo_pago = $entrada - $nueva_salida_pago;

        if ($nuevo_saldo_pago <= 0) {
            $nuevo_estado_pago = 'pagado';
        } elseif ($nueva_salida_pago > 0) {
            $nuevo_estado_pago = 'parcial';
        } else {
            $nuevo_estado_pago = 'pendiente';
        }

        // Actualizar libreta original
        $sql = "UPDATE libreta SET 
                    salida = $nueva_salida_pago,
                    saldo = $nuevo_saldo_pago,
                    estado = '$nuevo_estado_pago',
                    fecha_pago = CURDATE(),
                    metodo_pago = '$metodo',
                    referencia = '$referencia'
                WHERE id = $libreta_id";

        if ($conn->query($sql)) {
            // Registrar en tabla de pagos
            $sqlPago = "INSERT INTO libreta_pagos (libreta_id, movifact, monto, metodo, referencia) 
                        VALUES ($libreta_id, $movifact, $monto, '$metodo', '$referencia')";
            $conn->query($sqlPago);

            // Insertar línea de pago en libreta (para mostrar en planilla)
            $concepto_pago = "PAGO " . strtoupper($metodo);
            $sqlLineaPago = "INSERT INTO libreta (cliecodignom, cliente, codprod, cantidad, concepto, precio, entrada, salida, saldo, codigofact, fecha_carga, fecha_pago, metodo_pago, referencia, estado)
                            VALUES ($cliente_codigo, '$cliente_nombre', '', 0, '$concepto_pago', 0, 0, $monto, 0, $siguiente_recibo, CURDATE(), CURDATE(), '$metodo', '$referencia', 'pagado')";
            if (!$conn->query($sqlLineaPago)) {
                echo json_encode(['success' => false, 'message' => 'Error linea pago: ' . $conn->error . ' | SQL: ' . $sqlLineaPago]);
                break;
            }

            // Guardar recibo en tabla de recibos
            $cancelaciones_recibo = json_encode([['factura' => $movifact, 'monto_aplicado' => $monto]], JSON_UNESCAPED_UNICODE);
            $sqlRecibo = "INSERT INTO libreta_recibos (num_recibo, cliecodignom, cliente, monto_total, metodo, referencia, fecha, cancelaciones)
                          VALUES ($siguiente_recibo, $cliente_codigo, '$cliente_nombre', $monto, '$metodo', '$referencia', CURDATE(), '$cancelaciones_recibo')";
            $conn->query($sqlRecibo);

            // Obtener nuevo saldo
            $sqlNuevo = "SELECT saldo FROM libreta WHERE id = $libreta_id";
            $resNuevo = $conn->query($sqlNuevo);
            $nuevoSaldo = intval($resNuevo->fetch_assoc()['saldo']);

            echo json_encode([
                'success' => true, 
                'message' => 'Pago registrado',
                'nuevo_saldo' => $nuevoSaldo,
                'num_recibo' => $siguiente_recibo,
                'cliente' => $cliente_nombre,
                'fecha' => date('d/m/Y'),
                'monto' => $monto,
                'metodo' => $metodo
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        }
        break;

    // Pagar factura completa
    case 'pagar_factura':
        $input = json_decode(file_get_contents('php://input'), true);
        $movifact = intval($input['movifact'] ?? 0);
        $monto = intval($input['monto'] ?? 0);
        $metodo = $conn->real_escape_string($input['metodo'] ?? 'efectivo');
        $referencia = $conn->real_escape_string($input['referencia'] ?? '');

        if ($movifact <= 0 || $monto <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos invalidos']);
            break;
        }

        // Obtener registros de la factura
        $sqlRegistros = "SELECT id, entrada, salida FROM libreta WHERE codigofact = $movifact AND entrada > 0";
        $result = $conn->query($sqlRegistros);
        $registros = [];
        while ($row = $result->fetch_assoc()) {
            $registros[] = $row;
        }

        if (empty($registros)) {
            echo json_encode(['success' => false, 'message' => 'Factura no encontrada']);
            break;
        }

        $monto_restante = $monto;
        $pagos_realizados = 0;

        foreach ($registros as $reg) {
            if ($monto_restante <= 0) break;
            
            $saldo_reg = intval($reg['entrada']) - intval($reg['salida']);
            if ($saldo_reg <= 0) continue;

            $pago = min($monto_restante, $saldo_reg);
            $id = intval($reg['id']);
            $nueva_salida_reg = intval($reg['salida']) + $pago;
            $nuevo_saldo_reg = intval($reg['entrada']) - $nueva_salida_reg;

            if ($nuevo_saldo_reg <= 0) {
                $nuevo_estado_reg = 'pagado';
            } elseif ($nueva_salida_reg > 0) {
                $nuevo_estado_reg = 'parcial';
            } else {
                $nuevo_estado_reg = 'pendiente';
            }

            $sql = "UPDATE libreta SET 
                        salida = $nueva_salida_reg,
                        saldo = $nuevo_saldo_reg,
                        estado = '$nuevo_estado_reg',
                        fecha_pago = CURDATE(),
                        metodo_pago = '$metodo',
                        referencia = '$referencia'
                    WHERE id = $id";
            if (!$conn->query($sql)) {
                echo json_encode(['success' => false, 'message' => 'Error al actualizar factura ID ' . $id . ': ' . $conn->error]);
                break;
            }

            // Registrar en tabla de pagos
            $sqlPago = "INSERT INTO libreta_pagos (libreta_id, movifact, monto, metodo, referencia) 
                        VALUES ($id, $movifact, $pago, '$metodo', '$referencia')";
            $conn->query($sqlPago);

            $monto_restante -= $pago;
            $pagos_realizados++;
        }

        echo json_encode([
            'success' => true, 
            'message' => "Pago registrado en $pagos_realizados registros",
            'monto_aplicado' => $monto - $monto_restante
        ]);
        break;

    // Resumen dashboard
    case 'resumen':
        // Total deudas pendientes
        $sqlDeudas = "SELECT 
                        COUNT(DISTINCT CASE WHEN (entrada - salida) > 0 THEN cliecodignom END) as clientes_deudores,
                        SUM(entrada) as total_deuda,
                        SUM(salida) as total_pagado
                      FROM libreta 
                      WHERE codigofact IS NOT NULL AND entrada > 0";
        $resDeudas = $conn->query($sqlDeudas);
        $deudas = $resDeudas->fetch_assoc();

        // Pagos hoy
        $sqlHoy = "SELECT COUNT(*) as pagos_hoy, SUM(monto) as monto_hoy
                   FROM libreta_pagos 
                   WHERE DATE(fecha) = CURDATE()";
        $resHoy = $conn->query($sqlHoy);
        $hoy = $resHoy->fetch_assoc();

        echo json_encode([
            'success' => true,
            'clientes_deudores' => intval($deudas['clientes_deudores']),
            'total_deuda' => intval($deudas['total_deuda']),
            'total_pagado' => intval($deudas['total_pagado']),
            'saldo_pendiente' => intval($deudas['total_deuda'] - $deudas['total_pagado']),
            'pagos_hoy' => intval($hoy['pagos_hoy']),
            'monto_hoy' => intval($hoy['monto_hoy'] ?? 0)
        ], JSON_UNESCAPED_UNICODE);
        break;

    // Registrar pago general (FIFO - cancela facturas mas antiguas)
    case 'registrar_pago_general':
        $input = json_decode(file_get_contents('php://input'), true);
        $cliente_codigo = intval($input['cliecodignom'] ?? 0);
        $monto = intval($input['monto'] ?? 0);
        $metodo = $conn->real_escape_string($input['metodo'] ?? 'efectivo');
        $referencia = $conn->real_escape_string($input['referencia'] ?? '');

        if ($cliente_codigo <= 0 || $monto <= 0) {
            echo json_encode(['success' => false, 'message' => 'Datos invalidos']);
            break;
        }

        // Obtener nombre del cliente
        $sqlCliente = "SELECT cliente FROM libreta WHERE cliecodignom = $cliente_codigo LIMIT 1";
        $resCliente = $conn->query($sqlCliente);
        if ($resCliente->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
            break;
        }
        $cliente_nombre = $conn->real_escape_string($resCliente->fetch_assoc()['cliente']);

        // Obtener facturas pendientes ordenadas por fecha ASC (mas antiguas primero)
        $sqlFacturas = "SELECT id, codigofact, entrada, salida
                        FROM libreta 
                        WHERE cliecodignom = $cliente_codigo 
                        AND entrada > 0 
                        AND (entrada - salida) > 0
                        AND codigofact IS NOT NULL
                        ORDER BY fecha_carga ASC, id ASC";
        $result = $conn->query($sqlFacturas);
        $facturas = [];
        while ($row = $result->fetch_assoc()) {
            $facturas[] = $row;
        }

        if (empty($facturas)) {
            echo json_encode(['success' => false, 'message' => 'No hay facturas pendientes para este cliente']);
            break;
        }

        // Obtener siguiente numero de recibo (tipo_doc)
        $sqlTipoDoc = "SELECT MAX(CAST(tipo_doc AS UNSIGNED)) as max_tipo FROM libreta WHERE tipo_doc IS NOT NULL AND tipo_doc != ''";
        $resTipoDoc = $conn->query($sqlTipoDoc);
        $rowTipoDoc = $resTipoDoc->fetch_assoc();
        $siguiente_tipo_doc = intval($rowTipoDoc['max_tipo']) + 1;

        // Distribuir monto FIFO (facturas mas antiguas primero)
        $monto_restante = $monto;
        $cancelaciones = [];
        $total_aplicado = 0;

        foreach ($facturas as $factura) {
            if ($monto_restante <= 0) break;

            $saldo_factura = intval($factura['entrada']) - intval($factura['salida']);
            if ($saldo_factura <= 0) continue;

            $pago = min($monto_restante, $saldo_factura);
            $id = intval($factura['id']);
            $nueva_salida = intval($factura['salida']) + $pago;
            $nuevo_saldo = intval($factura['entrada']) - $nueva_salida;

            if ($nuevo_saldo <= 0) {
                $nuevo_estado = 'pagado';
            } elseif ($nueva_salida > 0) {
                $nuevo_estado = 'parcial';
            } else {
                $nuevo_estado = 'pendiente';
            }

            // Actualizar factura
            $sqlUpdate = "UPDATE libreta SET 
                            salida = $nueva_salida,
                            saldo = $nuevo_saldo,
                            estado = '$nuevo_estado',
                            fecha_pago = CURDATE(),
                            metodo_pago = '$metodo',
                            referencia = '$referencia'
                          WHERE id = $id";
            if (!$conn->query($sqlUpdate)) {
                echo json_encode(['success' => false, 'message' => 'Error al actualizar factura ID ' . $id . ': ' . $conn->error . ' | SQL: ' . $sqlUpdate]);
                break;
            }

            // Registrar en tabla de pagos
            $sqlPago = "INSERT INTO libreta_pagos (libreta_id, movifact, monto, metodo, referencia) 
                        VALUES ($id, " . intval($factura['codigofact']) . ", $pago, '$metodo', '$referencia')";
            if (!$conn->query($sqlPago)) {
                echo json_encode(['success' => false, 'message' => 'Error al registrar pago para factura ID ' . $id . ': ' . $conn->error]);
                break;
            }

            $cancelaciones[] = [
                'factura' => intval($factura['codigofact']),
                'monto_aplicado' => $pago,
                'saldo_anterior' => $saldo_factura,
                'saldo_nuevo' => $nuevo_saldo,
                'estado' => $nuevo_saldo <= 0 ? 'pagado' : 'parcial'
            ];

            $monto_restante -= $pago;
            $total_aplicado += $pago;
        }

        // Insertar linea de pago en libreta (recibo con tipo_doc separado)
        $concepto_pago = "pago su cuenta";
        $sqlLineaPago = "INSERT INTO libreta (cliecodignom, cliente, codprod, cantidad, concepto, precio, entrada, salida, saldo, codigofact, tipo_doc, fecha_carga, fecha_pago, metodo_pago, referencia, estado)
                        VALUES ($cliente_codigo, '$cliente_nombre', '', 0, '$concepto_pago', 0, 0, $monto, 0, $siguiente_tipo_doc, $siguiente_tipo_doc, CURDATE(), CURDATE(), '$metodo', '$referencia', 'pagado')";
        
        if (!$conn->query($sqlLineaPago)) {
            echo json_encode(['success' => false, 'message' => 'Error al crear recibo: ' . $conn->error]);
            break;
        }

        // Guardar recibo en tabla de recibos
        $cancelaciones_json = json_encode($cancelaciones, JSON_UNESCAPED_UNICODE);
        $sqlRecibo = "INSERT INTO libreta_recibos (num_recibo, cliecodignom, cliente, monto_total, metodo, referencia, fecha, cancelaciones)
                      VALUES ($siguiente_tipo_doc, $cliente_codigo, '$cliente_nombre', $monto, '$metodo', '$referencia', CURDATE(), '$cancelaciones_json')";
        $conn->query($sqlRecibo);

        // Obtener saldo total del cliente
        $sqlSaldoTotal = "SELECT SUM(entrada) as total_entrada, SUM(salida) as total_salida
                          FROM libreta 
                          WHERE cliecodignom = $cliente_codigo AND codigofact IS NOT NULL";
        $resSaldoTotal = $conn->query($sqlSaldoTotal);
        $saldoTotal = $resSaldoTotal->fetch_assoc();
        $saldo_pendiente = intval($saldoTotal['total_entrada']) - intval($saldoTotal['total_salida']);

        echo json_encode([
            'success' => true,
            'message' => 'Pago registrado exitosamente',
            'recibo_id' => $siguiente_tipo_doc,
            'cliente' => $cliente_nombre,
            'fecha' => date('d/m/Y'),
            'monto_total' => $monto,
            'monto_aplicado' => $total_aplicado,
            'monto_sobrante' => $monto_restante,
            'metodo' => $metodo,
            'referencia' => $referencia,
            'cancelaciones' => $cancelaciones,
            'saldo_pendiente' => $saldo_pendiente
        ], JSON_UNESCAPED_UNICODE);
        break;

    // Historial de pagos
    case 'historial_pagos':
        $fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
        $fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
        
        $sql = "SELECT 
                    p.fecha,
                    p.monto,
                    p.metodo,
                    p.referencia,
                    l.cliente,
                    l.codigofact as movifact
                FROM libreta_pagos p
                JOIN libreta l ON p.libreta_id = l.id
                WHERE DATE(p.fecha) BETWEEN '$fecha_inicio' AND '$fecha_fin'
                ORDER BY p.fecha DESC";
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $row['monto'] = intval($row['monto']);
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    // Listar recibos de pago
    case 'listar_recibos':
        $fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
        $fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
        $cliente_filtro = intval($_GET['cliecodignom'] ?? 0);

        $sql = "SELECT id, num_recibo, cliecodignom, cliente, monto_total, metodo, referencia, fecha, fecha_creacion, cancelaciones
                FROM libreta_recibos
                WHERE fecha BETWEEN '$fecha_inicio' AND '$fecha_fin'";
        if ($cliente_filtro > 0) {
            $sql .= " AND cliecodignom = $cliente_filtro";
        }
        $sql .= " ORDER BY fecha_creacion DESC, num_recibo DESC";
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $row['id'] = intval($row['id']);
            $row['num_recibo'] = intval($row['num_recibo']);
            $row['cliecodignom'] = intval($row['cliecodignom']);
            $row['monto_total'] = intval($row['monto_total']);
            $row['cancelaciones'] = json_decode($row['cancelaciones'] ?? '[]', true);
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    // Obtener un recibo por ID
    case 'obtener_recibo':
        $recibo_id = intval($_GET['id'] ?? 0);
        if ($recibo_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID invalido']);
            break;
        }
        $sql = "SELECT id, num_recibo, cliecodignom, cliente, monto_total, metodo, referencia, fecha, fecha_creacion, cancelaciones
                FROM libreta_recibos WHERE id = $recibo_id";
        $result = $conn->query($sql);
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Recibo no encontrado']);
            break;
        }
        $row = $result->fetch_assoc();
        $row['id'] = intval($row['id']);
        $row['num_recibo'] = intval($row['num_recibo']);
        $row['cliecodignom'] = intval($row['cliecodignom']);
        $row['monto_total'] = intval($row['monto_total']);
        $row['cancelaciones'] = json_decode($row['cancelaciones'] ?? '[]', true);
        echo json_encode(['success' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Accion no valida']);
        break;
}

$conn->close();
?>
