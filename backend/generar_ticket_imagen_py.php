<?php
/**
 * Wrapper PHP que invoca el generador de ticket en Python (Pillow).
 * Mantiene la misma URL/interfaz que el script original para el frontend.
 * 
 * Uso: generar_ticket_imagen_py.php?movifact=123
 */

$movifact = intval($_GET['movifact'] ?? 0);

if (!$movifact) {
    http_response_code(400);
    header('Content-Type: text/plain');
    echo 'Falta parametro movifact';
    exit;
}

$pythonExe = 'python';
$scriptPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'python' . DIRECTORY_SEPARATOR . 'generar_ticket_imagen.py';

// Ejecutar el script Python y capturar la salida binaria
$cmd = escapeshellarg($pythonExe) . ' ' . escapeshellarg($scriptPath) . ' ' . intval($movifact);

$descriptors = [
    0 => ['pipe', 'r'],  // stdin
    1 => ['pipe', 'w'],  // stdout
    2 => ['pipe', 'w'],  // stderr
];

$process = proc_open($cmd, $descriptors, $pipes);

if (!is_resource($process)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No se pudo ejecutar Python']);
    exit;
}

fclose($pipes[0]); // No necesitamos stdin

$output = stream_get_contents($pipes[1]);
fclose($pipes[1]);

$stderr = stream_get_contents($pipes[2]);
fclose($pipes[2]);

$exitCode = proc_close($process);

if ($exitCode !== 0 || empty($output)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Error al generar imagen',
        'detail' => $stderr,
        'exitCode' => $exitCode
    ]);
    exit;
}

// Verificar que la salida sea un JPEG valido (magic bytes: FF D8 FF)
if (strlen($output) > 3 && substr($output, 0, 3) === "\xFF\xD8\xFF") {
    header('Content-Type: image/jpeg');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo $output;
} else {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'La salida de Python no es un JPEG valido',
        'output_preview' => substr($output, 0, 200),
        'stderr' => $stderr
    ]);
}
