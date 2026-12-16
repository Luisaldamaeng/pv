<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$conn->set_charset("utf8");

$sql = "SELECT codigo, cod_t_doc, descrip, serie, numeracio, nrotimbrad, nrodesde, nrohasta, validohast, tax, predeter FROM tipo_doc ORDER BY predeter DESC, codigo ASC";
$result = $conn->query($sql);

$predeterminado = null;
$todos = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $todos[] = $row;
        if ($row['predeter'] == 1 && $predeterminado === null) {
            $predeterminado = $row;
        }
    }
}

echo json_encode([
    'predeterminado' => $predeterminado,
    'todos' => $todos
], JSON_UNESCAPED_UNICODE);

$conn->close();
?>