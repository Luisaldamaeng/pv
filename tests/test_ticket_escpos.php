<?php
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="ticket.bin"');

// ESC/POS Commands for POS-58
$ESC = "\x1b";
$GS = "\x1d";

// Initialize printer
$cmd = $ESC . "@"; // Initialize
$cmd .= $GS . "V" . "\x00"; // Cut paper (partial)

// Set character set to CP437
$cmd .= $ESC . "t" . "\x00";

// Center alignment
$cmd .= $ESC . "a" . "\x01";

// Title - Double width and height
$cmd .= $GS . "!" . "\x30"; // Double width + double height
$cmd .= "SUPERMERCADO\n";
$cmd .= $GS . "!" . "\x00"; // Normal size

// Subtitle lines
$cmd .= "Mayorista y Minorista\n";
$cmd .= "Ruta 5 km 6.5 - Ciudad\n";
$cmd .= "Tel: (021) 123-456\n";
$cmd .= "RUC: 1234567-8\n";
$cmd .= "\n";

// Left alignment
$cmd .= $ESC . "a" . "\x00";

// Separator
$cmd .= str_repeat("*", 32) . "\n";

// Ticket info
$cmd .= "Ticket Nro: 0001-00001234\n";
$cmd .= "Fecha: 18/09/2026  Hora: 14:30\n";
$cmd .= "Cajero: Maria Lopez\n";

// Separator
$cmd .= str_repeat("*", 32) . "\n\n";

// Items header
$cmd .= sprintf("%-4s %-11s %7s %7s\n", "CANT", "ARTICULO", "PRECIO", "TOTAL");
$cmd .= str_repeat("-", 32) . "\n";

// Items
$items = [
    ['nom' => 'Leche entera 1L', 'cant' => 2, 'prec' => '8.500', 'total' => '17.000'],
    ['nom' => 'Pan lactal 500g', 'cant' => 1, 'prec' => '12.000', 'total' => '12.000'],
    ['nom' => 'Mantequilla 200g', 'cant' => 1, 'prec' => '9.500', 'total' => '9.500'],
    ['nom' => 'Arroz 1kg', 'cant' => 3, 'prec' => '7.000', 'total' => '21.000'],
    ['nom' => 'Fideos 500g', 'cant' => 2, 'prec' => '6.500', 'total' => '13.000'],
    ['nom' => 'Atun lata 170g', 'cant' => 4, 'prec' => '11.000', 'total' => '44.000'],
];

foreach ($items as $item) {
    $nom = $item['nom'];
    if (strlen($nom) <= 11) {
        $cmd .= sprintf("%-4s %-11s %7s %7s\n", $item['cant'], $nom, $item['prec'], $item['total']);
    } else {
        $cmd .= substr($nom, 0, 32) . "\n";
        $cmd .= sprintf("%-4s %-11s %7s %7s\n", $item['cant'], "", $item['prec'], $item['total']);
    }
}

// Separator
$cmd .= str_repeat("-", 32) . "\n";

// Total - Double height
$cmd .= $GS . "!" . "\x10"; // Double height
$cmd .= str_pad("TOTAL: Gs. 116.500", 32) . "\n";
$cmd .= $GS . "!" . "\x00"; // Normal

// Amount in words
$cmd .= "\n";
$cmd .= "Son: CIENTO DIECISEIS MIL\n";
$cmd .= "QUINIENTOS GUARANIES\n";

// Separator
$cmd .= str_repeat("*", 32) . "\n\n";

// Footer
$cmd .= $ESC . "a" . "\x01"; // Center
$cmd .= "Gracias por su compra!\n";
$cmd .= "Su satisfaccion es nuestra\n";
$cmd .= "prioridad\n";
$cmd .= "\n";
$cmd .= str_repeat("-", 32) . "\n";
$cmd .= "\n";
$cmd .= "\n";

// Partial cut
$cmd .= $GS . "V" . "\x01";

echo $cmd;
?>