<?php
/**
 * Ejecuta TODAS las pruebas con un solo comando (solo linea de comandos).
 *
 *   php docs/probar_todo.php --key=sk_test_xxxxx [--base=http://localhost/API_SUNAT]
 *
 * Requiere Apache encendido. Usa SUNAT beta: nunca emite documentos reales.
 * Sale con codigo 0 solo si todo pasa, para poder usarlo antes de publicar cambios.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$o = array('base' => 'http://localhost/API_SUNAT', 'key' => (string) getenv('API_KEY'));
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z]+)=(.*)$/s', $a, $m)) {
        $o[$m[1]] = $m[2];
    }
}
if (!preg_match('/^sk_test_[a-f0-9]{40}$/', $o['key'])) {
    fwrite(STDERR, "Use una API key de PRUEBA: php docs/probar_todo.php --key=sk_test_...\n");
    exit(2);
}
$sitio = rtrim($o['base'], '/');
$api = $sitio . '/v1';
$key = '--key=' . $o['key'];

$pruebas = array(
    'probar' => array("--base=$api", $key),
    'probar_motor' => array("--base=$sitio"),
    'probar_numeracion' => array("--base=$api", $key),
    'probar_reintentos' => array("--base=$api", $key),
    'probar_limites' => array("--base=$api"),
    'probar_portal' => array("--base=$sitio"),
    'probar_operador' => array("--base=$sitio"),
    'probar_sitio' => array("--base=$sitio"),
    'probar_cobros' => array("--base=$sitio"),
    'probar_verificacion' => array("--base=$sitio", $key),
    'probar_pdf' => array("--base=$sitio", $key),
    'probar_tipo_cambio' => array(),
    'probar_tipo_cambio_panel' => array("--base=$sitio"),
    'probar_respaldo' => array(),
);

$fallidas = array();
foreach ($pruebas as $nombre => $args) {
    echo "\n######## $nombre\n";
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . "/$nombre.php");
    foreach ($args as $arg) {
        $cmd .= ' ' . escapeshellarg($arg);
    }
    passthru($cmd, $codigo);
    if ($codigo !== 0) {
        $fallidas[] = $nombre;
    }
}

echo "\n========================================\n";
echo $fallidas ? 'FALLARON: ' . implode(', ', $fallidas) . "\n" : 'TODO CORRECTO (' . count($pruebas) . " pruebas).\n";
exit($fallidas ? 1 : 0);
