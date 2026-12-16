<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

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

function mbPadRight($text, $len) {
    $diff = $len - mb_strlen($text, 'UTF-8');
    return $diff > 0 ? $text . str_repeat(' ', $diff) : $text;
}

function mbPadLeft($text, $len) {
    $diff = $len - mb_strlen($text, 'UTF-8');
    return $diff > 0 ? str_repeat(' ', $diff) . $text : $text;
}

function formatearItemTicket($nombre, $cantStr, $precioStr, $totalStr, $ancho = 32) {
    $pCol = mbPadLeft($precioStr, 7);
    $tCol = mbPadLeft($totalStr, 7);
    $rightPart = $pCol . ' ' . $tCol;
    if (mb_strlen($rightPart, 'UTF-8') > $ancho - 2) {
        $rightPart = $precioStr . ' ' . $totalStr;
    }

    $leftMax = max(1, $ancho - 1 - mb_strlen($rightPart, 'UTF-8'));
    $cantCol = mb_strlen($cantStr, 'UTF-8') <= 4 ? mbPadRight($cantStr, 4) : $cantStr;
    $cantLen = mb_strlen($cantCol, 'UTF-8');
    $nomLen = mb_strlen($nombre, 'UTF-8');

    if ($nombre !== '' && ($cantLen + 1 + $nomLen) <= $leftMax) {
        $izq = mbPadRight($cantCol . ' ' . $nombre, $leftMax);
        return [$izq . ' ' . $rightPart];
    }

    $lineas = [];
    $rest = $nombre;
    while (mb_strlen($rest, 'UTF-8') > $ancho) {
        $slice = mb_substr($rest, 0, $ancho + 1, 'UTF-8');
        $corte = mb_strrpos($slice, ' ', 0, 'UTF-8');
        if ($corte === false || $corte <= 0) {
            $corte = $ancho;
        }
        $lineas[] = rtrim(mb_substr($rest, 0, $corte, 'UTF-8'));
        $rest = ltrim(mb_substr($rest, $corte, null, 'UTF-8'));
    }
    if ($rest !== '') {
        $lineas[] = $rest;
    }

    if ($cantLen <= $leftMax) {
        $izq = mbPadRight($cantCol, $leftMax);
        $lineas[] = $izq . ' ' . $rightPart;
    } else {
        $lineas[] = mb_substr($cantStr, 0, $ancho, 'UTF-8');
        $lineas[] = mbPadLeft($rightPart, $ancho);
    }

    return $lineas;
}

// --- Construir comandos ESC/POS ---
$ANCHO = 32;
$esc = chr(0x1B) . chr(0x40);              // Inicializar

// Titulo centrado, doble alto, negrita
$esc .= chr(0x1B) . chr(0x61) . chr(0x01); // centrar
$esc .= chr(0x1D) . chr(0x21) . chr(0x10); // doble alto
$esc .= chr(0x1B) . chr(0x45) . chr(0x01); // negrita ON
$esc .= "FACTURA DE PRUEBA\n";
$esc .= chr(0x1B) . chr(0x45) . chr(0x00); // negrita OFF
$esc .= chr(0x1D) . chr(0x21) . chr(0x00); // normal
$esc .= chr(0x1B) . chr(0x61) . chr(0x00); // izquierda
$esc .= "\n";

// Datos factura
$boleta = $factura['BOLETA'] ?? '';
$fecha = $_GET['fecha'] ?? date('d/m/Y');
$celular = $factura['TELEFONO'] ?? '';

$esc .= "Nota N: " . $boleta . "\n";
$esc .= "Fecha: " . $fecha . "\n";
$esc .= "Cliente: " . $nomCli . "\n";
if ($celular) {
    $esc .= "Telefono: " . $celular . "\n";
}
$esc .= "\n";

// Separador
$esc .= str_repeat("-", $ANCHO) . "\n";

// Encabezado columnas
$header = str_pad("cant", 4) . " " . str_pad("articulo", 11) . " " . str_pad("precio", 7, " ", STR_PAD_LEFT) . " " . str_pad("total", 7, " ", STR_PAD_LEFT);
$esc .= $header . "\n";
$esc .= str_repeat("-", $ANCHO) . "\n";

// Items
foreach ($items as $item) {
    $cant = floatval($item['cantidad'] ?? 0);
    $cantShow = intval($cant) == $cant
        ? strval(intval($cant))
        : rtrim(rtrim(number_format($cant, 3, '.', ''), '0'), '.');
    $precio = formatNumber(floatval($item['precio'] ?? 0));
    $total = formatNumber(round(floatval($item['total'] ?? 0)));
    $nombre = trim($item['nombre'] ?? '');

    foreach (formatearItemTicket($nombre, $cantShow, $precio, $total, $ANCHO) as $lineaItem) {
        $esc .= $lineaItem . "\n";
    }
}

// Separador
$esc .= str_repeat("-", $ANCHO) . "\n";

// Total
$totalFmt = formatNumber($totalGeneral);
$esc .= chr(0x1B) . chr(0x61) . chr(0x02); // derecha
$esc .= chr(0x1D) . chr(0x21) . chr(0x10); // doble alto
$esc .= chr(0x1B) . chr(0x45) . chr(0x01); // negrita ON
$esc .= "TOTAL: " . $totalFmt . "\n";
$esc .= chr(0x1B) . chr(0x45) . chr(0x00); // negrita OFF
$esc .= chr(0x1D) . chr(0x21) . chr(0x00); // normal
$esc .= chr(0x1B) . chr(0x61) . chr(0x00); // izquierda
$esc .= "\n";

// Son en letras
$totalTexto = "Son: " . numeroLetras($totalGeneral);
$palabras = explode(" ", $totalTexto);
$lineaActual = "";
foreach ($palabras as $pal) {
    if (strlen($lineaActual) + strlen($pal) + ($lineaActual !== "" ? 1 : 0) <= $ANCHO) {
        $lineaActual .= ($lineaActual !== "" ? " " : "") . $pal;
    } else {
        if ($lineaActual !== "") $esc .= $lineaActual . "\n";
        $lineaActual = $pal;
    }
}
if ($lineaActual !== "") $esc .= $lineaActual . "\n";

// Separador final
$esc .= str_repeat("-", $ANCHO) . "\n\n";

// Footer centrado
$esc .= chr(0x1B) . chr(0x61) . chr(0x01);
$esc .= "Gracias por su compra\n\n";
$esc .= chr(0x1B) . chr(0x61) . chr(0x00);

// Cortar
$esc .= chr(0x1D) . chr(0x56) . chr(0x01);

// Retornar como base64 (solo bytes ASCII imprimibles + ESC/POS)
echo json_encode([
    'success' => true,
    'base64' => base64_encode($esc)
], JSON_UNESCAPED_UNICODE);
?>
