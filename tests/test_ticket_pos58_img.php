<?php
header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate');

$ancho = 576;  // 72mm * 8 dots/mm = 576 (POS-58 standard)
$margenX = 16;
$lineaAlta = 24;
$fontPath = dirname(__DIR__) . '/assets/imagen/ticket_font.ttf';
$useFont = file_exists($fontPath);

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

function drawText($img, $text, $x, $y, $fontSize, $fontPath, $useFont, $color, $align = 'left', $maxWidth = 0) {
    if ($useFont) {
        $bbox = imagettfbbox($fontSize, 0, $fontPath, $text);
        $textWidth = $bbox[2] - $bbox[0];

        if ($maxWidth > 0 && $textWidth > $maxWidth) {
            while ($textWidth > $maxWidth && strlen($text) > 1) {
                $text = substr($text, 0, -1);
                $bbox = imagettfbbox($fontSize, 0, $fontPath, $text . '..');
                $textWidth = $bbox[2] - $bbox[0];
            }
            $text .= '..';
        }

        if ($align === 'center') {
            $x = ($maxWidth > 0 ? $x + ($maxWidth - $textWidth) / 2 : $x);
        } elseif ($align === 'right') {
            $x = ($maxWidth > 0 ? $x + $maxWidth - $textWidth : $x);
        }

        imagettftext($img, $fontSize, 0, intval($x), intval($y + $fontSize), $color, $fontPath, $text);
    } else {
        $fontW = imagefontwidth(5);
        $fontH = imagefontheight(5);
        $textWidth = $fontW * strlen($text);

        if ($maxWidth > 0 && $textWidth > $maxWidth) {
            while ($textWidth > $maxWidth && strlen($text) > 1) {
                $text = substr($text, 0, -1);
                $textWidth = $fontW * strlen($text);
            }
        }

        if ($align === 'center') {
            $x = ($maxWidth > 0 ? $x + ($maxWidth - $textWidth) / 2 : $x);
        } elseif ($align === 'right') {
            $x = ($maxWidth > 0 ? $x + $maxWidth - $textWidth : $x);
        }

        imagestring($img, 5, intval($x), intval($y), $text, $color);
    }
}

// Datos de prueba
$lineasTmp = [];
$lineasTmp[] = ['text' => 'SUPERMERCADO', 'size' => 16, 'align' => 'center', 'bold' => true];
$lineasTmp[] = ['text' => 'Mayorista y Minorista', 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Ruta 5 km 6.5 - Ciudad', 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Tel: (021) 123-456', 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => 'RUC: 1234567-8', 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => '', 'size' => 8, 'align' => 'center'];
$lineasTmp[] = ['text' => str_repeat('*', 36), 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Ticket Nro: 0001-00001234', 'size' => 10, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Fecha: 18/09/2026  Hora: 14:30', 'size' => 10, 'align' => 'left'];
$lineasTmp[] = ['text' => 'Cajero: Maria Lopez', 'size' => 10, 'align' => 'left'];
$lineasTmp[] = ['text' => str_repeat('-', 32), 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => sprintf("%-4s %-11s %7s %7s", "CANT", "ARTICULO", "PRECIO", "TOTAL"), 'size' => 10, 'align' => 'left'];
$lineasTmp[] = ['text' => str_repeat('-', 32), 'size' => 10, 'align' => 'center'];

// Items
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
        $lineasTmp[] = ['text' => sprintf("%-4s %-11s %7s %7s", $cant, $nom, $prec, $tot), 'size' => 10, 'align' => 'left'];
    } else {
        $lineasTmp[] = ['text' => substr($nom, 0, 32), 'size' => 10, 'align' => 'left'];
        $lineasTmp[] = ['text' => sprintf("%-4s %-11s %7s %7s", $cant, "", $prec, $tot), 'size' => 10, 'align' => 'left'];
    }
}

$lineasTmp[] = ['text' => str_repeat('-', 32), 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => 'TOTAL: ' . formatNumber($totalGeneral), 'size' => 14, 'align' => 'right', 'bold' => true];
$lineasTmp[] = ['text' => '', 'size' => 6, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Son: ' . numeroLetras($totalGeneral), 'size' => 9, 'align' => 'left'];
$lineasTmp[] = ['text' => str_repeat('*', 36), 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => '', 'size' => 6, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Gracias por su compra!', 'size' => 11, 'align' => 'center'];
$lineasTmp[] = ['text' => 'Su satisfaccion es nuestra', 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => 'prioridad', 'size' => 10, 'align' => 'center'];
$lineasTmp[] = ['text' => '', 'size' => 8, 'align' => 'center'];
$lineasTmp[] = ['text' => str_repeat('-', 36), 'size' => 10, 'align' => 'center'];

// Calcular alto
$alto = 20;
foreach ($lineasTmp as $linea) {
    $alto += max($linea['size'] + 4, $lineaAlta);
}
$alto += 20;

$img = imagecreatetruecolor($ancho, $alto);
$bg = imagecolorallocate($img, 255, 255, 255);
$negro = imagecolorallocate($img, 0, 0, 0);
imagefill($img, 0, 0, $bg);

$y = 16;
foreach ($lineasTmp as $linea) {
    $texto = $linea['text'];
    $fontSize = $linea['size'];
    $align = $linea['align'];
    $bold = $linea['bold'] ?? false;

    drawText($img, $texto, $margenX, $y, $fontSize, $fontPath, $useFont, $negro, $align, $ancho - ($margenX * 2));
    $y += max($fontSize + 4, $lineaAlta);
}

imagepng($img, null, 9);
imagedestroy($img);
?>