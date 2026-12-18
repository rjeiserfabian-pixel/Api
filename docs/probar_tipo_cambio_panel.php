<?php
/**
 * Prueba de la pantalla "Tipo de cambio" del panel del operador y de la API real por HTTP (solo linea de comandos).
 *
 *   php docs/probar_tipo_cambio_panel.php [--base=http://localhost/API_SUNAT]
 *
 * Crea una empresa, una llave y un operador de laboratorio (@lab-tc.test), usa la fecha 2001-03-05 y al terminar borra todo.
 * No descarga nada del BCRP. Con Apache encendido.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$RAIZ = dirname(__DIR__);
chdir($RAIZ);
date_default_timezone_set('America/Lima');
require 'libraries/env.php';
require 'v1/src/Db.php';
$BASE = 'http://localhost/API_SUNAT';
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--base=(.*)$/', $a, $m)) {
        $BASE = rtrim($m[1], '/');
    }
}
$OP = $BASE . '/operador';
$RUC = '20000000014';
$EMAIL = 'op@lab-tc.test';
$CLAVE = 'Cl4ve-Segura-2026!';
$FECHA = '2001-03-05';
if (Db::uno('SELECT id FROM empresas WHERE ruc = ?', array($RUC))) {
    fwrite(STDERR, "ABORTADO: ya existe la empresa $RUC (corrida interrumpida). Borrela antes de repetir.\n");
    exit(3);
}
register_shutdown_function(function () use ($RUC, $FECHA) {
    try {
        $e = Db::uno('SELECT id FROM empresas WHERE ruc = ?', array($RUC));
        if ($e) {
            foreach (array('uso', 'api_keys', 'auditoria', 'series', 'documentos') as $t) {
                Db::ejecutar("DELETE FROM $t WHERE empresa_id = ?", array((int) $e['id']));
            }
            Db::ejecutar('DELETE FROM empresas WHERE id = ?', array((int) $e['id']));
        }
        Db::ejecutar("DELETE FROM operadores WHERE email LIKE '%@lab-tc.test'");
        Db::ejecutar('DELETE FROM tipo_cambio WHERE fecha = ?', array($FECHA));
        Db::ejecutar('DELETE FROM tipo_cambio_cambios WHERE fecha = ?', array($FECHA));
        Db::ejecutar("DELETE FROM limites WHERE clave LIKE 'oplogin:%' OR clave LIKE 'login:%'");
    } catch (Exception $x) {
        fwrite(STDERR, 'No se pudo limpiar: ' . $x->getMessage() . "\n");
    }
});

$ok = 0;
$mal = 0;
function chk($n, $c, $d = '')
{
    global $ok, $mal;
    $c ? $ok++ : $mal++;
    echo ($c ? '  [OK]    ' : '  [FALLA] ') . $n . (!$c && $d !== '' ? "  -> $d" : '') . "\n";
    return (bool) $c;
}
function admin($a)
{
    return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' bin/admin.php ' . $a . ' 2>&1');
}

class Cli
{
    public $cookies = array();

    public function req($metodo, $url, $campos = null, array $cab = array())
    {
        $ch = curl_init($url);
        $h = $cab;
        if ($this->cookies) {
            $p = array();
            foreach ($this->cookies as $k => $v) {
                $p[] = $k . '=' . $v;
            }
            $h[] = 'Cookie: ' . implode('; ', $p);
        }
        $setc = array();
        curl_setopt_array($ch, array(CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => $h,
            CURLOPT_HEADERFUNCTION => function ($c, $l) use (&$setc) {
                if (stripos($l, 'set-cookie:') === 0) {
                    $setc[] = trim(substr($l, 11));
                }
                return strlen($l);
            }));
        if ($campos !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($campos));
        }
        $cuerpo = (string) curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $loc = null;
        curl_close($ch);
        foreach ($setc as $sc) {
            $p = explode(';', $sc);
            list($n, $v) = array_pad(explode('=', trim($p[0]), 2), 2, '');
            $v === '' ? $this->cookies[$n] = null : $this->cookies[$n] = $v;
        }
        $this->cookies = array_filter($this->cookies);
        return array('http' => $http, 'cuerpo' => $cuerpo);
    }

    public function csrf($ruta)
    {
        $r = $this->req('GET', $GLOBALS['OP'] . $ruta);
        return preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $r['cuerpo'], $m) ? $m[1] : '';
    }

    public function post($ruta, array $campos, $desde)
    {
        return $this->req('POST', $GLOBALS['OP'] . $ruta, array_merge(array('_csrf' => $this->csrf($desde)), $campos));
    }
}
function api($ruta, $key)
{
    $c = new Cli();
    $r = $c->req('GET', $GLOBALS['BASE'] . '/v1' . $ruta, null, $key ? array('Authorization: Bearer ' . $key) : array());
    return array($r['http'], json_decode($r['cuerpo'], true));
}

echo "Prueba de la pantalla y de la API de tipo de cambio\n== 0) Preparacion\n";
Db::asegurarEsquema();
admin('empresa:crear --ruc=' . $RUC . ' --razon="LAB TC SAC" --nombre="LAB" --direccion="AV. PRUEBA 1" --ubigeo=150101 --dep=LIMA --prov=LIMA --dist=LIMA');
preg_match('/(sk_test_[a-f0-9]{40})/', admin('key:crear --ruc=' . $RUC . ' --entorno=test --nombre=lab'), $mk);
preg_match('/^\s{2}(\S{14})\s*$/m', admin('operador:crear --email=' . $EMAIL . ' --nombre="Operador Lab"'), $mo);
$key = isset($mk[1]) ? $mk[1] : '';
chk('empresa, llave y operador de laboratorio creados', $key !== '' && isset($mo[1]));
Db::ejecutar('DELETE FROM tipo_cambio WHERE fecha = ?', array($FECHA));

echo "== 1) Acceso al panel\n";
$c = new Cli();
$r = $c->req('GET', $OP . '/tipo-cambio');
chk('sin sesion redirige al acceso', $r['http'] === 302);
foreach (array('/tipo-cambio/manual', '/tipo-cambio/restaurar', '/tipo-cambio/actualizar', '/tipo-cambio/cargar') as $p) {
    $r = (new Cli())->req('POST', $OP . $p, array('fecha' => $FECHA));
    chk("POST $p sin token CSRF: 403", $r['http'] === 403, 'HTTP ' . $r['http']);
}
$c->post('/login', array('email' => $EMAIL, 'clave' => $mo[1]), '/login');
$c->post('/cuenta/clave', array('clave_actual' => $mo[1], 'clave_nueva' => $CLAVE, 'clave_repetida' => $CLAVE), '/cuenta');

echo "== 2) Pantalla\n";
$r = $c->req('GET', $OP . '/tipo-cambio');
chk('la pantalla abre (200) y esta en el menu', $r['http'] === 200 && strpos($r['cuerpo'], 'Historial') !== false && strpos($r['cuerpo'], 'href="/API_SUNAT/operador/tipo-cambio"') !== false, 'HTTP ' . $r['http']);
chk('sin scripts, estilos ni eventos en linea (CSP)', !preg_match('/<script(?![^>]*\ssrc=)/i', $r['cuerpo']) && !preg_match('/\sstyle\s*=/i', $r['cuerpo']) && !preg_match('/\son[a-z]+\s*=/i', $r['cuerpo']));
$r = $c->req('GET', $OP . '/tipo-cambio?mes=2001-03');
chk('mes valido: abre', $r['http'] === 200 && strpos($r['cuerpo'], 'marzo 2001') !== false);
$r = $c->req('GET', $OP . '/tipo-cambio?mes=%27%3E%3Cscript%3E');
chk('mes con basura se ignora (sin XSS)', $r['http'] === 200 && strpos($r['cuerpo'], '<script>') === false);

echo "== 3) Registro manual\n";
$r = $c->post('/tipo-cambio/manual', array('fecha' => $FECHA, 'compra' => '3.4735', 'venta' => '3.481', 'motivo' => 'Prueba de laboratorio', 'clave_actual' => 'incorrecta', 'mes' => '2001-03'), '/tipo-cambio?mes=2001-03');
chk('con contrasena incorrecta no guarda', !Db::uno('SELECT id FROM tipo_cambio WHERE fecha = ?', array($FECHA)));
$r = $c->post('/tipo-cambio/manual', array('fecha' => $FECHA, 'compra' => '3.9', 'venta' => '3.4', 'motivo' => 'Prueba de laboratorio', 'clave_actual' => $CLAVE, 'mes' => '2001-03'), '/tipo-cambio?mes=2001-03');
chk('venta menor que compra: no guarda', !Db::uno('SELECT id FROM tipo_cambio WHERE fecha = ?', array($FECHA)));
$r = $c->post('/tipo-cambio/manual', array('fecha' => $FECHA, 'compra' => '3.4735', 'venta' => '3.481', 'motivo' => 'Prueba de laboratorio', 'clave_actual' => $CLAVE, 'mes' => '2001-03'), '/tipo-cambio?mes=2001-03');
$f = Db::uno('SELECT * FROM tipo_cambio WHERE fecha = ?', array($FECHA));
chk('con la contrasena correcta guarda un valor MANUAL', $f && (int) $f['compra'] === 34735 && (int) $f['venta'] === 34810 && $f['fuente'] === 'MANUAL' && $f['registrado_por'] === $EMAIL);
$b = Db::consultar('SELECT * FROM tipo_cambio_cambios WHERE fecha = ?', array($FECHA));
chk('queda en la bitacora con el operador y el motivo', count($b) === 1 && $b[0]['usuario'] === $EMAIL && $b[0]['motivo'] === 'Prueba de laboratorio');
$r = $c->req('GET', $OP . '/tipo-cambio?mes=2001-03');
chk('la fila aparece en el historial como manual', strpos($r['cuerpo'], '3.473') !== false && strpos($r['cuerpo'], 'Prueba de laboratorio') !== false && strpos($r['cuerpo'], 'op@lab-tc.test') !== false);

echo "== 4) API real por HTTP\n";
list($cod, $j) = api('/tipo-cambio?fecha=' . $FECHA, '');
chk('sin API key: 401', $cod === 401);
list($cod, $j) = api('/tipo-cambio?fecha=' . $FECHA, $key);
chk('con API key: devuelve el valor manual', $cod === 200 && $j['data']['compra'] === 3.4735 && $j['data']['venta'] === 3.481 && $j['data']['fuente'] === 'MANUAL' && $j['data']['moneda'] === 'USD', json_encode($j));
list($cod, $j) = api('/tipo-cambio/' . $FECHA, $key);
chk('tambien por /tipo-cambio/{fecha}', $cod === 200 && $j['data']['fecha'] === $FECHA);
list($cod, $j) = api('/tipo-cambio/rango?desde=2001-03-01&hasta=2001-03-31', $key);
chk('rango del mes', $cod === 200 && $j['data']['total'] >= 1);
list($cod, $j) = api('/tipo-cambio/convertir?monto=100&de=USD&a=PEN&fecha=' . $FECHA, $key);
chk('convertir 100 USD', $cod === 200 && $j['data']['resultado'] === 348.1, json_encode($j));
list($cod, $j) = api('/tipo-cambio?fecha=hoy', $key);
chk('fecha invalida: 422', $cod === 422);

echo "\n" . ($mal ? "FALLARON $mal de " . ($ok + $mal) . ".\n" : "TODO CORRECTO ($ok).\n");
exit($mal ? 1 : 0);
