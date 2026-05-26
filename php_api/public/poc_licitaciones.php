<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';

$dataDir = __DIR__ . '/../data';
$cacheFile = $dataDir . '/licitaciones_hoy.json';

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$errorMsg = null;
$data = null;

// Fecha formato ddmmyyyy
$fecha = date('dmY');

function obtenerLicitaciones($ticket, $fecha) {
    $url = "https://api.mercadopublico.cl/servicios/v1/publico/licitaciones.json?ticket={$ticket}";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0'
    ]);

    $response = curl_exec($ch);

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    return ($httpCode === 200) ? $response : null;
}

// Forzar refresh
if (isset($_GET['force']) || !file_exists($cacheFile)) {

    $json = obtenerLicitaciones($ticket, $fecha);

    if ($json) {

        file_put_contents($cacheFile, $json);

        $data = json_decode($json, true);

    } else {

        $errorMsg = "Error consultando API.";

    }

} else {

    $data = json_decode(file_get_contents($cacheFile), true);

}
?>

<!DOCTYPE html>
<html lang="es" class="dark">
<head>
<meta charset="UTF-8">
<script src="https://cdn.tailwindcss.com"></script>
<title>POC Licitaciones</title>
</head>

<body class="bg-slate-900 text-white p-8">

<div class="max-w-5xl mx-auto">

<header class="flex justify-between items-center mb-8">

<h1 class="text-3xl font-bold text-cyan-400">
📡 Licitaciones del Día
</h1>

<a href="?force=1"
class="bg-cyan-600 hover:bg-cyan-500 px-4 py-2 rounded">
Actualizar
</a>

</header>

<?php if($errorMsg): ?>

<div class="bg-red-900 p-4 rounded">
<?= $errorMsg ?>
</div>

<?php endif; ?>

<?php if($data && isset($data['Listado'])): ?>

<div class="space-y-4">

<?php foreach($data['Listado'] as $item): ?>

<div class="bg-slate-800 rounded p-5 border-l-4 border-cyan-500">

<h2 class="text-lg font-bold">
<?= htmlspecialchars($item['Nombre'] ?? 'Sin nombre') ?>
</h2>

<div class="mt-3 text-sm text-slate-400 space-y-1">

<p>
Código:
<span class="text-cyan-400 font-mono">
<?= $item['CodigoExterno'] ?? 'N/A' ?>
</span>
</p>

<p>
Estado:
<?= $item['CodigoEstado'] ?? 'N/A' ?>
</p>

<p>
Cierre:
<?= $item['FechaCierre'] ?? 'N/A' ?>
</p>

<p>
Organismo:
<?= $item['NombreOrganismo'] ?? 'N/A' ?>
</p>

</div>

</div>

<?php endforeach; ?>

</div>

<?php else: ?>

<div class="bg-slate-800 rounded p-10 text-center text-slate-400">
No hay resultados.
</div>

<?php endif; ?>

</div>

</body>
</html>