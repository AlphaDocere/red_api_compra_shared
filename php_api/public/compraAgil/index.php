<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

/*
|--------------------------------------------------------------------------
| VALIDAR RUTAS
|--------------------------------------------------------------------------
*/

$basePath = __DIR__ . '/../../';

$envLoaderPath = $basePath . 'src/EnvLoader.php';
$envPath = $basePath . '.env';

if (!file_exists($envLoaderPath)) {
    die(
        "<h1 style='color:red'>❌ No existe EnvLoader.php</h1>
        <p>Ruta buscada:</p>
        <pre>{$envLoaderPath}</pre>"
    );
}

if (!file_exists($envPath)) {
    die(
        "<h1 style='color:red'>❌ No existe .env</h1>
        <p>Ruta buscada:</p>
        <pre>{$envPath}</pre>"
    );
}

/*
|--------------------------------------------------------------------------
| LOAD ENV
|--------------------------------------------------------------------------
*/

require_once $envLoaderPath;

EnvLoader::load($envPath);

/*
|--------------------------------------------------------------------------
| CONFIG
|--------------------------------------------------------------------------
*/

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';

if (empty($ticket)) {
    die(
        "<h1 style='color:red'>❌ No existe TICKET_API_MERCADO_PUBLICO en .env</h1>"
    );
}

/*
|--------------------------------------------------------------------------
| INPUT
|--------------------------------------------------------------------------
*/

$codigo = $_GET['codigo'] ?? '1195-39-COT26';

$codigo = trim($codigo);

/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
*/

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

/*
|--------------------------------------------------------------------------
| JSON
|--------------------------------------------------------------------------
*/

$json = json_decode($response, true);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>POC Compra Ágil API V2</title>

<style>

body{
    background:#0f172a;
    color:white;
    font-family:Arial,sans-serif;
    padding:40px;
}

.container{
    max-width:1200px;
    margin:auto;
}

.box{
    background:#1e293b;
    border:1px solid #334155;
    border-radius:14px;
    padding:24px;
    margin-bottom:24px;
}

input{
    width:100%;
    padding:14px;
    border:none;
    border-radius:10px;
    background:#111827;
    color:white;
    font-size:16px;
}

button{
    margin-top:14px;
    padding:14px 20px;
    border:none;
    border-radius:10px;
    background:#22c55e;
    color:white;
    font-weight:bold;
    cursor:pointer;
}

button:hover{
    background:#16a34a;
}

pre{
    background:#111827;
    color:#cbd5e1;
    padding:20px;
    border-radius:12px;
    overflow:auto;
    white-space:pre-wrap;
}

.ok{
    color:#22c55e;
    font-weight:bold;
}

.error{
    color:#ef4444;
    font-weight:bold;
}

.label{
    color:#94a3b8;
    margin-bottom:8px;
    display:block;
}

a{
    color:#38bdf8;
}

small{
    color:#64748b;
}

</style>

</head>

<body>

<div class="container">

<h1 style="color:#22c55e;">
🚀 POC Compra Ágil API V2
</h1>

<!-- FORM -->

<div class="box">

<form method="GET">

<label class="label">
Código Compra Ágil
</label>

<input
    type="text"
    name="codigo"
    value="<?= htmlspecialchars($codigo) ?>"
    placeholder="Ej: 1195-39-COT26"
/>

<button type="submit">
Consultar API
</button>

</form>

</div>

<!-- INFO -->

<div class="box">

<h2>📡 Request</h2>

<p>
<strong>Código:</strong>
<?= htmlspecialchars($codigo) ?>
</p>

<br>

<p>
<strong>Endpoint:</strong><br>
<small><?= htmlspecialchars($url) ?></small>
</p>

<br>

<p>
<strong>Status HTTP:</strong>

<span class="<?= ($httpCode === 200) ? 'ok' : 'error' ?>">
<?= $httpCode ?>
</span>

</p>

<?php if ($curlError): ?>

<br>

<p class="error">
<?= htmlspecialchars($curlError) ?>
</p>

<?php endif; ?>

<br>

<p>
<a
href="https://buscador.mercadopublico.cl/ficha?code=<?= urlencode($codigo) ?>"
target="_blank"
>
🔗 Abrir ficha pública
</a>
</p>

</div>

<!-- RAW RESPONSE -->

<div class="box">

<h2>📦 RAW RESPONSE</h2>

<pre><?= htmlspecialchars($response) ?></pre>

</div>

<!-- JSON -->

<?php if ($json): ?>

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

</div>

</body>
</html>