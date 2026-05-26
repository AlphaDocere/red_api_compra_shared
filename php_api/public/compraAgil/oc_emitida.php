<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

set_time_limit(120);

/*
|--------------------------------------------------------------------------
| LOAD ENV
|--------------------------------------------------------------------------
*/

$basePath = __DIR__ . '/../../';

require_once $basePath . 'src/EnvLoader.php';

EnvLoader::load($basePath . '.env');

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';

if (!$ticket) {
    die('❌ No existe TICKET_API_MERCADO_PUBLICO en .env');
}

/*
|--------------------------------------------------------------------------
| CONFIG
|--------------------------------------------------------------------------
*/

$BASE_URL = 'https://api2.mercadopublico.cl';

$tamanoPagina = (int)($_GET['tamano'] ?? 20);

/*
|--------------------------------------------------------------------------
| CURL HELPER
|--------------------------------------------------------------------------
*/

function apiGet($url, $ticket)
{
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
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

    return [
        'response' => $response,
        'http' => $httpCode,
        'error' => $curlError
    ];
}

/*
|--------------------------------------------------------------------------
| CONSULTA SIN FILTRO
|--------------------------------------------------------------------------
*/

$query = http_build_query([
    'tamano_pagina' => $tamanoPagina,
    'numero_pagina' => 1
]);

$url = "{$BASE_URL}/v2/compra-agil?{$query}";

$api = apiGet($url, $ticket);

$errorMsg = null;

$items = [];

$estadosDetectados = [];

/*
|--------------------------------------------------------------------------
| VALIDACIONES
|--------------------------------------------------------------------------
*/

if ($api['error']) {

    $errorMsg = "cURL Error: " . $api['error'];

} elseif ($api['http'] !== 200) {

    $errorMsg = "HTTP Error: " . $api['http'];

} else {

    $json = json_decode($api['response'], true);

    if (!$json) {

        $errorMsg = "No se pudo parsear JSON.";

    } else {

        $payload = $json['payload'] ?? [];

        $items = $payload['items'] ?? [];

        /*
        |--------------------------------------------------------------------------
        | DETECTAR ESTADOS REALES
        |--------------------------------------------------------------------------
        */

        foreach ($items as $item) {

            $estado = $item['estado'] ?? [];

            $codigoEstado =
                $estado['codigo']
                ?? 'sin_codigo';

            $glosaEstado =
                $estado['glosa']
                ?? 'Sin glosa';

            $estadosDetectados[$codigoEstado] = [
                'codigo' => $codigoEstado,
                'glosa' => $glosaEstado
            ];

        }

    }

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Detector Estados Compra Ágil</title>

<style>

body{
    background:#0f172a;
    color:white;
    font-family:Arial,sans-serif;
    padding:40px;
}

.container{
    max-width:1400px;
    margin:auto;
}

.box{
    background:#1e293b;
    border:1px solid #334155;
    border-radius:14px;
    padding:24px;
    margin-bottom:24px;
}

.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(300px,1fr));
    gap:16px;
}

.card{
    background:#111827;
    border:1px solid #374151;
    border-radius:12px;
    padding:18px;
}

.ok{
    color:#22c55e;
}

.error{
    color:#ef4444;
}

pre{
    background:#111827;
    padding:20px;
    border-radius:12px;
    overflow:auto;
    white-space:pre-wrap;
}

input{
    width:100%;
    margin-top:8px;
    padding:12px;
    border:none;
    border-radius:10px;
    background:#111827;
    color:white;
}

button{
    margin-top:20px;
    background:#22c55e;
    color:white;
    border:none;
    padding:14px 20px;
    border-radius:10px;
    cursor:pointer;
    font-weight:bold;
}

button:hover{
    background:#16a34a;
}

</style>

</head>

<body>

<div class="container">

<h1 class="ok">
🧠 Detector de Estados · Compra Ágil API v2
</h1>

<!-- FORM -->

<div class="box">

<form method="GET">

<label>Tamaño página</label>

<input
    type="number"
    name="tamano"
    value="<?= htmlspecialchars((string)$tamanoPagina) ?>"
>

<button type="submit">
Consultar API
</button>

</form>

</div>

<!-- ERROR -->

<?php if ($errorMsg): ?>

<div class="box error">

<h2>❌ Error</h2>

<p><?= htmlspecialchars($errorMsg) ?></p>

</div>

<?php endif; ?>

<!-- ESTADOS -->

<div class="box">

<h2>📦 Estados Detectados</h2>

<div class="grid">

<?php foreach ($estadosDetectados as $estado): ?>

<div class="card">

<p>
<strong>Código:</strong><br>
<?= htmlspecialchars($estado['codigo']) ?>
</p>

<br>

<p>
<strong>Glosa:</strong><br>
<?= htmlspecialchars($estado['glosa']) ?>
</p>

</div>

<?php endforeach; ?>

</div>

</div>

<!-- ITEMS -->

<div class="box">

<h2>🧾 Items Descargados</h2>

<div class="grid">

<?php foreach ($items as $item): ?>

<div class="card">

<p>
<strong>Código:</strong><br>
<?= htmlspecialchars($item['codigo'] ?? 'N/A') ?>
</p>

<br>

<p>
<strong>Nombre:</strong><br>
<?= htmlspecialchars($item['nombre'] ?? 'Sin nombre') ?>
</p>

<br>

<p>
<strong>Estado:</strong><br>

<?php

$estadoTexto =
    $item['estado']['glosa']
    ?? json_encode($item['estado']);

echo htmlspecialchars($estadoTexto);

?>

</p>

</div>

<?php endforeach; ?>

</div>

</div>

<!-- RAW -->

<div class="box">

<h2>🔬 RAW Response</h2>

<pre><?= htmlspecialchars($api['response'] ?? '') ?></pre>

</div>

</div>

</body>
</html>