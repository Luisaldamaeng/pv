<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

// Prototipo: interpreta voz (o texto) -> comando JSON para facturacion.html
// Entrada: {"audio":"base64","mime":"audio/webm"}  o  {"texto":"agregame dos de papel"}
$input = json_decode(file_get_contents('php://input'), true);
$audio = $input['audio'] ?? '';
$texto = trim($input['texto'] ?? '');
$mime = $input['mime'] ?? 'audio/webm';

if ($audio === '' && $texto === '') {
    echo json_encode(['ok' => false, 'error' => 'Sin audio ni texto']);
    exit;
}

if (GEMINI_API_KEY === 'TU_API_KEY_AQUI' || empty(GEMINI_API_KEY)) {
    echo json_encode(['ok' => false, 'error' => 'Falta configurar GEMINI_API_KEY en config.php']);
    exit;
}

$conn->set_charset('utf8');

// Catalogo breve para que la IA identifique codigo y nombre exactos
$catalogo = '';
$res = $conn->query('SELECT CODIGOPROD, NOMBRE FROM producto WHERE NOMBRE IS NOT NULL AND NOMBRE <> \'\' ORDER BY NOMBRE ASC LIMIT 400');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $catalogo .= $row['CODIGOPROD'] . '|' . trim($row['NOMBRE']) . "\n";
    }
}

// Catalogo de clientes (mismo formato que muestra el select de facturacion)
$catalogoClientes = '';
$resCli = $conn->query('SELECT codigo, NOMBRE, APELLIDO, NOM_EMPRE FROM clientes ORDER BY NOMBRE ASC LIMIT 200');
if ($resCli) {
    while ($row = $resCli->fetch_assoc()) {
        $nom = trim(($row['NOMBRE'] ?? '') . ' ' . ($row['APELLIDO'] ?? ''));
        if ($nom === '') {
            $nom = trim((string)($row['NOM_EMPRE'] ?? ''));
        } elseif (!empty($row['NOM_EMPRE'])) {
            $nom .= ' (' . trim($row['NOM_EMPRE']) . ')';
        }
        if ($nom === '') {
            continue;
        }
        $catalogoClientes .= $row['codigo'] . '|' . $nom . "\n";
    }
}

$prompt = "Sos el interpretdor de comandos de voz de un sistema de facturacion (espanol paraguayo).\n"
    . "Recibis un audio del cajero (o su transcripcion escrita) y tenes que devolver UN SOLO OBJETO JSON valido.\n"
    . "No uses markdown, no agregues texto antes o despues del JSON.\n"
    . "Esquema:\n"
    . '{"accion":"agregar"|"total"|"cliente"|"desconocido","codigo":"codigo de producto o vacio","producto":"nombre del producto entendido","cantidad":1,"precio":null,"cliente":"nombre del cliente entendido","cliente_codigo":"codigo de cliente o vacio","texto":"resumen corto"}' . "\n"
    . "Reglas:\n"
    . "1. accion=agregar cuando pida sumar productos a la factura.\n"
    . "2. cantidad: numero entero >= 1. Si no dice cantidad, 1.\n"
    . "3. precio: solo si el usuario lo dice explicitamente (ej: 'a mil guaranies'), si no null.\n"
    . "4. codigo: solo si lo dice el usuario o coincide exacto con el catalogo de productos. Si no, vacio.\n"
    . "5. producto: nombre del producto tal como se entiende, sin codigo.\n"
    . "6. accion=total cuando pregunte el total de la factura.\n"
    . "7. accion=cliente cuando pida asignar, cambiar o poner el cliente de la factura.\n"
    . "8. cliente: nombre del cliente entendido; cliente_codigo: codigo del catalogo de clientes si coincide exacto, si no vacio. En accion=cliente viene al menos uno de los dos.\n"
    . "9. Si en un mismo pedido menciona cliente y productos, usa accion=agregar y completa tambien cliente/cliente_codigo.\n"
    . "10. accion=desconocido si no se entiende o no es una accion de facturacion.\n"
    . "11. Si el audio no tiene una orden clara (silencio, ruido, musica, habla sin sentido), devuelve accion=desconocido y en texto explica que no se entiende. Nunca inventes productos ni clientes.\n"
    . "Ejemplos:\n"
    . '{"accion":"agregar","codigo":"","producto":"papel higienico","cantidad":2,"precio":null,"cliente":"","cliente_codigo":"","texto":"2 de papel higienico"}' . "\n"
    . '{"accion":"agregar","codigo":"98","producto":"","cantidad":1,"precio":5000,"cliente":"luis","cliente_codigo":"11","texto":"cliente luis, 1 del codigo 98 a 5000"}' . "\n"
    . '{"accion":"cliente","codigo":"","producto":"","cantidad":1,"precio":null,"cliente":"sara guppi","cliente_codigo":"23","texto":"cliente sara guppi"}' . "\n"
    . '{"accion":"total","codigo":"","producto":"","cantidad":0,"precio":null,"cliente":"","cliente_codigo":"","texto":"consulta de total"}' . "\n"
    . "CATALOGO PRODUCTOS (codigo|nombre):\n" . $catalogo
    . "\nCATALOGO CLIENTES (codigo|nombre):\n" . $catalogoClientes;

$parts = [['text' => $prompt]];
if ($audio !== '') {
    $parts[] = ['inline_data' => ['mime_type' => $mime, 'data' => $audio]];
} else {
    $parts[] = ['text' => 'AUDIO/COMANDO DEL USUARIO: ' . $texto];
}

$data = [
    'contents' => [['role' => 'user', 'parts' => $parts]],
    'generationConfig' => [
        'temperature' => 0,
        'responseMimeType' => 'application/json',
    ],
];

$modelos = ['gemini-flash-latest', 'gemini-2.5-flash', 'gemini-2.0-flash'];
$response = false;
$httpCode = 0;
$curlErr = '';
$ultimoDetalle = '';

foreach ($modelos as $modelo) {
    for ($intento = 0; $intento < 2; $intento++) {
        $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/' . $modelo . ':generateContent?key=' . GEMINI_API_KEY;

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 40);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($response !== false && $httpCode === 200) {
            break 2;
        }

        $ultimoDetalle = $response === false
            ? ('curl: ' . $curlErr)
            : ('modelo ' . $modelo . ' HTTP ' . $httpCode . ': ' . $response);

        // Solo se reintenta ante saturacion puntual del modelo
        if ($response === false || !in_array($httpCode, [429, 503], true)) {
            break 2;
        }
        sleep(1);
    }
}

if ($response === false) {
    echo json_encode(['ok' => false, 'error' => 'Error de conexion con Gemini: ' . $curlErr]);
    exit;
}

if ($httpCode !== 200) {
    echo json_encode(['ok' => false, 'error' => 'Gemini no respondio (HTTP ' . $httpCode . ')', 'details' => $ultimoDetalle]);
    exit;
}

$result = json_decode($response, true);
$raw = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
$raw = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($raw)));

$comando = json_decode($raw, true);
if (!is_array($comando)) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo interpretar la respuesta', 'raw' => $raw]);
    exit;
}

// Normalizar el comando
$accion = $comando['accion'] ?? 'desconocido';
if (!in_array($accion, ['agregar', 'total', 'cliente', 'desconocido'], true)) {
    $accion = 'desconocido';
}
$cantidad = isset($comando['cantidad']) ? (int)$comando['cantidad'] : 1;
if ($cantidad < 1) {
    $cantidad = 1;
}
$precio = isset($comando['precio']) && $comando['precio'] !== null && $comando['precio'] !== ''
    ? round((float)$comando['precio'], 0) : null;

$producto = trim((string)($comando['producto'] ?? ''));
$codProducto = trim((string)($comando['codigo'] ?? ''));
$clienteNom = trim((string)($comando['cliente'] ?? ''));
$clienteCod = trim((string)($comando['cliente_codigo'] ?? ''));

// Sin producto no se agrega, sin cliente no se asigna
if ($accion === 'agregar' && $codProducto === '' && $producto === '') {
    $accion = 'desconocido';
}
if ($accion === 'cliente' && $clienteCod === '' && $clienteNom === '') {
    $accion = 'desconocido';
}

$limpio = [
    'accion' => $accion,
    'codigo' => $codProducto,
    'producto' => $producto,
    'cantidad' => $cantidad,
    'precio' => $precio,
    'cliente' => $clienteNom,
    'cliente_codigo' => $clienteCod,
];

echo json_encode([
    'ok' => true,
    'comando' => $limpio,
    'texto' => trim((string)($comando['texto'] ?? '')),
], JSON_UNESCAPED_UNICODE);

$conn->close();
?>
