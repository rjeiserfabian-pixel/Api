<?php
/**
 * Prueba del tipo de cambio (solo linea de comandos). NO toca la base real ni usa la red: trabaja con una base SQLite temporal
 * y un proveedor falso. Con --en-vivo ademas descarga del BCRP diciembre de 2026 y lo compara con lo que publico la SUNAT.
 *
 *   php docs/probar_tipo_cambio.php [--en-vivo]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$RAIZ = dirname(__DIR__);
chdir($RAIZ);
date_default_timezone_set('America/Lima');
require 'libraries/env.php';
foreach (array('Respuesta', 'Db', 'Auth', 'Validador', 'TipoCambio') as $c) {
    require_once $RAIZ . '/v1/src/' . $c . '.php';
}
$TMP = __DIR__ . '/pruebas/tmp';
if (!is_dir($TMP)) {
    mkdir($TMP, 0755, true);
}
$bd = $TMP . '/tipo_cambio_' . getmypid() . '.sqlite';
@unlink($bd);
$cierresJson = $TMP . '/tc_cierres_' . getmypid() . '.json';

$ok = 0;
$mal = 0;
function prueba($nombre, $cond, $detalle = '')
{
    global $ok, $mal;
    if ($cond) {
        $ok++;
        echo "  ok   $nombre\n";
    } else {
        $mal++;
        echo "  FALLA $nombre" . ($detalle !== '' ? " -> $detalle" : '') . "\n";
    }
}
function limpiar()
{
    global $bd, $cierresJson;
    foreach (array($bd, $bd . '-wal', $bd . '-shm', $cierresJson) as $f) {
        @unlink($f);
    }
}
register_shutdown_function('limpiar');

/** Una peticion a v1 en un proceso aparte: array(codigo, json). */
function pedir($metodo, $uri, $key = '', $cierres = null)
{
    global $bd, $cierresJson;
    if ($cierres !== null) {
        file_put_contents($cierresJson, json_encode($cierres));
    }
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/pruebas/peticion_v1.php') . ' ' . escapeshellarg($bd) . ' ' . $metodo . ' ' . escapeshellarg($uri)
        . ' ' . escapeshellarg($key) . ($cierres !== null ? ' ' . escapeshellarg($cierresJson) : '');
    $salida = shell_exec($cmd . ' 2>&1');
    $pos = strrpos($salida, "\n#");
    $codigo = (int) substr($salida, $pos + 2);
    return array($codigo, json_decode(substr($salida, 0, $pos), true), $salida);
}

echo "== 1. Lectura de la respuesta del BCRP\n";
$bcrp = '{"config":{"title":"x","series":[{"name":"c","dec":"3"},{"name":"v","dec":"3"}]},"periods":['
    . '{"name":"11.Dec.26","values":["3.466","3.471"]},{"name":"14.Dec.26","values":["3.464","3.474"]},'
    . '{"name":"17.Dec.26","values":["n.d.","n.d."]},{"name":"08.Dec.26","values":["n.d.","n.d."]},{"name":"01.Jan.99","values":["2.50","2.52"]},'
    . '{"name":"15.Dec.26","values":["3.500","3.400"]}]}';
$l = TipoCambio::leerBcrp($bcrp);
prueba('lee compra y venta en diezmilesimas', isset($l['2026-12-11']) && $l['2026-12-11'] === array(34660, 34710));
prueba('ignora "n.d." (sin dato)', !isset($l['2026-12-17']) && !isset($l['2026-12-08']));
prueba('ignora un valor con venta menor que compra', !isset($l['2026-12-15']));
prueba('interpreta el ano de 2 digitos (99 = 1999)', isset($l['1999-01-01']));
prueba('rechaza una respuesta que no es del BCRP', (function () {
    try {
        TipoCambio::leerBcrp('<html>error</html>');
        return false;
    } catch (RuntimeException $e) {
        return true;
    }
})());
prueba('numeros: 3.471 -> 34710 -> 3.471', TipoCambio::aEntero('3.471') === 34710 && TipoCambio::aNumero(34710) === 3.471 && TipoCambio::aEntero('3,4715') === 34715
    && TipoCambio::aEntero('abc') === null && TipoCambio::aEntero('3.47155') === null);

echo "== 2. Regla de fechas (como la SUNAT: valor de D = cierre del ultimo dia con dato anterior a D)\n";
// 2026-12-07 lun, 08 y 09 feriados (sin dato), 10 mie, 11 jue, 12 sab, 13 dom, 14 lun, 15 mar, 16 mie
$c = array('2026-12-07' => array(34670, 34720), '2026-12-10' => array(34690, 34770), '2026-12-11' => array(34660, 34710),
    '2026-12-14' => array(34640, 34740), '2026-12-15' => array(34710, 34780), '2026-12-16' => array(34730, 34800));
$e = TipoCambio::expandir($c);
prueba('el 8 y el 9 (feriados) y el 10 usan el cierre del 7', $e['2026-12-08'][0] === 34670 && $e['2026-12-09'][0] === 34670 && $e['2026-12-10'][0] === 34670);
prueba('el 11 usa el cierre del 10', $e['2026-12-11'][0] === 34690 && $e['2026-12-11'][2] === '2026-12-10');
prueba('sabado, domingo y lunes usan el cierre del viernes', $e['2026-12-12'][0] === 34660 && $e['2026-12-13'][0] === 34660 && $e['2026-12-14'][0] === 34660);
prueba('el martes 15 usa el cierre del lunes 14', $e['2026-12-15'][0] === 34640);
prueba('el ultimo cierre (miercoles 16) rige solo para el jueves 17', $e['2026-12-17'][0] === 34730 && !isset($e['2026-12-18']));
$e2 = TipoCambio::expandir(array('2026-12-11' => array(34660, 34710)));
prueba('un cierre de viernes se proyecta hasta el lunes (12, 13 y 14)', isset($e2['2026-12-12'], $e2['2026-12-13'], $e2['2026-12-14']) && !isset($e2['2026-12-15']));

echo "== 3. Guardado, consulta, historial y registro manual (base temporal)\n";
Db::conectar('sqlite:' . $bd);
Db::crearEsquema();
$hoy = date('Y-m-d');
$ayer = TipoCambio::sumarDias($hoy, -1);
$manana = TipoCambio::sumarDias($hoy, 1);
TipoCambio::$proveedor = function ($desde, $hasta) use ($c) {
    return $c;
};
$r = TipoCambio::guardarFilas($e);
prueba('guarda una fila por fecha de calendario', $r['nuevas'] === count($e) && (int) Db::uno('SELECT COUNT(*) AS n FROM tipo_cambio')['n'] === count($e));
$r = TipoCambio::guardarFilas($e);
prueba('repetir la descarga no duplica ni cambia nada', $r['nuevas'] === 0 && $r['actualizadas'] === 0);
$f = TipoCambio::consultar('2026-12-17');
prueba('consulta una fecha: compra, venta, fuente y cierre', $f['compra'] === 3.473 && $f['venta'] === 3.48 && $f['fuente'] === 'SUNAT' && $f['cierre_sbs'] === '2026-12-16' && $f['provisional'] === false);
// manual
$m = TipoCambio::registrarManual('2026-12-17', '3.4735', '3.481', 'Copiado de la web de SUNAT', 'operador@prueba');
prueba('el registro manual reemplaza el valor y queda marcado MANUAL', (int) $m['compra'] === 34735 && $m['fuente'] === 'MANUAL' && $m['cierre_sbs'] === null);
$bit = Db::consultar('SELECT * FROM tipo_cambio_cambios WHERE fecha = ?', array('2026-12-17'));
prueba('la bitacora guarda el valor anterior, quien y el motivo', count($bit) === 1 && (int) $bit[0]['compra_antes'] === 34730 && $bit[0]['usuario'] === 'operador@prueba' && $bit[0]['motivo'] === 'Copiado de la web de SUNAT');
$c2 = $c;
$c2['2026-12-16'] = array(34000, 34100); // el proveedor "cambia" el cierre del 16 (rige para el 17, que es manual)
$r = TipoCambio::guardarFilas(TipoCambio::expandir($c2));
prueba('la descarga automatica NO pisa un valor manual', $r['manuales'] === 1 && (int) TipoCambio::obtener('2026-12-17')['compra'] === 34735);
$c2['2026-12-15'] = array(34000, 34100); // y el del 15 (rige para el 16, automatico)
$r = TipoCambio::guardarFilas(TipoCambio::expandir($c2));
$bit16 = Db::consultar('SELECT * FROM tipo_cambio_cambios WHERE fecha = ?', array('2026-12-16'));
prueba('una correccion de la fuente en un valor automatico se aplica y se anota', $r['actualizadas'] === 1 && (int) TipoCambio::obtener('2026-12-16')['compra'] === 34000 && count($bit16) === 1 && (int) $bit16[0]['compra_antes'] === 34710);
Db::ejecutar('UPDATE tipo_cambio SET compra = 34710, venta = 34780 WHERE fecha = ?', array('2026-12-16'));
$f = TipoCambio::restaurarAutomatico('2026-12-17', 'operador@prueba');
prueba('volver al automatico restaura el valor del proveedor', $f['fuente'] === 'SUNAT' && (int) $f['compra'] === 34730);
$errores = array(
    'fecha futura lejana' => array('2999-01-01', '3.4', '3.5', 'motivo valido'),
    'venta menor que compra' => array('2026-12-20', '3.5', '3.4', 'motivo valido'),
    'valor absurdo' => array('2026-12-20', '0.01', '0.02', 'motivo valido'),
    'sin motivo' => array('2026-12-20', '3.47', '3.48', ''),
    'texto en lugar de numero' => array('2026-12-20', 'abc', '3.48', 'motivo valido'),
    'salto de mas de 3 %' => array('2026-12-20', '3.9', '3.95', 'motivo valido'),
);
foreach ($errores as $nombre => $a) {
    $fallo = false;
    try {
        TipoCambio::registrarManual($a[0], $a[1], $a[2], $a[3], 'op');
    } catch (InvalidArgumentException $x) {
        $fallo = true;
    }
    prueba("rechaza: $nombre", $fallo);
}
$ok2 = TipoCambio::registrarManual('2026-12-20', '3.9', '3.95', 'Dato confirmado por el contador', 'op', true);
prueba('un salto grande se acepta si se confirma', (int) $ok2['venta'] === 39500);

echo "== 4. API HTTP (GET /v1/tipo-cambio) con la base temporal\n";
$ruc = '20000000009';
Db::ejecutar('INSERT INTO empresas (ruc, razon_social, nombre_comercial, domicilio_fiscal, ubigeo, departamento, provincia, distrito, activo, creado) VALUES (?,?,?,?,?,?,?,?,1,?)',
    array($ruc, 'EMPRESA DE PRUEBA SAC', 'PRUEBA', 'AV. PRUEBA 1', '150101', 'LIMA', 'LIMA', 'LIMA', Db::ahora()));
$eid = (int) Db::uno('SELECT id FROM empresas WHERE ruc = ?', array($ruc))['id'];
$key = Auth::generarKey('test');
Db::ejecutar('INSERT INTO api_keys (empresa_id, nombre, prefijo, hash, entorno, activo, creado) VALUES (?,?,?,?,?,1,?)', array($eid, 'prueba', substr($key, 0, 12), Auth::hash($key), 'test', Db::ahora()));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?fecha=2026-12-17');
prueba('sin API key: 401', $cod === 401 && $j['ok'] === false);
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?fecha=2026-12-17', $key);
prueba('GET /v1/tipo-cambio?fecha=...: 200 con el formato esperado', $cod === 200 && $j['ok'] === true && $j['data']['fecha'] === '2026-12-17' && $j['data']['moneda'] === 'USD'
    && $j['data']['moneda_destino'] === 'PEN' && $j['data']['compra'] === 3.473 && $j['data']['venta'] === 3.48 && $j['data']['fuente'] === 'SUNAT' && isset($j['request_id']), json_encode($j));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/2026-12-13', $key);
prueba('GET /v1/tipo-cambio/{fecha} en domingo: valor del viernes', $cod === 200 && $j['data']['compra'] === 3.466 && $j['data']['cierre_sbs'] === '2026-12-11');
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?fecha=17-12-2026', $key);
prueba('fecha con formato incorrecto: 422', $cod === 422 && $j['error']['code'] === 'validacion');
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?fecha=2026-02-30', $key);
prueba('fecha inexistente: 422', $cod === 422);
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?moneda=EUR', $key);
prueba('moneda no soportada: 422', $cod === 422);
list($cod, $j) = pedir('POST', '/v1/tipo-cambio', $key);
prueba('POST no esta permitido: 405', $cod === 405);
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?fecha=2026-12-25', $key);
prueba('fecha sin valor publicado: 404 tipo_cambio_no_publicado con el ultimo disponible', $cod === 404 && $j['error']['code'] === 'tipo_cambio_no_publicado' && isset($j['error']['details']['ultimo_disponible']), json_encode($j));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/2099-01-01', $key);
prueba('fecha muy futura: 404', $cod === 404);
// provisional: se inserta "hoy" no publicado -> pedir hoy+0 con valores de ayer
Db::ejecutar('DELETE FROM tipo_cambio WHERE fecha >= ?', array($ayer));
Db::ejecutar('INSERT INTO tipo_cambio (fecha, moneda, compra, venta, fuente, cierre_sbs, creado, actualizado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array($ayer, 'USD', 34500, 34600, 'SUNAT', TipoCambio::sumarDias($ayer, -1), Db::ahora(), Db::ahora()));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio', $key);
prueba('hoy sin publicar: 404 (no inventa un valor)', $cod === 404 && $j['error']['code'] === 'tipo_cambio_no_publicado');
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?provisional=true', $key);
prueba('con provisional=true: ultimo valor marcado provisional', $cod === 200 && $j['data']['provisional'] === true && $j['data']['fecha'] === $hoy && $j['data']['fecha_valor'] === $ayer && $j['data']['compra'] === 3.45, json_encode($j));
// completar desde el proveedor al consultar una fecha que falta
$pasada = '2026-12-16';
Db::ejecutar("DELETE FROM ajustes WHERE clave = 'tc_intento_consulta'"); // la consulta que completa desde el proveedor espera 30 s entre intentos
$cierresProv = array('2026-12-15' => array(34710, 34780), '2026-12-16' => array(34730, 34800));
Db::ejecutar('DELETE FROM tipo_cambio WHERE fecha = ?', array($pasada));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio?fecha=' . $pasada, $key, $cierresProv);
prueba('una fecha pasada que falta se completa desde el proveedor', $cod === 200 && $j['data']['compra'] === 3.471, json_encode($j));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/rango?desde=2026-12-10&hasta=2026-12-13', $key);
prueba('rango: devuelve las fechas guardadas', $cod === 200 && $j['data']['total'] >= 1 && isset($j['data']['items'][0]['fecha']), json_encode($j));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/rango?desde=2026-01-01&hasta=2027-06-01', $key);
prueba('rango de mas de 366 dias: 422', $cod === 422);
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/rango?desde=2026-12-10', $key);
prueba('rango sin "hasta": 422', $cod === 422);
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/convertir?monto=100&de=USD&a=PEN&fecha=2026-12-13', $key);
prueba('convertir USD a PEN con la venta (por defecto)', $cod === 200 && $j['data']['resultado'] === 347.1 && $j['data']['tipo'] === 'venta', json_encode($j));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/convertir?monto=347.10&de=PEN&a=USD&tipo=compra&fecha=2026-12-13', $key);
prueba('convertir PEN a USD con la compra', $cod === 200 && $j['data']['resultado'] === round(347.10 / 3.466, 2), json_encode($j));
list($cod, $j) = pedir('GET', '/v1/tipo-cambio/convertir?monto=-5&de=USD&a=USD', $key);
prueba('convertir con datos invalidos: 422', $cod === 422);

echo "== 5. Worker: sincronizarSiToca\n";
Db::ejecutar('DELETE FROM tipo_cambio');
Db::ejecutar("DELETE FROM ajustes WHERE clave LIKE 'tc_%'");
$prov = array();
for ($i = 20; $i >= 0; $i--) {
    $d = TipoCambio::sumarDias($hoy, -$i);
    if ((int) date('N', strtotime($d)) < 6) {
        $prov[$d] = array(34600 + $i, 34700 + $i);
    }
}
$llamadas = 0;
TipoCambio::$proveedor = function ($desde, $hasta) use ($prov, &$llamadas) {
    $llamadas++;
    return array_filter($prov, function ($k) use ($desde, $hasta) {
        return $k >= $desde && $k <= $hasta;
    }, ARRAY_FILTER_USE_KEY);
};
ob_start();
$n = TipoCambio::sincronizarSiToca();
ob_end_clean();
prueba('la primera vez carga el historial reciente', $n > 10 && $llamadas === 1, "n=$n llamadas=$llamadas");
prueba('queda el valor de hoy', TipoCambio::obtener($hoy) !== null);
$llamadas = 0;
ob_start();
TipoCambio::sincronizarSiToca();
ob_end_clean();
prueba('no vuelve a consultar al proveedor antes de tiempo', $llamadas === 0);
TipoCambio::$proveedor = function () {
    throw new RuntimeException('BCRP caido');
};
Db::ejecutar("DELETE FROM ajustes WHERE clave = 'tc_intento'");
Db::ejecutar('DELETE FROM tipo_cambio WHERE fecha >= ?', array($hoy));
ob_start();
$n = TipoCambio::sincronizarSiToca();
ob_end_clean();
prueba('si el proveedor falla no rompe el worker y anota el error', $n === 0 && strpos(TipoCambio::ajuste('tc_error'), 'BCRP caido') !== false);

if (in_array('--en-vivo', $argv, true)) {
    echo "== 6. En vivo: BCRP contra lo publicado por la SUNAT en diciembre de 2026\n";
    TipoCambio::$proveedor = null;
    $sunat = array(1 => array(3.462, 3.473), 2 => array(3.468, 3.476), 3 => array(3.471, 3.477), 4 => array(3.473, 3.477), 5 => array(3.474, 3.478), 6 => array(3.474, 3.478),
        7 => array(3.474, 3.478), 8 => array(3.467, 3.472), 9 => array(3.467, 3.472), 10 => array(3.467, 3.472), 11 => array(3.469, 3.477), 12 => array(3.466, 3.471),
        13 => array(3.466, 3.471), 14 => array(3.466, 3.471), 15 => array(3.464, 3.474), 16 => array(3.471, 3.478), 17 => array(3.473, 3.480), 18 => array(3.468, 3.474));
    try {
        $filas = TipoCambio::expandir(TipoCambio::cierres('2026-11-20', '2026-12-18'));
        foreach ($sunat as $dia => $v) {
            $fecha = sprintf('2026-12-%02d', $dia);
            $r = isset($filas[$fecha]) ? $filas[$fecha] : null;
            if ($r === null && $dia === 18) {
                echo "  (el 18 aun no esta en el BCRP: se publica con retraso)\n";
                continue;
            }
            prueba("$fecha coincide con la SUNAT", $r !== null && TipoCambio::aNumero($r[0]) === $v[0] && TipoCambio::aNumero($r[1]) === $v[1], $r ? TipoCambio::texto($r[0]) . '/' . TipoCambio::texto($r[1]) : 'sin dato');
        }
    } catch (RuntimeException $x) {
        prueba('descarga del BCRP', false, $x->getMessage());
    }
}

echo "\n" . ($mal ? "FALLARON $mal de " . ($ok + $mal) . " pruebas.\n" : "TODO CORRECTO ($ok pruebas).\n");
exit($mal ? 1 : 0);
