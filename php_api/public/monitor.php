<?php
// monitor.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';
$tipo = $_GET['tipo'] ?? 'licitaciones'; // 'licitaciones' o 'ordenes'
$fecha = $_GET['fecha'] ?? date('dmY');
$dataDir = __DIR__ . '/../data/' . $tipo;

if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);
$cacheFile = $dataDir . "/data_{$fecha}.json";

// Lógica de ruteo de endpoints
$endpoints = [
    'licitaciones' => "https://api.mercadopublico.cl/servicios/v1/publico/licitaciones.json?fecha={$fecha}&ticket={$ticket}",
    'ordenes'      => "https://api.mercadopublico.cl/servicios/v1/publico/ordenesdecompra.json?fecha={$fecha}&ticket={$ticket}"
];

$data = null;
$error = null;

if (isset($_GET['action']) && $_GET['action'] === 'fetch') {
    $ch = curl_init($endpoints[$tipo]);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $response = curl_exec($ch);
    curl_close($ch);
    file_put_contents($cacheFile, $response);
    $data = json_decode($response, true);
} elseif (file_exists($cacheFile)) {
    $data = json_decode(file_get_contents($cacheFile), true);
}
?>

<!DOCTYPE html>
<html class="dark">
<head><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-900 text-white p-8">
    <div class="max-w-4xl mx-auto">
        <form method="GET" class="bg-slate-800 p-6 rounded-lg mb-6 flex gap-4">
            <select name="tipo" class="bg-slate-700 p-2 rounded">
                <option value="licitaciones" <?= $tipo == 'licitaciones' ? 'selected' : '' ?>>Licitaciones</option>
                <option value="ordenes" <?= $tipo == 'ordenes' ? 'selected' : '' ?>>Órdenes de Compra</option>
            </select>
            <input type="text" name="fecha" value="<?= $fecha ?>" class="bg-slate-700 p-2 rounded w-32" placeholder="ddmmaaaa">
            <button name="action" value="fetch" class="bg-blue-600 px-4 py-2 rounded">Consultar API</button>
            <button name="action" value="load" class="bg-emerald-700 px-4 py-2 rounded">Ver Caché</button>
        </form>

        <?php if ($data && isset($data['Listado'])): ?>
            <h2 class="text-xl mb-4 text-yellow-500">Resultados: <?= count($data['Listado']) ?></h2>
            <div class="grid gap-2">
                <?php foreach ($data['Listado'] as $item): ?>
                    <div class="bg-slate-800 p-3 rounded text-sm border-l-4 border-blue-500">
                        <p class="font-bold"><?= $item['Nombre'] ?? 'Sin nombre' ?></p>
                        <span class="text-xs text-slate-400"><?= $item['CodigoExterno'] ?? $item['Codigo'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>