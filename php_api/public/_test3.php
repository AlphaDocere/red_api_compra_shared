<?php
// Configuración de errores para desarrollo
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Cargar el entorno
require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

// 2. Definición de variables globales (Aquí evitamos el error de "Undefined")
$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';
$tipo   = $_GET['tipo']   ?? 'licitaciones';
$valor  = $_GET['valor']  ?? date('dmY');
$data   = null; // Inicializamos como null

// 3. Lógica de búsqueda
if (isset($_GET['buscar'])) {
    if (!empty($ticket)) {
        $url = ($tipo === 'licitaciones') 
            ? "https://api.mercadopublico.cl/servicios/v1/publico/licitaciones.json?fecha={$valor}&ticket={$ticket}"
            : "https://api.mercadopublico.cl/servicios/v1/publico/ordenesdecompra.json?codigo={$valor}&ticket={$ticket}";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, 
            CURLOPT_SSL_VERIFYPEER => false, 
            CURLOPT_USERAGENT => 'Mozilla/5.0'
        ]);
        
        $response = curl_exec($ch);
        $data = json_decode($response, true);
        curl_close($ch);
    } else {
        $data = ['Mensaje' => 'Error: Ticket no configurado.'];
    }
}
?>

<!DOCTYPE html>
<html class="dark">
<head><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-900 text-white p-10">
    <?php if ($data !== null): ?>
        <?php if (isset($data['Listado']) && is_array($data['Listado'])): ?>
            <div class="grid gap-4">
                <?php foreach ($data['Listado'] as $item): ?>
                    <div class="bg-slate-800 p-4 rounded"><?= $item['Nombre'] ?? 'Sin nombre' ?></div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-red-500">No hay datos: <?= $data['Mensaje'] ?? 'Sin resultados' ?></p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>