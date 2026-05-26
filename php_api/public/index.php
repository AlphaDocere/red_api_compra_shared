<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';

// Código de prueba
$codigo = '1195-39-COT26';

// Endpoint oficial beta
$url = "https://api2.mercadopublico.cl/v2/compra-agil/{$codigo}";

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER => [
        "ticket: {$ticket}",
        "Accept: application/json"
    ],
    CURLOPT_USERAGENT => 'Mozilla/5.0'
]);

$response = curl_exec($ch);

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

$curlError = curl_error($ch);

curl_close($ch);

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Test Compra Ágil API V2</title>

<style>
body{
    background:#0f172a;
    color:white;
    font-family:Arial;
    padding:40px;
}
pre{
    background:#111827;
    padding:20px;
    border-radius:12px;
    overflow:auto;
    white-space:pre-wrap;
}
.box{
    background:#1e293b;
    padding:20px;
    border-radius:12px;
    margin-bottom:20px;
}
.ok{
    color:#22c55e;
}
.error{
    color:#ef4444;
}
</style>

</head>
<body>

<h1>🚀 Test Compra Ágil API V2</h1>

<div class="box">

<p>
<strong>Código:</strong>
<?= htmlspecialchars($codigo) ?>
</p>

<p>
<strong>Endpoint:</strong><br>
<?= htmlspecialchars($url) ?>
</p>

<p>
<strong>HTTP Status:</strong>

<span class="<?= ($httpCode === 200) ? 'ok' : 'error' ?>">
<?= $httpCode ?>
</span>

</p>

<?php if($curlError): ?>

<p class="error">
<?= htmlspecialchars($curlError) ?>
</p>

<?php endif; ?>

</div>

<div class="box">

<h2>📦 RAW RESPONSE</h2>

<pre><?= htmlspecialchars($response) ?></pre>

</div>

<?php

$json = json_decode($response, true);

if ($json):

?>

<div class="box">

<h2>🧠 JSON PARSEADO</h2>

<pre><?= htmlspecialchars(
    json_encode(
        $json,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    )
) ?></pre>

</div>

<?php endif; ?>

</body>
</html>