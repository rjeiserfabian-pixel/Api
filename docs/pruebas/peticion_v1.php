<?php
/**
 * Ayudante de pruebas (solo linea de comandos): ejecuta UNA peticion contra v1/index.php en este mismo proceso, sin servidor web,
 * usando una base SQLite temporal y SIN red (el proveedor del tipo de cambio es un archivo JSON de cierres, o falla).
 *
 *   php docs/pruebas/peticion_v1.php <base.sqlite> <METODO> <ruta-con-query> [api_key] [cierres.json]
 * Imprime:  <codigo HTTP>\n<cuerpo JSON>
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$raiz = dirname(__DIR__, 2);
require_once $raiz . '/libraries/env.php';
require_once $raiz . '/v1/src/Respuesta.php';
require_once $raiz . '/v1/src/Db.php';
require_once $raiz . '/v1/src/TipoCambio.php';
date_default_timezone_set('America/Lima');

list(, $bd, $metodo, $uri) = $argv;
$key = isset($argv[4]) ? $argv[4] : '';
$cierres = isset($argv[5]) && is_file($argv[5]) ? json_decode(file_get_contents($argv[5]), true) : null;
Db::conectar('sqlite:' . $bd);
TipoCambio::$proveedor = function ($desde, $hasta) use ($cierres) {
    if ($cierres === null) {
        throw new RuntimeException('sin red en las pruebas');
    }
    $r = array();
    foreach ($cierres as $f => $v) {
        if ($f >= $desde && $f <= $hasta) {
            $r[$f] = $v;
        }
    }
    return $r;
};

$partes = parse_url($uri);
$_SERVER['REQUEST_METHOD'] = $metodo;
$_SERVER['REQUEST_URI'] = '/API_SUNAT' . $uri;
$_SERVER['SCRIPT_NAME'] = '/API_SUNAT/v1/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
if ($key !== '') {
    $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $key;
}
parse_str(isset($partes['query']) ? $partes['query'] : '', $_GET);
register_shutdown_function(function () {
    echo "\n#" . http_response_code();
});
ob_start();
chdir($raiz);
require $raiz . '/v1/index.php';
