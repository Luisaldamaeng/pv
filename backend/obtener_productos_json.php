<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

try {
    require 'config.php';

    $sql = "SELECT codigoprod, nombre, precio1, costo, codbar, selecc, anotacion, foto, 
                   NOM_XUNID, MARCA, TASAIVAVEN, TIPOMERCA, CODNUMERI
            FROM producto ORDER BY codigoprod ASC";
    $result = $conn->query($sql);

    if ($result === false) {
        throw new Exception('Error al consultar productos: ' . $conn->error);
    }

    $productos = [];
    while ($row = $result->fetch_assoc()) {
        $productos[] = [
            'codigoprod' => (int)$row['codigoprod'],
            'nombre'     => $row['nombre'] ?? '',
            'precio1'    => (float)($row['precio1'] ?? 0),
            'costo'      => (float)($row['costo'] ?? 0),
            'codbar'     => $row['codbar'] ?? '',
            'selecc'     => (int)($row['selecc'] ?? 0),
            'anotacion'  => $row['anotacion'] ?? '',
            'foto'       => $row['foto'] ?? '',
            'nom_xunid'  => $row['NOM_XUNID'] ?? '',
            'marca'      => $row['MARCA'] ?? '',
            'tasaivaven' => (float)($row['TASAIVAVEN'] ?? 0),
            'tipomerca'  => $row['TIPOMERCA'] ?? '',
            'codnumeri'  => (int)($row['CODNUMERI'] ?? 0),
        ];
    }

    echo json_encode([
        'status'   => 'success',
        'total'    => count($productos),
        'productos' => $productos
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Error al obtener productos',
        'detail'  => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

restore_error_handler();
?>
