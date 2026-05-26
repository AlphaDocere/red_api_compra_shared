<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

/*
|--------------------------------------------------------------------------
| EVITAR TIMEOUTS
|--------------------------------------------------------------------------
*/

set_time_limit(60);
ini_set('memory_limit', '512M');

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
| CONFIG API
|--------------------------------------------------------------------------
*/

$BASE_URL = 'https://api2.mercadopublico.cl';

/*
|--------------------------------------------------------------------------
| INPUTS
|--------------------------------------------------------------------------
*/

$publicadoDesde = $_GET['desde']
    ?? date('Y-m-d\T00:00');

$publicadoHasta = $_GET['hasta']
    ?? date('Y-m-d\T23:59');

$tamanoPagina = (int)($_GET['tamano'] ?? 5);

$maxPaginas = (int)($_GET['max_paginas'] ?? 2);

$mostrarDebug = isset($_GET['debug']);

/*
|--------------------------------------------------------------------------
| CONVERTIR FECHAS PARA API
|--------------------------------------------------------------------------
| datetime-local:
| 2026-05-26T14:30
|
| API:
| 2026-05-26T14:30:00Z
|--------------------------------------------------------------------------
*/

$desdeApi = date(
    'Y-m-d\TH:i:s\Z',
    strtotime($publicadoDesde)
);

$hastaApi = date(
    'Y-m-d\TH:i:s\Z',
    strtotime($publicadoHasta)
);

/*
|--------------------------------------------------------------------------
| VARIABLES
|--------------------------------------------------------------------------
*/

$numeroPagina = 1;

$logs = [];

$itemsResumen = [];

$errorMsg = null;

$totalDescargado = 0;

$ultimaRespuestaRaw = '';

/*
|--------------------------------------------------------------------------
| LOOP PAGINACIÓN CONTROLADA
|--------------------------------------------------------------------------
*/

while (true) {

    $query = http_build_query([
        'publicado_desde' => $desdeApi,
        'publicado_hasta' => $hastaApi,
        'tamano_pagina' => $tamanoPagina,
        'numero_pagina' => $numeroPagina
    ]);

    $url = "{$BASE_URL}/v2/compra-agil?{$query}";

    /*
    |--------------------------------------------------------------------------
    | CURL
    |--------------------------------------------------------------------------
    */

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            "ticket: {$ticket}",
            "Accept: application/json"
        ],
        CURLOPT_USERAGENT => 'Mozilla/5.0'
    ]);

    $response = curl_exec($ch);

    $ultimaRespuestaRaw = $response;

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    $curlError = curl_error($ch);

    curl_close($ch);

    /*
    |--------------------------------------------------------------------------
    | ERROR CURL
    |--------------------------------------------------------------------------
    */

    if ($curlError) {

        $errorMsg = "cURL Error: {$curlError}";
        break;

    }

    /*
    |--------------------------------------------------------------------------
    | ERROR HTTP
    |--------------------------------------------------------------------------
    */

    if ($httpCode !== 200) {

        $errorMsg = "HTTP Error: {$httpCode}";
        break;

    }

    /*
    |--------------------------------------------------------------------------
    | JSON
    |--------------------------------------------------------------------------
    */

    $json = json_decode($response, true);

    if (!$json) {

        $errorMsg = "No se pudo parsear JSON.";
        break;

    }

    /*
    |--------------------------------------------------------------------------
    | PAYLOAD
    |--------------------------------------------------------------------------
    */

    $payload = $json['payload'] ?? null;

    if (!$payload) {

        $errorMsg = "No existe payload.";
        break;

    }

    $items = $payload['items'] ?? [];

    $paginacion = $payload['paginacion'] ?? [];

    /*
    |--------------------------------------------------------------------------
    | CONTADOR
    |--------------------------------------------------------------------------
    */

    $totalDescargado += count($items);

    /*
    |--------------------------------------------------------------------------
    | RESUMEN ITEMS
    |--------------------------------------------------------------------------
    */

    foreach ($items as $item) {

        /*
        |--------------------------------------------------------------------------
        | ESTADO
        |--------------------------------------------------------------------------
        */

        $estadoTexto = 'N/A';

        if (isset($item['estado'])) {

            if (is_array($item['estado'])) {

                $estadoTexto =
                    $item['estado']['glosa']
                    ?? $item['estado']['codigo']
                    ?? json_encode($item['estado']);

            } else {

                $estadoTexto = $item['estado'];

            }

        }

        /*
        |--------------------------------------------------------------------------
        | GUARDAR RESUMEN
        |--------------------------------------------------------------------------
        */

        $itemsResumen[] = [
            'codigo' => $item['codigo'] ?? 'N/A',
            'nombre' => $item['nombre'] ?? 'Sin nombre',
            'estado' => $estadoTexto,
            'raw' => $item
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | LOG
    |--------------------------------------------------------------------------
    */

    $logs[] = [
        'pagina' => $paginacion['numero_pagina'] ?? $numeroPagina,
        'total_paginas' => $paginacion['total_paginas'] ?? '?',
        'items_en_pagina' => count($items)
    ];

    /*
    |--------------------------------------------------------------------------
    | FIN API
    |--------------------------------------------------------------------------
    */

    if (
        ($paginacion['numero_pagina'] ?? 1)
        >=
        ($paginacion['total_paginas'] ?? 1)
    ) {
        break;
    }

    /*
    |--------------------------------------------------------------------------
    | LIMITE LOCAL
    |--------------------------------------------------------------------------
    */

    if ($numeroPagina >= $maxPaginas) {

        $logs[] = [
            'pagina' => 'STOP',
            'total_paginas' => '-',
            'items_en_pagina' => "Límite local alcanzado ({$maxPaginas})"
        ];

        break;
    }

    $numeroPagina++;

}

/*
|--------------------------------------------------------------------------
| RAW PREVIEW
|--------------------------------------------------------------------------
*/

$rawPreview = substr($ultimaRespuestaRaw ?? '', 0, 5000);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>POC Compra Ágil Paginación</title>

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
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:16px;
}

.card{
    background:#111827;
    border:1px solid #374151;
    border-radius:12px;
    padding:18px;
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

.ok{
    color:#22c55e;
}

.error{
    color:#ef4444;
}

pre{
    background:#111827;
    color:#cbd5e1;
    padding:20px;
    border-radius:12px;
    overflow:auto;
    white-space:pre-wrap;
}

small{
    color:#94a3b8;
}

a{
    color:#38bdf8;
}

label{
    display:block;
    margin-bottom:8px;
    color:#cbd5e1;
}

</style>

</head>

<body>

<div class="container">

<h1 class="ok">
🚀 POC Compra Ágil · Paginación Controlada
</h1>

<!-- FORM -->

<div class="box">

<form method="GET">

<div class="grid">

<div>

<label>Publicado desde</label>

<input
    type="datetime-local"
    name="desde"
    value="<?= htmlspecialchars($publicadoDesde) ?>"
>

</div>

<div>

<label>Publicado hasta</label>

<input
    type="datetime-local"
    name="hasta"
    value="<?= htmlspecialchars($publicadoHasta) ?>"
>

</div>

<div>

<label>Tamaño página</label>

<input
    type="number"
    name="tamano"
    value="<?= htmlspecialchars($tamanoPagina) ?>"
>

</div>

<div>

<label>Máx páginas</label>

<input
    type="number"
    name="max_paginas"
    value="<?= htmlspecialchars($maxPaginas) ?>"
>

</div>

</div>

<label style="display:block;margin-top:20px;">

<input
    type="checkbox"
    name="debug"
    value="1"
    <?= $mostrarDebug ? 'checked' : '' ?>
>

Mostrar RAW Item Debug

</label>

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

<!-- RESUMEN -->

<div class="box">

<h2>📦 Resumen</h2>

<p>
<strong>Total descargado:</strong>
<?= $totalDescargado ?>
</p>

<p>
<strong>Páginas procesadas:</strong>
<?= count($logs) ?>
</p>

</div>

<!-- LOGS -->

<div class="box">

<h2>📄 Logs de Paginación</h2>

<div class="grid">

<?php foreach ($logs as $log): ?>

<div class="card">

<p>
<strong>Página:</strong>
<?= htmlspecialchars((string)$log['pagina']) ?>
</p>

<p>
<strong>Total páginas:</strong>
<?= htmlspecialchars((string)$log['total_paginas']) ?>
</p>

<p>
<strong>Items:</strong>
<?= htmlspecialchars((string)$log['items_en_pagina']) ?>
</p>

</div>

<?php endforeach; ?>

</div>

</div>

<!-- ITEMS -->

<div class="box">

<h2>🧠 Compras Ágiles Descargadas</h2>

<div class="grid">

<?php foreach ($itemsResumen as $item): ?>

<div class="card">

<p>
<strong>Código:</strong><br>
<?= htmlspecialchars((string)$item['codigo']) ?>
</p>

<br>

<p>
<strong>Nombre:</strong><br>
<?= htmlspecialchars((string)$item['nombre']) ?>
</p>

<br>

<p>
<strong>Estado:</strong><br>
<?= htmlspecialchars((string)$item['estado']) ?>
</p>

<br>

<p>
<a
href="https://buscador.mercadopublico.cl/ficha?code=<?= urlencode($item['codigo']) ?>"
target="_blank"
>
Ver ficha pública
</a>
</p>

<?php if ($mostrarDebug): ?>

<hr style="margin:20px 0;border-color:#374151;">

<pre><?= htmlspecialchars(
    json_encode(
        $item['raw'],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    )
) ?></pre>

<?php endif; ?>

</div>

<?php endforeach; ?>

</div>

</div>

<!-- RAW -->

<div class="box">

<h2>🔬 Preview RAW Response</h2>

<pre><?= htmlspecialchars($rawPreview) ?></pre>

</div>

</div>

</body>
</html>