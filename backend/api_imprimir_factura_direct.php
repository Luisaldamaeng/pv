<?php
require 'config.php';

$movifact = intval($_GET['movifact'] ?? 0);
if (!$movifact) {
    echo json_encode(['success' => false, 'message' => 'No se especifico factura']);
    exit;
}

$conn->set_charset("utf8");

$sql = "SELECT h.*, c.NOMBRE, c.APELLIDO, c.CEDULA, c.RUC, c.NOM_EMPRE, c.TELEFONO
        FROM head_fact h
        LEFT JOIN clientes c ON h.CLIENTE = c.codigo
        WHERE h.MOVIFACT = $movifact";
$result = $conn->query($sql);
if (!$result || $result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Factura no encontrada']);
    exit;
}
$factura = $result->fetch_assoc();

$nomCli = trim(($factura['NOMBRE'] ?? '') . ' ' . ($factura['APELLIDO'] ?? ''));
if ($nomCli === '' && !empty($factura['NOM_EMPRE'])) {
    $nomCli = trim($factura['NOM_EMPRE']);
}
$ruc = !empty($factura['RUC']) ? $factura['RUC'] : ($factura['CEDULA'] ?? '');

$sqlDet = "SELECT * FROM detalle WHERE movifact = $movifact";
$resultDet = $conn->query($sqlDet);
$items = [];
if ($resultDet) {
    while ($row = $resultDet->fetch_assoc()) {
        $items[] = $row;
    }
}
$conn->close();

$totalGeneral = 0;
foreach ($items as $idx => $item) {
    $totalItem = round(floatval($item['total'] ?? 0));
    $items[$idx]['total'] = $totalItem;
    $totalGeneral += $totalItem;
}

function numeroLetras($num) {
    $unidades = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
    $especiales = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
    $decenas = ['', '', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];
    if ($num == 0) return 'CERO GUARANIES';
    if ($num == 100) return 'CIEN GUARANIES';
    $parte = intval($num);
    $decimales = round(($num - $parte) * 100);
    $resultado = '';
    if ($parte >= 1000) {
        $miles = intval($parte / 1000);
        if ($miles == 1) { $resultado = 'MIL '; }
        else { $resultado .= numeroLetrasSimple($miles) . ' MIL '; }
        $parte = $parte % 1000;
    }
    if ($parte > 0) { $resultado .= numeroLetrasSimple($parte); }
    $resultado .= ' GUARANIES';
    if ($decimales > 0) { $resultado .= ' ' . str_pad($decimales, 2, '0', STR_PAD_LEFT) . '/100'; }
    return $resultado;
}

function numeroLetrasSimple($num) {
    $unidades = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
    $especiales = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
    $decenas = ['', '', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];
    $resultado = '';
    if ($num >= 100) { $c = intval($num / 100); $resultado .= $centenas[$c] . ' '; $num = $num % 100; }
    if ($num >= 20) { $d = intval($num / 10); $resultado .= $decenas[$d]; $num = $num % 10; if ($num > 0) $resultado .= ' Y '; }
    elseif ($num >= 10) { $resultado .= $especiales[$num - 10]; $num = 0; }
    if ($num > 0) { $resultado .= $unidades[$num]; }
    return trim($resultado);
}

function formatNumber($num) {
    return number_format($num, 0, ',', '.');
}

function truncar($texto, $max) {
    if (mb_strlen($texto) > $max) {
        return mb_substr($texto, 0, $max) . '..';
    }
    return $texto;
}

$boleta = $factura['BOLETA'] ?? '';
$timbrado = $factura['TIMBRADO'] ?? 'N/A';
$fecha = $_GET['fecha'] ?? date('d/m/Y');
$hora = $_GET['hora'] ?? date('H:i:s');
$tipoDoc = $factura['TIPO'] ?? '';
$celular = $factura['TELEFONO'] ?? '';

$itemsJson = json_encode($items);
$totalTexto = numeroLetras($totalGeneral);
$totalFmt = formatNumber($totalGeneral);
$empresa = 'SUPERMERCADO';
$direccion = 'Mayorista y Minorista';
$dir2 = 'Ruta 5 km 6.5 - Ciudad';
$telefono = 'Tel: (021) 123-456';
$rucEmpresa = 'RUC: 1234567-8';

$phpPath = 'C:\xampp\php\php.exe';
$pythonPath = 'python';
$scriptPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'python' . DIRECTORY_SEPARATOR . 'imprimir_factura_escpos.py';

$jsonData = json_encode([
    'boleta' => $boleta,
    'timbrado' => $timbrado,
    'fecha' => $fecha,
    'hora' => $hora,
    'cliente' => $nomCli,
    'ruc_cliente' => $ruc,
    'celular' => $celular,
    'items' => $items,
    'total' => $totalGeneral,
    'total_fmt' => $totalFmt,
    'total_texto' => $totalTexto,
]);

$tmpFile = tempnam(sys_get_temp_dir(), 'ticket_');
file_put_contents($tmpFile, $jsonData);

$cmd = "\"$pythonPath\" \"$scriptPath\" \"$tmpFile\" 2>&1";
$output = shell_exec($cmd);
@unlink($tmpFile);

if (strpos($output, 'OK') !== false) {
    echo json_encode(['success' => true, 'message' => 'Ticket impreso']);
} else {
    echo json_encode(['success' => false, 'message' => trim($output)]);
}
?>