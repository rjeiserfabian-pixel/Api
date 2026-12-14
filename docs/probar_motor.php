<?php
/**
 * Prueba del motor (post.php, baja.php, ...) contra SUNAT BETA con el usuario de pruebas MODDATOS.
 * Cubre lo que probar.php no cubre: las consultas de ticket y la liquidacion de compra.
 *
 *   php docs/probar_motor.php [--base=http://localhost/API_SUNAT]
 *
 * Nunca usa produccion: modo es siempre "0". Las guias se prueban sin enviar (SUNAT no tiene beta de guias).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/ejemplos.php';
require_once __DIR__ . '/../libraries/env.php';
date_default_timezone_set('America/Lima');

$BASE = 'http://localhost/API_SUNAT';
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--base=(.*)$/', $a, $m)) {
        $BASE = rtrim(preg_replace('#/v1/?$#', '', $m[1]), '/');
    }
}

$ok = 0;
$mal = 0;
function chk($nombre, $cond, $detalle = '')
{
    global $ok, $mal;
    if ($cond) {
        $ok++;
        echo "  [OK]    $nombre\n";
    } else {
        $mal++;
        echo "  [FALLA] $nombre" . ($detalle !== '' ? '  -> ' . substr($detalle, 0, 300) : '') . "\n";
    }
}

/** POST al motor. Devuelve array(json|null, texto, codigo http). */
function motor($ruta, array $cuerpo = null)
{
    global $BASE;
    $cab = array('Content-Type: application/json');
    if (api_env('INTERNAL_TOKEN')) {
        $cab[] = 'X-Internal-Token: ' . api_env('INTERNAL_TOKEN');
    }
    $ch = curl_init("$BASE/$ruta");
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 150, CURLOPT_HTTPHEADER => $cab));
    if ($cuerpo !== null) {
        curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($cuerpo)));
    }
    $texto = (string) curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return array(json_decode($texto, true), $texto, $http);
}

function codigo($r)
{
    $j = $r[0];
    $d = isset($j['data']) ? $j['data'] : $j;
    return isset($d['respuesta_sunat_codigo']) ? (string) $d['respuesta_sunat_codigo'] : null;
}

/** Repite la consulta mientras SUNAT responda que el ticket sigue en proceso. */
function consultar($ruta, array $cuerpo)
{
    for ($i = 0; $i < 5; $i++) {
        sleep(4);
        $r = motor($ruta, $cuerpo);
        if (!isset($r[0]['statusCode'])) {
            break;
        }
    }
    return $r;
}

$emp = array('ruc' => '20000000001', 'razon_social' => 'MI EMPRESA S.A.C.', 'nombre_comercial' => 'MI EMPRESA',
    'domicilio_fiscal' => 'AV. LIMA 123', 'ubigeo' => '150101', 'urbanizacion' => '-', 'distrito' => 'LIMA', 'provincia' => 'LIMA',
    'departamento' => 'LIMA', 'modo' => '0', 'usu_secundario_produccion_user' => 'MODDATOS', 'usu_secundario_produccion_password' => 'moddatos',
    'usu_secundario_user' => 'MODDATOS', 'usu_secundario_password' => 'moddatos');

$n = str_pad((string) (time() % 90000000), 8, '0', STR_PAD_LEFT);
$corr = (string) (time() % 90000);
$hoy = date('Y-m-d');
$cuerpos = ej_cuerpos(array('fecha' => $hoy, 'fecha_venc' => date('Y-m-d', time() + 2592000), 'fecha_compacta' => date('Ymd'), 'numero' => $n,
    'numero_credito' => str_pad((string) ($n + 1), 8, '0', STR_PAD_LEFT), 'numero_boleta' => $n, 'numero_nota' => $n, 'numero_retencion' => $n,
    'numero_guia' => $n, 'correlativo' => $corr, 'serie_auto' => 'B001', 'ticket' => '1', 'ticket_guia' => 'x', 'pfx_base64' => 'x'));
$cuerpo = function ($nombre) use ($cuerpos, $emp) {
    $b = $cuerpos[$nombre];
    $b['empresa'] = $emp;
    if (isset($b['venta'])) {
        foreach (array('total_exonerada', 'total_inafecta', 'total_gratuita', 'total_gratuita_igv', 'total_bolsa', 'fecha_vencimiento') as $c) {
            if (!isset($b['venta'][$c])) {
                $b['venta'][$c] = null;
            }
        }
    }
    return $b;
};

echo "Probando el motor en $BASE (SUNAT beta)\n\n== Envios directos\n";
foreach (array('factura', 'boleta') as $doc) {
    $r = motor('post.php', $cuerpo($doc));
    chk("$doc -> aceptada", codigo($r) === '0', $r[1]);
}
$ret = $cuerpo('retencion');
$ret['emisor'] = $emp;
$r = motor('post_retencion.php', $ret);
chk('retencion -> aceptada', codigo($r) === '0', $r[1]);

$liq = $cuerpo('boleta');
$liq['proveedor'] = array('codigo_tipo_entidad' => '1', 'numero_documento' => '12345678', 'nombres' => 'JUAN PEREZ', 'razon_social_nombres' => 'JUAN PEREZ',
    'direccion' => 'AV. 1', 'ubigeo' => '150101', 'departamento' => 'LIMA', 'provincia' => 'LIMA', 'distrito' => 'LIMA');
$liq['lugar_operacion'] = $liq['proveedor'];
$liq['venta']['tipo_documento_codigo'] = '04';
$liq['venta']['serie'] = 'L001';
$r = motor('liquidacion.php', $liq);
chk('liquidacion de compra -> aceptada', codigo($r) === '0', $r[1]);

echo "\n== Documentos con ticket (envio y consulta)\n";
$r = motor('resumen.php', $cuerpo('resumen'));
$t = isset($r[0]['ticket']) ? trim((string) $r[0]['ticket'], '"') : '';
chk('resumen diario -> ticket', preg_match('/^\d{6,}$/', $t) === 1, $r[1]);
$r = consultar('resumen_ticket.php', array('empresa' => $emp, 'anulacion' => array('ticket' => $t, 'corelativo' => $corr, 'fecha_ticket' => $hoy)));
chk('consulta del ticket del resumen -> aceptado', stripos($r[1], 'aceptad') !== false, $r[1]);

$r = motor('baja.php', $cuerpo('baja'));
$t = isset($r[0]['ticket']) && is_string($r[0]['ticket']) ? $r[0]['ticket'] : '';
chk('comunicacion de baja -> ticket', preg_match('/^\d{6,}$/', $t) === 1, $r[1]);
$r = consultar('baja_envia_ticket.php', array('empresa' => $emp, 'anulacion' => array('ticket' => $t)));
chk('consulta del ticket de la baja -> aceptada', codigo($r) === '0', $r[1]);

$r = motor('post_reversion.php', $cuerpo('reversion'));
$t = isset($r[0]['ticket']) ? trim((string) $r[0]['ticket'], '"') : '';
chk('reversion -> ticket', preg_match('/^\d{6,}$/', $t) === 1, $r[1]);
$r = consultar('post_reversion_envio_ticket.php', array('empresa' => $emp, 'anulacion' => array('ticket' => $t)));
chk('consulta del ticket de la reversion -> aceptada', codigo($r) === '0', $r[1]);

echo "\n== Guia y seguridad\n";
$g = $cuerpo('guia');
$g['remitente'] = array('codigo_tipo_entidad' => '6', 'numero_documento' => $emp['ruc'], 'razon_social_nombres' => $emp['razon_social']);
$g['guia']['tipo_documento_codigo'] = '09';
$r = motor('post_guia.php', $g);
chk('guia con modo 0 -> se firma y NO se envia', codigo($r) === 'NO_ENVIADO', $r[1]);
foreach (array('ws_sunat/index.php', 'libraries/sunat/SunatEnvio.php') as $ruta) {
    $r = motor($ruta);
    chk("$ruta no responde desde la web", $r[2] === 403 || $r[2] === 404, 'HTTP ' . $r[2]);
}

echo "\nResultado: $ok correctas, $mal con falla.\n";
exit($mal ? 1 : 0);
