<?php
header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate');

// 600 DPI = 23.62 dots/mm
// 58mm paper = 58 * 23.62 = 1370 pixels
$ancho = 1370;
$margenX = 40;
$fontPath = dirname(__DIR__) . '/assets/imagen/ticket_font.ttf';
if (!file_exists($fontPath) && file_exists('C:/Windows/Fonts/consola.ttf')) {
    $fontPath = 'C:/Windows/Fonts/consola.ttf';
}
$useFont = file_exists($fontPath);

$fontSizeTitle = 38;
$fontSizeSub = 24;
$fontSizeNormal = 22;
$fontSizeSmall = 20;
$fontSizeTotal = 32;
$lineHeight = 30;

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

function drawText($img, $text, $x, $y, $fontSize, $fontPath, $useFont, $color, $align = 'left', $maxWidth = 0) {
    if ($useFont) {
        $bbox = imagettfbbox($fontSize, 0, $fontPath, $text);
        $textWidth = abs($bbox[4] - $bbox[0]);
        if ($maxWidth > 0 && $textWidth > $maxWidth) {
            while ($textWidth > $maxWidth && strlen($text) > 1) {
                $text = substr($text, 0, -1);
                $bbox = imagettfbbox($fontSize, 0, $fontPath, $text . '..');
                $textWidth = abs($bbox[4] - $bbox[0]);
            }
            $text .= '..';
        }
        if ($align === 'center') { $x = ($maxWidth > 0 ? $x + ($maxWidth - $textWidth) / 2 : $x); }
        elseif ($align === 'right') { $x = ($maxWidth > 0 ? $x + $maxWidth - $textWidth : $x); }
        imagettftext($img, $fontSize, 0, intval($x), intval($y + $fontSize * 0.8), $color, $fontPath, $text);
    } else {
        $fontW = imagefontwidth(5) * 2;
        $fontH = imagefontheight(5) * 2;
        $textWidth = $fontW * strlen($text);
        if ($maxWidth > 0 && $textWidth > $maxWidth) {
            while ($textWidth > $maxWidth && strlen($text) > 1) { $text = substr($text, 0, -1); $textWidth = $fontW * strlen($text); }
        }
        if ($align === 'center') { $x = ($maxWidth > 0 ? $x + ($maxWidth - $textWidth) / 2 : $x); }
        elseif ($align === 'right') { $x = ($maxWidth > 0 ? $x + $maxWidth - $textWidth : $x); }
        imagestring($img, 5, intval($x), intval($y), $text, $color);
    }
}

$sep = str_repeat('-', 32);

$lineasTmp = [];
$lineasTmp[] = ['text' => 'FACTURA DE PRUEBA', 'size' => $fontSizeTitle, 'align' => 'center', 'bold' => true];
$lineasTmp[] = ['text' => '', 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Factura Nro: 000509', 'size' => $fontSizeNormal, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Timbrado: None', 'size' => $fontSizeNormal, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Fecha: 2026-09-20', 'size' => $fontSizeNormal, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Cliente: Luis Aldama', 'size' => $fontSizeNormal, 'align' => 'left'];
$lineasTmp[] = ['text' => 'RUC/Cedula:', 'size' => $fontSizeNormal, 'align' => 'left'];
$lineasTmp[] = ['text' => '', 'size' => 6, 'align' => 'center'];

$lineasTmp[] = ['text' => $sep, 'size' => $fontSizeNormal, 'align' => 'center'];
$headerDetalle = sprintf("%-4s %-11s %7s %7s", "CANT", "ARTICULO", "PRECIO", "TOTAL");
$lineasTmp[] = ['text' => $headerDetalle, 'size' => $fontSizeNormal, 'align' => 'left'];
$lineasTmp[] = ['text' => $sep, 'size' => $fontSizeNormal, 'align' => 'center'];

$items = [
    ['nom' => 'pancho', 'cant' => 1, 'prec' => 41000, 'total' => 41000],
];

$totalGeneral = 0;
foreach ($items as $item) {
    $totalGeneral += $item['total'];
    $nom = $item['nom'];
    $cant = $item['cant'];
    $prec = formatNumber($item['prec']);
    $tot = formatNumber($item['total']);
    
    if (strlen($nom) <= 11) {
        $lineaDet = sprintf("%-4s %-11s %7s %7s", $cant, $nom, $prec, $tot);
        $lineasTmp[] = ['text' => $lineaDet, 'size' => $fontSizeNormal, 'align' => 'left'];
    } else {
        $lineasTmp[] = ['text' => substr($nom, 0, 32), 'size' => $fontSizeNormal, 'align' => 'left'];
        $lineaDet = sprintf("%-4s %-11s %7s %7s", $cant, "", $prec, $tot);
        $lineasTmp[] = ['text' => $lineaDet, 'size' => $fontSizeNormal, 'align' => 'left'];
    }
}

$lineasTmp[] = ['text' => $sep, 'size' => $fontSizeNormal, 'align' => 'center'];
$lineasTmp[] = ['text' => 'TOTAL: ' . formatNumber($totalGeneral), 'size' => $fontSizeTotal, 'align' => 'right', 'bold' => true];
$lineasTmp[] = ['text' => '', 'size' => 8, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Son: ' . numeroLetras($totalGeneral), 'size' => $fontSizeSmall, 'align' => 'left'];
$lineasTmp[] = ['text' => $sep, 'size' => $fontSizeNormal, 'align' => 'center'];
$lineasTmp[] = ['text' => '', 'size' => 8, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Gracias por su compra', 'size' => $fontSizeSub, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Sistema de Facturacion', 'size' => $fontSizeNormal, 'align' => 'center'];

$alto = 40;
foreach ($lineasTmp as $linea) {
    $alto += max($linea['size'] + 8, $lineHeight);
}
$alto += 40;

$img = imagecreatetruecolor($ancho, $alto);
imagesavealpha($img, true);
$bg = imagecolorallocatealpha($img, 255, 255, 255, 0);
$negro = imagecolorallocate($img, 0, 0, 0);
imagefill($img, 0, 0, $bg);

$y = 40;
foreach ($lineasTmp as $linea) {
    $texto = $linea['text'];
    $fontSize = $linea['size'];
    $align = $linea['align'];
    drawText($img, $texto, $margenX, $y, $fontSize, $fontPath, $useFont, $negro, $align, $ancho - ($margenX * 2));
    $y += max($fontSize + 8, $lineHeight);
}

imagepng($img, null, 9);
imagedestroy($img);
?>