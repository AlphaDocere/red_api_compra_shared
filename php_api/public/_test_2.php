<?php
// 1. Mostrar errores para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 2. Cargar el entorno
require_once __DIR__ . '/../src/EnvLoader.php';
EnvLoader::load(__DIR__ . '/../.env');

// Aseguramos que $ticket esté definido, aunque sea vacío
$ticket = $_ENV['TICKET_API_MERCADO_PUBLICO'] ?? '';

$tipo = $_GET['tipo'] ?? 'licitaciones';
$valor = $_GET['valor'] ?? date('dmY');
$data = null;

if (isset($_GET['buscar'])) {
    // Validamos que el ticket no esté vacío antes de llamar a la API
    if (empty($ticket)) {
        $data = ['Mensaje' => "Error: No se encontró el TICKET en el archivo .env"];
    } else {
        $url = ($tipo === 'licitaciones') 
            ? "https://api.mercadopublico.cl/servicios/v1/publico/licitaciones.json?estado=activas&ticket={$ticket}"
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
    }
}
?>
<!DOCTYPE html>
<html class="dark">
<head><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-900 text-white p-10">
    <form method="GET" class="flex gap-4 mb-8 bg-slate-800 p-4 rounded">
        <select name="tipo" class="bg-slate-700 p-2 rounded">
            <option value="licitaciones" <?= $tipo == 'licitaciones' ? 'selected' : '' ?>>Licitaciones</option>
            <option value="oc" <?= $tipo == 'oc' ? 'selected' : '' ?>>Orden de Compra</option>
        </select>
        <input type="text" name="valor" value="<?= htmlspecialchars($valor) ?>" class="bg-slate-700 p-2 rounded" placeholder="Fecha o Código...">
        <button type="submit" name="buscar" class="bg-blue-600 px-4 py-2 rounded">Buscar</button>
    </form>

    <?php if ($data): ?>
        <pre class="bg-black p-4 rounded text-green-400 overflow-auto"><?= print_r($data, true) ?></pre>
    <?php endif; ?>
</body>
</html>