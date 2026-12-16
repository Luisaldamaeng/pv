<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$input_data = json_decode(file_get_contents('php://input'), true);
$accion = $_GET['accion'] ?? $_POST['accion'] ?? ($input_data['accion'] ?? '');

function validar_nombre_pin($nombre, $pin) {
    if (trim($nombre) === '') {
        return 'El nombre es obligatorio';
    }
    if (!preg_match('/^\d{4,6}$/', $pin)) {
        return 'El PIN debe tener entre 4 y 6 digitos';
    }
    return null;
}

switch ($accion) {

    // Listar cajeros (sin exponer PIN)
    case 'listar':
        $solo_activos = intval($_GET['solo_activos'] ?? 0);
        $sql = "SELECT c.id, c.nombre, c.activo, c.fecha_alta,
                    (SELECT COUNT(*) FROM cajas_aperturas a
                     WHERE a.id_cajero = c.id AND a.estado = 'ABIERTA') AS caja_abierta
                FROM cajeros c";
        if ($solo_activos === 1) {
            $sql .= " WHERE c.activo = 1";
        }
        $sql .= " ORDER BY c.nombre ASC";
        $result = $conn->query($sql);
        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Error al listar: ' . $conn->error]);
            break;
        }
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $row['id'] = intval($row['id']);
            $row['activo'] = intval($row['activo']);
            $row['caja_abierta'] = intval($row['caja_abierta']) > 0 ? 1 : 0;
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    // Crear cajero
    case 'crear':
        $nombre = trim($input_data['nombre'] ?? '');
        $pin = trim($input_data['pin'] ?? '');

        $error = validar_nombre_pin($nombre, $pin);
        if ($error) {
            echo json_encode(['success' => false, 'message' => $error]);
            break;
        }

        $pin_hash = password_hash($pin, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO cajeros (nombre, pin_hash, activo) VALUES (?, ?, 1)");
        $stmt->bind_param('ss', $nombre, $pin_hash);
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Cajero creado',
                'id' => $stmt->insert_id
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al crear: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    // Editar cajero (nombre y/o PIN)
    case 'editar':
        $id = intval($input_data['id'] ?? 0);
        $nombre = trim($input_data['nombre'] ?? '');
        $pin = trim($input_data['pin'] ?? '');

        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID invalido']);
            break;
        }

        if ($pin === '') {
            $error = validar_nombre_pin($nombre, '1234');
            if ($error) {
                echo json_encode(['success' => false, 'message' => $error]);
                break;
            }
            $stmt = $conn->prepare("UPDATE cajeros SET nombre = ? WHERE id = ?");
            $stmt->bind_param('si', $nombre, $id);
        } else {
            $error = validar_nombre_pin($nombre, $pin);
            if ($error) {
                echo json_encode(['success' => false, 'message' => $error]);
                break;
            }
            $pin_hash = password_hash($pin, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE cajeros SET nombre = ?, pin_hash = ? WHERE id = ?");
            $stmt->bind_param('ssi', $nombre, $pin_hash, $id);
        }

        $ok = $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $error = $stmt->error;
        $stmt->close();

        if (!$ok) {
            echo json_encode(['success' => false, 'message' => 'Error al editar: ' . $error]);
            break;
        }
        if ($afectadas === 0) {
            $chk = $conn->prepare("SELECT id FROM cajeros WHERE id = ?");
            $chk->bind_param('i', $id);
            $chk->execute();
            $existe = $chk->get_result()->num_rows > 0;
            $chk->close();
            if ($existe) {
                echo json_encode(['success' => true, 'message' => 'Sin cambios'], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['success' => false, 'message' => 'Cajero no encontrado']);
            }
            break;
        }
        echo json_encode(['success' => true, 'message' => 'Cajero actualizado'], JSON_UNESCAPED_UNICODE);
        break;

    // Baja logica / reactivacion
    case 'cambiar_estado':
        $id = intval($input_data['id'] ?? 0);
        $activo = intval($input_data['activo'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID invalido']);
            break;
        }

        $estado = ($activo === 1) ? 1 : 0;
        $stmt = $conn->prepare("UPDATE cajeros SET activo = ? WHERE id = ?");
        $stmt->bind_param('ii', $estado, $id);
        $ok = $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $error = $stmt->error;
        $stmt->close();

        if (!$ok) {
            echo json_encode(['success' => false, 'message' => 'Error al cambiar estado: ' . $error]);
            break;
        }
        if ($afectadas === 0) {
            $chk = $conn->prepare("SELECT id FROM cajeros WHERE id = ?");
            $chk->bind_param('i', $id);
            $chk->execute();
            $existe = $chk->get_result()->num_rows > 0;
            $chk->close();
            if ($existe) {
                echo json_encode(['success' => true, 'message' => 'Sin cambios'], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['success' => false, 'message' => 'Cajero no encontrado']);
            }
            break;
        }
        $mensaje = $estado === 1 ? 'Cajero reactivado' : 'Cajero dado de baja';
        echo json_encode(['success' => true, 'message' => $mensaje], JSON_UNESCAPED_UNICODE);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Accion no valida']);
        break;
}

$conn->close();
?>
