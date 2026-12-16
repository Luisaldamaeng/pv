<?php
/**
 * Script de Diagnóstico para Pruebas Multimodelo de Google Gemini API
 * 
 * Este archivo recorre una lista de diferentes modelos de la API de Gemini,
 * realiza una consulta básica de saludo ("hi") a cada uno mediante cURL y devuelve
 * un informe detallado en formato JSON con los códigos de estado HTTP y respuestas.
 * 
 * Útil para:
 * - Verificar la validez y cuotas de la API Key configurada en config.php.
 * - Comprobar qué modelos están disponibles y activos en tu cuenta de Google AI Studio.
 * - Medir tiempos de respuesta básicos y compatibilidad de endpoints.
 * 
 * @package    Sistema de Control Almacén (PV)
 * @subpackage Diagnósticos / IA
 * @author     Antigravity AI
 * @version    1.0.0
 */

require_once '../backend/config.php';

// Listado de modelos de la familia Gemini a evaluar diagnósticamente
$models = [
    'gemini-1.5-flash',
    'gemini-flash-latest',
    'gemini-1.5-flash-002',
    'gemini-pro',
    'gemini-pro-latest',
    'gemini-2.0-flash-lite'
];

// Almacén para recopilar los resultados individuales de cada modelo
$results = [];

// Recorrido secuencial de los modelos para realizar las peticiones HTTP
foreach ($models as $model) {
    // URL del endpoint específico para el modelo, adjuntando la API Key definida globalmente
    $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . GEMINI_API_KEY;
    
    // Carga útil de prueba (Un prompt muy corto "hi" para validar conectividad y latencia)
    $data = ["contents" => [["parts" => [["text" => "hi"]]]]];

    // Inicialización de la sesión cURL para la petición
    $ch = curl_init($apiUrl);
    
    // Configuración de los parámetros cURL para enviar una petición POST JSON segura
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Retornar la respuesta como string en lugar de imprimirla directamente
    curl_setopt($ch, CURLOPT_POST, true);           // Definir el método HTTP como POST
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data)); // Adjuntar los datos estructurados en formato JSON
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']); // Cabecera de tipo de contenido JSON

    // Ejecución de la petición a los servidores de Google
    $response = curl_exec($ch);
    
    // Captura del código de respuesta HTTP (ej: 200 = Éxito, 400 = Error de sintaxis, 403 = Clave inválida/bloqueada)
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // Cierre de la sesión de cURL para liberar memoria y recursos
    curl_close($ch);

    // Registro del código de estado y decodificación de la respuesta JSON para el informe final
    $results[$model] = [
        'http_code' => $httpCode,
        'response' => json_decode($response, true)
    ];
}

// Declaración del tipo de contenido en las cabeceras HTTP de respuesta para que el cliente lo interprete como JSON
header('Content-Type: application/json');

// Impresión en pantalla del JSON estructurado y formateado de forma legible
echo json_encode($results, JSON_PRETTY_PRINT);
?>