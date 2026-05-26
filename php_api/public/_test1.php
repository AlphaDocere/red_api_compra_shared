<?php
// 1. Mostrar errores para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 2. Cargar el entorno
require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? null;

if (!$ticket) {
    die("Error: TICKET_API_MERCADO_PUBLICO no configurado en el archivo .env");
}

// 3. Preparar la URL (Ejemplo con fecha de hoy)
$fecha = date('dmY'); 

//$url = "https://api.mercadopublico.cl/servicios/v1/publico/licitaciones.json?fecha={$fecha}&ticket={$ticket}";

// 4. Petición cURL robusta
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// Algunos servidores de ChileCompra requieren un User-Agent
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');

//Solo para LOCAL
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);//Solo para LOCAL
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);//Solo para LOCAL
//SOLO PARA LOCAL 


$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

// 5. Mostrar resultados
if ($error) {
    echo "Error de cURL: " . $error;
} elseif ($httpCode !== 200) {
    echo "La API respondió con código HTTP {$httpCode}.<br>Respuesta: " . htmlspecialchars($response);
} else {
    // Si todo va bien, le decimos al navegador que es JSON y lo imprimimos
    header('Content-Type: application/json');
    echo $response;
}