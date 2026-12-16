<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
ini_set('display_errors', 0);
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

try {
    require 'config.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['cambios']) || !is_array($input['cambios'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Formato inválido: se espera { cambios: [...] }']);
        exit;
    }

    $cambios = $input['cambios'];
    $resultados = [];
    $errores = [];
    $productosActualizados = [];

    // Iniciar transacción
    $conn->begin_transaction();

    try {
        foreach ($cambios as $idx => $cambio) {
            $tipo = $cambio['tipo'] ?? '';
            $timestamp = $cambio['timestamp'] ?? 0;

            switch ($tipo) {

                case 'crear':
                    $tempId = $cambio['temp_id'] ?? null;
                    $datos = $cambio['datos'] ?? [];

                    $nombre = $datos['nombre'] ?? '';
                    $precio1 = (float)($datos['precio1'] ?? 0);
                    $costo = (float)($datos['costo'] ?? 0);
                    $codbar = $datos['codbar'] ?? '';
                    $selecc = (int)($datos['selecc'] ?? 0);
                    $anotacion = $datos['anotacion'] ?? '';
                    $foto = $datos['foto'] ?? '';

                    if (empty($nombre)) {
                        $errores[] = ['idx' => $idx, 'error' => 'Nombre vacío'];
                        break;
                    }

                    $sql = "INSERT INTO producto (nombre, precio1, costo, codbar, selecc, anotacion, foto) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    if ($stmt === false) {
                        $errores[] = ['idx' => $idx, 'error' => 'Error prepare: ' . $conn->error];
                        break;
                    }
                    $stmt->bind_param('sdsisss', $nombre, $precio1, $costo, $codbar, $selecc, $anotacion, $foto);

                    if (!$stmt->execute()) {
                        $errores[] = ['idx' => $idx, 'error' => 'Error execute: ' . $stmt->error];
                        $stmt->close();
                        break;
                    }

                    $nuevoId = $stmt->insert_id;
                    $stmt->close();

                    $resultados[] = [
                        'idx' => $idx,
                        'tipo' => 'crear',
                        'temp_id' => $tempId,
                        'nuevo_id' => $nuevoId,
                        'status' => 'ok'
                    ];

                    $productosActualizados[] = $nuevoId;
                    break;

                case 'editar':
                    $id = (int)($cambio['id'] ?? 0);
                    $datos = $cambio['datos'] ?? [];

                    if ($id <= 0) {
                        $errores[] = ['idx' => $idx, 'error' => 'ID inválido'];
                        break;
                    }

                    // Verificar si el registro existe
                    $checkStmt = $conn->prepare("SELECT codigoprod FROM producto WHERE codigoprod = ?");
                    $checkStmt->bind_param('i', $id);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    $checkStmt->close();

                    if ($checkResult->num_rows === 0) {
                        $errores[] = ['idx' => $idx, 'error' => "Producto $id no existe"];
                        break;
                    }

                    $sets = [];
                    $params = [];
                    $types = '';
                    $camposPermitidos = ['nombre', 'precio1', 'costo', 'codbar', 'selecc', 'anotacion', 'foto'];
                    foreach ($camposPermitidos as $campo) {
                        if (array_key_exists($campo, $datos)) {
                            $val = $datos[$campo];
                            $sets[] = "$campo = ?";
                            $params[] = $val;
                            if (in_array($campo, ['nombre', 'codbar', 'anotacion', 'foto'])) {
                                $types .= 's';
                            } else {
                                $types .= 'd';
                            }
                        }
                    }

                    if (empty($sets)) {
                        $errores[] = ['idx' => $idx, 'error' => 'Sin cambios'];
                        break;
                    }

                    $params[] = $id;
                    $types .= 'i';
                    $sql = "UPDATE producto SET " . implode(', ', $sets) . " WHERE codigoprod = ?";
                    $stmt = $conn->prepare($sql);
                    if ($stmt === false) {
                        $errores[] = ['idx' => $idx, 'error' => 'Error prepare: ' . $conn->error];
                        break;
                    }
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $stmt->close();

                    $resultados[] = [
                        'idx' => $idx,
                        'tipo' => 'editar',
                        'id' => $id,
                        'status' => 'ok'
                    ];

                    $productosActualizados[] = $id;
                    break;

                case 'eliminar':
                    $id = (int)($cambio['id'] ?? 0);

                    if ($id <= 0) {
                        $errores[] = ['idx' => $idx, 'error' => 'ID inválido'];
                        break;
                    }

                    $stmt = $conn->prepare("DELETE FROM producto WHERE codigoprod = ?");
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();

                    $resultados[] = [
                        'idx' => $idx,
                        'tipo' => 'eliminar',
                        'id' => $id,
                        'status' => 'ok'
                    ];
                    break;

                case 'editar_celda':
                    $id = (int)($cambio['id'] ?? 0);
                    $columna = $cambio['columna'] ?? '';
                    $valor = $cambio['valor'] ?? '';

                    $camposValidos = ['nombre', 'precio1', 'costo', 'codbar', 'selecc', 'anotacion', 'foto'];
                    if (!in_array($columna, $camposValidos) || $id <= 0) {
                        $errores[] = ['idx' => $idx, 'error' => 'Campo o ID inválido'];
                        break;
                    }

                    if (in_array($columna, ['nombre', 'codbar', 'anotacion', 'foto'])) {
                        $types = 'si';
                    } elseif ($columna === 'selecc') {
                        $valor = (int)$valor;
                        $types = 'ii';
                    } else {
                        $valor = (float)$valor;
                        $types = 'di';
                    }

                    $sql = "UPDATE producto SET $columna = ? WHERE codigoprod = ?";
                    $stmt = $conn->prepare($sql);
                    if ($stmt === false) {
                        $errores[] = ['idx' => $idx, 'error' => 'Error prepare: ' . $conn->error];
                        break;
                    }
                    $stmt->bind_param($types, $valor, $id);
                    $stmt->execute();
                    $stmt->close();

                    $resultados[] = [
                        'idx' => $idx,
                        'tipo' => 'editar_celda',
                        'id' => $id,
                        'columna' => $columna,
                        'status' => 'ok'
                    ];

                    $productosActualizados[] = $id;
                    break;

                default:
                    $errores[] = ['idx' => $idx, 'error' => "Tipo desconocido: $tipo"];
            }
        }

        // Commit transacción
        $conn->commit();

    } catch (Throwable $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Error en transacción, se revirtieron todos los cambios',
            'detail' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Obtener productos actualizados para devolver al cliente
    $productosDevolver = [];
    if (!empty($productosActualizados)) {
        $ids = array_unique($productosActualizados);
        $idsStr = implode(',', $ids);
        $sqlProd = "SELECT codigoprod, nombre, precio1, costo, codbar, selecc, anotacion, foto,
                           NOM_XUNID, MARCA, TASAIVAVEN, TIPOMERCA, CODNUMERI
                    FROM producto WHERE codigoprod IN ($idsStr)";
        $resultProd = $conn->query($sqlProd);
        if ($resultProd) {
            while ($row = $resultProd->fetch_assoc()) {
                $productosDevolver[] = [
                    'codigoprod' => (int)$row['codigoprod'],
                    'nombre'     => $row['nombre'] ?? '',
                    'precio1'    => (float)($row['precio1'] ?? 0),
                    'costo'      => (float)($row['costo'] ?? 0),
                    'codbar'     => $row['codbar'] ?? '',
                    'selecc'     => (int)($row['selecc'] ?? 0),
                    'anotacion'  => $row['anotacion'] ?? '',
                    'foto'       => $row['foto'] ?? '',
                    'nom_xunid'  => $row['NOM_XUNID'] ?? '',
                    'marca'      => $row['MARCA'] ?? '',
                    'tasaivaven' => (float)($row['TASAIVAVEN'] ?? 0),
                    'tipomerca'  => $row['TIPOMERCA'] ?? '',
                    'codnumeri'  => (int)($row['CODNUMERI'] ?? 0),
                ];
            }
        }
    }

    $conn->close();

    echo json_encode([
        'status' => 'success',
        'procesados' => count($resultados),
        'errores' => $errores,
        'resultados' => $resultados,
        'productos_actualizados' => $productosDevolver
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Error interno en sync',
        'detail'  => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

restore_error_handler();
?>
