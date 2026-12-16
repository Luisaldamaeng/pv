<?php
require 'config.php';

session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'No hay items para guardar']);
    exit;
}

$tipo_codigo = intval($input['tipo'] ?? 0);
$cliente_codigo = intval($input['cliente'] ?? 0);
$a_credito = intval($input['a_credito'] ?? 0);
$items = $input['items'];

if (!$tipo_codigo || !$cliente_codigo) {
    echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios']);
    exit;
}

$cajero_id = intval($_SESSION['cajero_id'] ?? 0);
if ($cajero_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Debe identificarse con PIN: no hay cajero en sesion']);
    exit;
}

$conn->set_charset("utf8");
$conn->begin_transaction();

try {
    $stmtTurno = $conn->prepare("SELECT id FROM cajas_aperturas WHERE id_cajero = ? AND estado = 'ABIERTA' LIMIT 1");
    $stmtTurno->bind_param('i', $cajero_id);
    $stmtTurno->execute();
    $turno = $stmtTurno->get_result()->fetch_assoc();
    $stmtTurno->close();
    if (!$turno) {
        throw new Exception("Debe abrirse caja primero: no hay turno abierto");
    }
    $id_turno = intval($turno['id']);

    $sqlTD = "SELECT cod_t_doc, serie, numeracio, nrotimbrad FROM tipo_doc WHERE codigo = $tipo_codigo";
    $resTD = $conn->query($sqlTD);
    if (!$resTD || $resTD->num_rows === 0) {
        throw new Exception("Tipo de documento no encontrado");
    }
    $tipoDoc = $resTD->fetch_assoc();
    $cod_t_doc = $tipoDoc['cod_t_doc'];
    $serie = $tipoDoc['serie'];
    $numActual = intval($tipoDoc['numeracio']);
    $numSiguiente = $numActual + 1;
    $nrotimbrad = $tipoDoc['nrotimbrad'];

    $sqlMax = "SELECT GREATEST(
        IFNULL((SELECT MAX(CAST(MOVIFACT AS UNSIGNED)) FROM head_fact), 0),
        IFNULL((SELECT MAX(CAST(movifact AS UNSIGNED)) FROM detalle), 0)
    ) AS maxmov";
    $resMax = $conn->query($sqlMax);
    $maxMov = $resMax ? intval($resMax->fetch_assoc()['maxmov']) : 0;
    $movifact = $maxMov + 1;

    $sqlCli = "SELECT NOMBRE, APELLIDO, NOM_EMPRE, CEDULA, RUC FROM clientes WHERE codigo = $cliente_codigo";
    $resCli = $conn->query($sqlCli);
    $cliRow = $resCli->fetch_assoc();
    $nombreCliente = trim(($cliRow['NOMBRE'] ?? '') . ' ' . ($cliRow['APELLIDO'] ?? ''));
    if ($nombreCliente === '' && !empty($cliRow['NOM_EMPRE'])) {
        $nombreCliente = trim($cliRow['NOM_EMPRE']);
    }
    $nomEmpr = $cliRow['NOM_EMPRE'] ?? '';
    $cedula = trim($cliRow['CEDULA'] ?? '');
    $ruc = trim($cliRow['RUC'] ?? '');

    $totalGeneral = 0;
    foreach ($items as $idx => $item) {
        $totalItem = round(floatval($item['total'] ?? 0));
        $items[$idx]['total'] = $totalItem;
        $totalGeneral += $totalItem;
    }

    $boletaNum = str_pad($numSiguiente, 6, '0', STR_PAD_LEFT);

    $sqlHead = "INSERT INTO head_fact (TIPO, BOLETA, SERIE, CLIENTE, TOTAL, PAGADO, FECHA, CUOTAS, ESTL, ESTP, TOTFACT, TOTFACTUSD, MOVIFACT, TIMBRADO, CATEGORIA, CAJERO, IDTURNO)
                VALUES (?, ?, ?, ?, ?, 0, CURDATE(), 0, '', '', ?, 0, ?, ?, '', ?, ?)";
    $stmtHead = $conn->prepare($sqlHead);
    $stmtHead->bind_param('sssdddssii', $cod_t_doc, $boletaNum, $serie, $cliente_codigo, $totalGeneral, $totalGeneral, $movifact, $nrotimbrad, $cajero_id, $id_turno);
    $stmtHead->execute();
    $stmtHead->close();

    $sqlDet = "INSERT INTO detalle (movifact, tipo, boleta, axcliprov, serie, cantidad, precio, precbruto, fecha, producto, nombre, cod_cli, total)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, ?)";
    $stmtDet = $conn->prepare($sqlDet);

    foreach ($items as $item) {
        $codprod = intval($item['codprod'] ?? 0);
        $cant = floatval($item['cant'] ?? 0);
        $nombre = $item['nombre'] ?? '';
        $precio = floatval($item['precio'] ?? 0);
        $totalItem = round(floatval($item['total'] ?? 0));

        $stmtDet->bind_param('isssddddisid', $movifact, $cod_t_doc, $boletaNum, $cliente_codigo, $serie, $cant, $precio, $precio, $codprod, $nombre, $cliente_codigo, $totalItem);
        $stmtDet->execute();
    }
    $stmtDet->close();

    $sqlUpdateNum = "UPDATE tipo_doc SET numeracio = $numSiguiente WHERE codigo = $tipo_codigo";
    $conn->query($sqlUpdateNum);

    if ($a_credito === 1) {
        $sqlMaxId = "SELECT MAX(id) AS maxid FROM libreta";
        $resMaxId = $conn->query($sqlMaxId);
        $maxId = $resMaxId ? intval($resMaxId->fetch_assoc()['maxid']) : 0;

        $sqlLib = "INSERT INTO libreta (id, cliecodignom, cliente, codprod, cantidad, concepto, precio, entrada, salida, fecha_carga, saldo, codigofact, cod_t_doc)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, CURDATE(), 0, ?, ?)";
        $stmtLib = $conn->prepare($sqlLib);

        foreach ($items as $item) {
            $nId = $maxId + 1;
            $maxId++;
            $codprod = intval($item['codprod'] ?? 0);
            $cant = intval($item['cant'] ?? 0);
            $nombre = $item['nombre'] ?? '';
            $precio = intval($item['precio'] ?? 0);
            $entrada = intval($item['total'] ?? 0);

            $stmtLib->bind_param('iisissiiis', $nId, $cliente_codigo, $nombreCliente, $codprod, $cant, $nombre, $precio, $entrada, $movifact, $cod_t_doc);
            $stmtLib->execute();
        }
        $stmtLib->close();
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Factura guardada correctamente',
        'movifact' => $movifact,
        'boleta' => $boletaNum,
        'serie' => $serie,
        'timbrado' => $nrotimbrad,
        'total' => $totalGeneral,
        'cedula' => $cedula,
        'ruc' => $ruc
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>