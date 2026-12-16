<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

switch ($accion) {
    case 'listar':
        $sql = "SELECT codigo, cod_t_doc, descrip, serie, numeracio, nrotimbrad, nrodesde, nrohasta, validohast, tax, predeter
                FROM tipo_doc ORDER BY predeter DESC, codigo ASC";
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    case 'obtener':
        $codigo = intval($_GET['codigo'] ?? 0);
        $sql = "SELECT * FROM tipo_doc WHERE codigo = $codigo";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            echo json_encode(['success' => true, 'data' => $result->fetch_assoc()], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => false, 'message' => 'Tipo de documento no encontrado']);
        }
        break;

    case 'crear':
        $input = json_decode(file_get_contents('php://input'), true);
        $sql = "INSERT INTO tipo_doc (cod_t_doc, descrip, serie, numeracio, nrotimbrad, nrodesde, nrohasta, validohast, tax, predeter)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssissssii',
            $input['cod_t_doc'], $input['descrip'], $input['serie'], $input['numeracio'],
            $input['nrotimbrad'], $input['nrodesde'], $input['nrohasta'], $input['validohast'],
            $input['tax'], $input['predeter']
        );
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'codigo' => $stmt->insert_id, 'message' => 'Tipo de documento creado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al crear: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'actualizar':
        $input = json_decode(file_get_contents('php://input'), true);
        $codigo = intval($input['codigo'] ?? 0);
        $sql = "UPDATE tipo_doc SET cod_t_doc=?, descrip=?, serie=?, numeracio=?, nrotimbrad=?, nrodesde=?, nrohasta=?, validohast=?, tax=?, predeter=?
                WHERE codigo=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssissssiii',
            $input['cod_t_doc'], $input['descrip'], $input['serie'], $input['numeracio'],
            $input['nrotimbrad'], $input['nrodesde'], $input['nrohasta'], $input['validohast'],
            $input['tax'], $input['predeter'], $codigo
        );
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Tipo de documento actualizado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'eliminar':
        $input = json_decode(file_get_contents('php://input'), true);
        $codigo = intval($input['codigo'] ?? 0);

        // Verificar referencias en head_fact
        $sqlCheck = "SELECT COUNT(*) as total FROM head_fact WHERE TIPO = $codigo";
        $resultCheck = $conn->query($sqlCheck);
        $rowCheck = $resultCheck->fetch_assoc();

        if ($rowCheck['total'] > 0) {
            echo json_encode(['success' => false, 'message' => 'No se puede eliminar: existen facturas con este tipo de documento']);
            break;
        }

        $sql = "DELETE FROM tipo_doc WHERE codigo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $codigo);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Tipo de documento eliminado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'predeterminar':
        $input = json_decode(file_get_contents('php://input'), true);
        $codigo = intval($input['codigo'] ?? 0);

        // Primero desmarcar todos
        $conn->query("UPDATE tipo_doc SET predeter = 0");

        // Luego marcar el seleccionado
        $sql = "UPDATE tipo_doc SET predeter = 1 WHERE codigo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $codigo);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Predeterminado actualizado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Accion no valida']);
        break;
}

$conn->close();
?>
