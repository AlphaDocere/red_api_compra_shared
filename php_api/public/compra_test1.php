<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';
$dataDir = __DIR__ . '/../data';
$cacheFile = $dataDir . '/agil_snapshot.json';

if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);

$data = null;
$errorMsg = null;

// Función para consultar API
function obtenerDeApi($ticket) {
    $url = "https://api.mercadopublico.cl/servicios/v1/publico/ordenesdecompra.json?ticket={$ticket}";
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

// Lógica de carga (Caché vs API)
if (isset($_GET['force']) || !file_exists($cacheFile)) {
    $json = obtenerDeApi($ticket);
    if ($json) {
        file_put_contents($cacheFile, $json);
        $data = json_decode($json, true);
    } else {
        $errorMsg = "No se pudo conectar con la API o el ticket es inválido.";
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
    <title>Monitor Compra Ágil</title>
</head>
<body class="bg-slate-900 text-white p-8">
    <div class="max-w-4xl mx-auto">
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-yellow-500">🚀 Monitor de Compra Ágil</h1>
            <a href="?force=1" class="bg-blue-600 hover:bg-blue-500 px-4 py-2 rounded transition">Actualizar Datos</a>
        </header>

        <?php if ($errorMsg): ?>
            <div class="bg-red-900 border border-red-700 p-4 rounded mb-6 text-red-200"><?= $errorMsg ?></div>
        <?php endif; ?>

        <?php if ($data && isset($data['Listado']) && count($data['Listado']) > 0): ?>
            <div class="space-y-4">
                <?php foreach ($data['Listado'] as $item): ?>
                    <div class="bg-slate-800 p-6 rounded-lg border-l-4 border-emerald-500 shadow-lg">
                        <h2 class="text-lg font-semibold text-white"><?= htmlspecialchars($item['Nombre'] ?? 'Sin descripción') ?></h2>
                        <div class="mt-2 text-sm text-slate-400">
                            <p>Código: <span class="font-mono text-emerald-400"><?= $item['CodigoExterno'] ?? 'N/A' ?></span></p>
                            <p>Estado: <?= $item['Estado'] ?? 'N/A' ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-20 bg-slate-800 rounded-lg">
                <p class="text-slate-400">No se encontraron órdenes de compra en este momento.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>