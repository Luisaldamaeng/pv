<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

switch ($accion) {
    case 'listar':
        $sql = "SELECT codigo, NOMBRE, APELLIDO, NOM_EMPRE, DIRECCION, TELEFONO, CEDULA, RUC, CREDITO, SALDO, DIAS, ACTIVO, PREDETER
                FROM clientes ORDER BY codigo ASC";
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    case 'buscar':
        $q = trim($_GET['q'] ?? '');
        $param = "%" . mb_strtolower($q, 'UTF-8') . "%";
        $sql = "SELECT codigo, NOMBRE, APELLIDO, NOM_EMPRE, DIRECCION, TELEFONO, CEDULA, RUC, CREDITO, SALDO, DIAS, ACTIVO, PREDETER
                FROM clientes
                WHERE LOWER(NOMBRE) LIKE ? OR LOWER(APELLIDO) LIKE ? OR LOWER(NOM_EMPRE) LIKE ? OR LOWER(CEDULA) LIKE ? OR TELEFONO LIKE ? OR RUC LIKE ?
                ORDER BY NOMBRE ASC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssssss', $param, $param, $param, $param, $param, $param);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    case 'obtener':
        $codigo = intval($_GET['codigo'] ?? 0);
        $sql = "SELECT * FROM clientes WHERE codigo = $codigo";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            echo json_encode(['success' => true, 'data' => $result->fetch_assoc()], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
        }
        break;

    case 'crear':
        $input = json_decode(file_get_contents('php://input'), true);
        $sql = "INSERT INTO clientes (NOMBRE, APELLIDO, NOM_EMPRE, DIRECCION, TELEFONO, CEDULA, RUC, CREDITO, SALDO, DIAS, ACTIVO)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssssssddii',
            $input['NOMBRE'], $input['APELLIDO'], $input['NOM_EMPRE'], $input['DIRECCION'],
            $input['TELEFONO'], $input['CEDULA'], $input['RUC'],
            $input['CREDITO'], $input['SALDO'], $input['DIAS'], $input['ACTIVO']
        );
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'codigo' => $stmt->insert_id, 'message' => 'Cliente creado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al crear: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'actualizar':
        $input = json_decode(file_get_contents('php://input'), true);
        $codigo = intval($input['codigo'] ?? 0);
        $sql = "UPDATE clientes SET NOMBRE=?, APELLIDO=?, NOM_EMPRE=?, DIRECCION=?, TELEFONO=?, CEDULA=?, RUC=?, CREDITO=?, SALDO=?, DIAS=?, ACTIVO=?, PREDETER=?
                WHERE codigo=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssssssddiiii',
            $input['NOMBRE'], $input['APELLIDO'], $input['NOM_EMPRE'], $input['DIRECCION'],
            $input['TELEFONO'], $input['CEDULA'], $input['RUC'],
            $input['CREDITO'], $input['SALDO'], $input['DIAS'], $input['ACTIVO'], $input['PREDETER'], $codigo
        );
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Cliente actualizado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'eliminar':
        $input = json_decode(file_get_contents('php://input'), true);
        $codigo = intval($input['codigo'] ?? 0);

        $referencias = [];
        $checks = [
            ['head_fact', 'CLIENTE'],
            ['libreta', 'cliente'],
            ['detalle', 'cod_cli']
        ];

        foreach ($checks as $check) {
            $tabla = $check[0];
            $campo = $check[1];
            $rs = $conn->query("SELECT COUNT(*) AS total FROM $tabla WHERE $campo = $codigo");
            $row = $rs->fetch_assoc();
            if ($row['total'] > 0) {
                $referencias[] = $tabla;
            }
        }

        if (!empty($referencias)) {
            echo json_encode([
                'success' => false,
                'message' => 'No se puede eliminar: el cliente tiene registros en ' . implode(', ', $referencias)
            ]);
            break;
        }

        $stmt = $conn->prepare("DELETE FROM clientes WHERE codigo = ?");
        $stmt->bind_param('i', $codigo);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Cliente eliminado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'actualizar_predeter':
        $input = json_decode(file_get_contents('php://input'), true);
        $codigo = intval($input['codigo'] ?? 0);
        $conn->query("UPDATE clientes SET PREDETER=0");
        $stmt = $conn->prepare("UPDATE clientes SET PREDETER=1 WHERE codigo=?");
        $stmt->bind_param('i', $codigo);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Predeterminado actualizado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar']);
        }
        $stmt->close();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Accion no valida']);
        break;
}

$conn->close();
?>