<?php
header('Content-Type: application/json');

$ticket = isset($_POST['ticket']) ? $_POST['ticket'] : 'test';

$scriptPath = dirname(__DIR__) . '/python/imprimir_directo.py';
$pythonPath = 'python';

$cmd = "$pythonPath \"$scriptPath\" 2>&1";
$output = shell_exec($cmd);

if (strpos($output, 'OK') !== false) {
    echo json_encode(['success' => true, 'message' => 'Ticket impreso correctamente']);
} else {
    echo json_encode(['success' => false, 'message' => trim($output)]);
}
?>