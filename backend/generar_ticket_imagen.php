<?php
require 'config.php';

header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate');

$movifact = intval($_GET['movifact'] ?? 0);

if (!$movifact) {
    http_response_code(400);
    exit;
}

$conn->set_charset("utf8");

$sql = "SELECT h.*, c.NOMBRE, c.APELLIDO, c.CEDULA, c.RUC, c.NOM_EMPRE
        FROM head_fact h
        LEFT JOIN clientes c ON h.CLIENTE = c.codigo
        WHERE h.MOVIFACT = $movifact";
$result = $conn->query($sql);

if (!$result || $result->num_rows === 0) {
    http_response_code(404);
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
$detalle = [];
if ($resultDet) {
    while ($row = $resultDet->fetch_assoc()) {
        $detalle[] = $row;
    }
}
$conn->close();

function numeroLetras($num) {
    $unidades = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
    $especiales = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
    $decenas = ['', 'DIEZ', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    if ($num == 0) return 'CERO GUARANIES';
    if ($num == 100) return 'CIEN GUARANIES';

    $parte = intval($num);
    $decimales = round(($num - $parte) * 100);
    $resultado = '';

    if ($parte >= 1000) {
        $miles = intval($parte / 1000);
        if ($miles == 1) { $resultado = 'MIL '; }
        else { $resultado = numeroLetrasSimple($miles) . ' MIL '; }
        $parte = $parte % 1000;
    }

    if ($parte > 0) {
        $resultado .= numeroLetrasSimple($parte);
    }

    $resultado .= ' GUARANIES';

    if ($decimales > 0) {
        $resultado .= ' ' . str_pad($decimales, 2, '0', STR_PAD_LEFT) . '/100';
    }

    return $resultado;
}

function numeroLetrasSimple($num) {
    $unidades = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
    $especiales = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
    $decenas = ['', '', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    $resultado = '';

    if ($num >= 100) {
        $c = intval($num / 100);
        $resultado .= $centenas[$c] . ' ';
        $num = $num % 100;
    }

    if ($num >= 20) {
        $d = intval($num / 10);
        $resultado .= $decenas[$d];
        $num = $num % 10;
        if ($num > 0) $resultado .= ' Y ';
    } elseif ($num >= 10) {
        $resultado .= $especiales[$num - 10];
        $num = 0;
    }

    if ($num > 0) {
        $resultado .= $unidades[$num];
    }

    return trim($resultado);
}

function formatNumber($num) {
    return number_format($num, 0, ',', '.');
}

$ancho = 400;
$lineaAlta = 18;
$margen = 15;
$anchoUtil = $ancho - ($margen * 2);

$lineasTmp = [];
$lineasTmp[] = ['text' => 'FACTURA', 'font' => 5, 'align' => 'center', 'bold' => true];
$lineasTmp[] = ['text' => '', 'font' => 4, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Factura Nro: ' . ($factura['BOLETA'] ?? ''), 'font' => 4, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Timbrado: ' . ($factura['TIMBRADO'] ?? 'N/A'), 'font' => 4, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Fecha: ' . ($factura['FECHA'] ?? ''), 'font' => 4, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Cliente: ' . $nomCli, 'font' => 4, 'align' => 'left'];
$lineasTmp[] = ['text' => 'RUC/Cedula: ' . $ruc, 'font' => 4, 'align' => 'left'];
$lineasTmp[] = ['text' => '', 'font' => 4, 'align' => 'center'];

$totalGeneral = 0;
foreach ($detalle as $item) {
    $subtotal = round(floatval($item['total'] ?? 0));
    $cant = floatval($item['cantidad'] ?? 0);
    $cantShow = $cant == intval($cant) ? intval($cant) : $cant;
    $precio = floatval($item['precio'] ?? 0);
    $totalGeneral += $subtotal;

    $nom = $item['nombre'] ?? '';
    if (mb_strlen($nom) > 18) $nom = mb_substr($nom, 0, 18) . '..';

    $lineasTmp[] = [
        'text' => $cantShow . '  ' . str_pad($nom, 20) . str_pad(formatNumber($precio), 8) . formatNumber($subtotal),
        'font' => 4,
        'align' => 'left'
    ];
}

$lineasTmp[] = ['text' => str_repeat('-', 44), 'font' => 4, 'align' => 'center'];
$lineasTmp[] = ['text' => 'TOTAL: ' . formatNumber($totalGeneral), 'font' => 5, 'align' => 'right', 'bold' => true];
$lineasTmp[] = ['text' => '', 'font' => 4, 'align' => 'center'];

$sonTexto = 'Son: ' . numeroLetras($totalGeneral);
$maxAnchoTexto = $anchoUtil - 4;
$lineasSon = wordwrap($sonTexto, 38, "\n", false);
foreach (explode("\n", $lineasSon) as $linea) {
    $lineasTmp[] = ['text' => trim($linea), 'font' => 4, 'align' => 'left'];
}

$lineasTmp[] = ['text' => str_repeat('-', 44), 'font' => 4, 'align' => 'center'];
$lineasTmp[] = ['text' => '', 'font' => 4, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Gracias por su compra', 'font' => 4, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Sistema de Facturacion', 'font' => 4, 'align' => 'center'];

$alto = $margen + (count($lineasTmp) * $lineaAlta) + $margen;

$img = imagecreatetruecolor($ancho, $alto);
$bg = imagecolorallocate($img, 255, 255, 255);
$negro = imagecolorallocate($img, 0, 0, 0);
$gris = imagecolorallocate($img, 100, 100, 100);

imagefill($img, 0, 0, $bg);
imagerectangle($img, 0, 0, $ancho - 1, $alto - 1, $gris);

$y = $margen;
$fontPath = dirname(__DIR__) . '/assets/imagen/ticket_font.ttf';
$useFont = file_exists($fontPath);

foreach ($lineasTmp as $linea) {
    $texto = $linea['text'];
    $align = $linea['align'];
    $bold = $linea['bold'] ?? false;

    if ($useFont) {
        $fontSize = 12;
        $bbox = imagettfbbox($fontSize, 0, $fontPath, $texto);
        $textWidth = $bbox[2] - $bbox[0];

        if ($align === 'center') {
            $x = ($ancho - $textWidth) / 2;
        } elseif ($align === 'right') {
            $x = $ancho - $margen - $textWidth;
        } else {
            $x = $margen;
        }

        imagettftext($img, $fontSize, 0, intval($x), $y + 13, $negro, $fontPath, $texto);
    } else {
        $fontWidth = imagefontwidth(4);
        $fontHeight = imagefontheight(4);
        $textWidth = $fontWidth * mb_strlen($texto);

        if ($align === 'center') {
            $x = ($ancho - $textWidth) / 2;
        } elseif ($align === 'right') {
            $x = $ancho - $margen - $textWidth;
        } else {
            $x = $margen;
        }

        imagestring($img, $bold ? 5 : 4, intval($x), $y, $texto, $negro);
    }

    $y += $lineaAlta;
}

imagepng($img);
imagedestroy($img);
?>