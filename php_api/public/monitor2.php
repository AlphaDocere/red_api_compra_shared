<?php
// monitor.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';
$tipo = $_GET['tipo'] ?? 'licitaciones';
$fecha = $_GET['fecha'] ?? date('dmY');
$busqueda = $_GET['q'] ?? '';
$dataDir = __DIR__ . '/../data/' . $tipo;

if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);
$cacheFile = $dataDir . "/data_{$fecha}.json";

$endpoints = [
    'licitaciones' => "https://api.mercadopublico.cl/servicios/v1/publico/licitaciones.json?fecha={$fecha}&ticket={$ticket}",
    'ordenes'      => "https://api.mercadopublico.cl/servicios/v1/publico/ordenesdecompra.json?fecha={$fecha}&ticket={$ticket}"
];

$data = null;
$resultadosFiltrados = [];

// 1. Carga de Datos (API o Caché)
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

// 2. Filtrado eficiente en Servidor
if ($data && isset($data['Listado'])) {
    $lista = $data['Listado'];
    if ($busqueda !== '') {
        $resultadosFiltrados = array_filter($lista, function($item) use ($busqueda) {
            $texto = strtolower(($item['Nombre'] ?? '') . ' ' . ($item['CodigoExterno'] ?? $item['Codigo'] ?? ''));
            return strpos($texto, strtolower($busqueda)) !== false;
        });
    } else {
        $resultadosFiltrados = $lista;
    }
}

// 3. Paginación visual (Limitamos a 50 para no colapsar el DOM)
$totalResultados = count($resultadosFiltrados);
$mostrar = array_slice($resultadosFiltrados, 0, 50);
?>

<!DOCTYPE html>
<html class="dark">
<head><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-900 text-white p-8">
    <div class="max-w-4xl mx-auto">
        <header class="mb-8">
            <h1 class="text-2xl font-bold text-yellow-500 mb-4">Monitor de Datos</h1>
            <form method="GET" class="bg-slate-800 p-6 rounded-lg grid grid-cols-1 md:grid-cols-4 gap-4">
                <select name="tipo" class="bg-slate-700 p-2 rounded">
                    <option value="licitaciones" <?= $tipo == 'licitaciones' ? 'selected' : '' ?>>Licitaciones</option>
                    <option value="ordenes" <?= $tipo == 'ordenes' ? 'selected' : '' ?>>Órdenes de Compra</option>
                </select>
                <input type="text" name="fecha" value="<?= $fecha ?>" class="bg-slate-700 p-2 rounded" placeholder="ddmmaaaa">
                <div class="col-span-2 flex gap-2">
                    <button name="action" value="fetch" class="bg-blue-600 px-4 py-2 rounded w-full">Actualizar API</button>
                    <button name="action" value="load" class="bg-emerald-700 px-4 py-2 rounded w-full">Ver Caché</button>
                </div>
            </form>
        </header>

        <form method="GET" class="mb-6">
            <input type="hidden" name="tipo" value="<?= $tipo ?>">
            <input type="hidden" name="fecha" value="<?= $fecha ?>">
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda) ?>" 
                   placeholder="🔍 Buscar en los <?= $totalResultados ?> resultados cargados..." 
                   class="w-full bg-slate-700 p-4 rounded border border-slate-600 focus:border-blue-500 outline-none">
        </form>

        <?php if ($data): ?>
            <p class="text-sm text-slate-400 mb-4">Mostrando <?= count($mostrar) ?> de <?= $totalResultados ?> encontrados.</p>
            <div class="grid gap-3">
                <?php foreach ($mostrar as $item): 
                    $codigo = $item['CodigoExterno'] ?? $item['Codigo'];
                    $url = ($tipo === 'licitaciones') 
                           ? "https://www.mercadopublico.cl/Procurement/Modules/RFB/DetailsAcquisition.aspx?idlicitacion={$codigo}"
                           : "https://buscador.mercadopublico.cl/ordenes-de-compra?keywords={$codigo}&order_by=recent";
                ?>
                    <div class="bg-slate-800 p-4 rounded-lg border-l-4 border-emerald-500 flex justify-between items-center">
                        <div>
                            <p class="font-bold"><?= htmlspecialchars($item['Nombre'] ?? 'Sin nombre') ?></p>
                            <span class="text-xs text-emerald-400 font-mono"><?= $codigo ?></span>
                        </div>
                        <a href="<?= $url ?>" target="_blank" class="text-blue-400 hover:text-blue-300 underline text-xs">Ver en MP ↗</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>