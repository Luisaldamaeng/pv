<?php
$dir = 'C:/xampp/htdocs/personal/tablas';
if (!is_dir($dir)) {
    http_response_code(500);
    echo json_encode(['error' => 'Directory not found']);
    exit;
}
$files = array_filter(scandir($dir), function($f) use ($dir) {
    $path = $dir . '/' . $f;
    return is_file($path) && strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'dbf';
});
header('Content-Type: application/json');
echo json_encode(array_values($files));
?>
