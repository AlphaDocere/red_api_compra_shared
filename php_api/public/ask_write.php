<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuraciones
$dataDir = __DIR__ . '/../data/';
if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);

$fechaSeleccionada = $_GET['fecha'] ?? date('dmY');
$modo = $_GET['modo'] ?? 'cache'; // 'cache' o 'api'
$archivoLocal = $dataDir . "licitaciones_{$fechaSeleccionada}.json";

$data = null;

// 1. ¿Usar caché o forzar API?
if ($modo === 'cache' && file_exists($archivoLocal)) {
    $data = json_decode(file_get_contents($archivoLocal), true);
} else {
    // LLamada a la API
    require_once __DIR__ . '/../src/EnvLoader.php';
    EnvLoader::load(__DIR__ . '/../.env');
    $ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';

    $url = "https://api.mercadopublico.cl/servicios/v1/publico/licitaciones.json?fecha={$fechaSeleccionada}&ticket={$ticket}";
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);
    
    // Guardar en local si la respuesta es válida
    if ($data && isset($data['Listado'])) {
        file_put_contents($archivoLocal, $response);
    }
}
?>

<!DOCTYPE html>
<html class="dark">
<head><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-900 text-white p-8">
    <div class="bg-slate-800 p-6 rounded-lg mb-8">
        <form method="GET" class="flex gap-4 items-center">
            <input type="text" name="fecha" value="<?= $fechaSeleccionada ?>" class="bg-slate-700 p-2 rounded" placeholder="ddmmaaaa">
            <select name="modo" class="bg-slate-700 p-2 rounded">
                <option value="cache">Usar Historico (Local)</option>
                <option value="api">Consultar API (Nueva)</option>
            </select>
            <button type="submit" class="bg-blue-600 px-4 py-2 rounded">Cargar Datos</button>
        </form>
    </div>

    <?php if ($data && isset($data['Listado'])): ?>
        <p class="text-sm text-green-400 mb-4">Mostrando <?= $data['Cantidad'] ?> licitaciones. Fuente: <?= $modo ?></p>
        <div class="grid gap-4">
            <?php foreach ($data['Listado'] as $i): ?>
                <div class="bg-slate-800 p-4 border-l-4 border-emerald-500">
                    <h3 class="font-bold"><?= $i['Nombre'] ?></h3>
                    <code class="text-xs text-blue-300"><?= $i['CodigoExterno'] ?></code>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</body>
</html>