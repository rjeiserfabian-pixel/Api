<?php
/**
 * Tipo de cambio oficial USD/PEN (compra y venta) con historial por fecha.
 *
 * COMO SE OBTIENE
 *   La SUNAT publica para cada fecha D el cierre de la SBS del ultimo dia habil anterior a D (por eso el dia 18 ya tiene valor
 *   el 17 por la noche, y sabado, domingo y lunes comparten el cierre del viernes). La API del Banco Central (BCRP) publica
 *   ese mismo cierre de la SBS, gratis y sin clave: aqui se descarga y se asigna a las fechas con la misma regla de la SUNAT.
 *   La pagina de la SUNAT y la de la SBS bloquean la lectura automatica, por eso no se usan.
 *
 * COMO SE GUARDA
 *   Una fila por fecha de calendario (tambien fines de semana y feriados). Los valores se guardan como ENTEROS en diezmilesimas
 *   (3.471 -> 34710) para no arrastrar errores de decimales. Un valor MANUAL nunca lo pisa la descarga automatica, y todo
 *   cambio queda en tipo_cambio_cambios (quien, cuando, valor anterior, motivo).
 *
 * LO QUE EL BCRP NO PUEDE DAR
 *   Publica el cierre con unas horas de retraso respecto de la SUNAT. Si todavia no hay valor para una fecha, la API responde
 *   404 "tipo_cambio_no_publicado" (o, si el cliente lo pide con provisional=true, el ultimo valor marcado como provisional).
 *   El operador puede registrar el valor a mano (copiandolo de la SUNAT) desde el panel.
 */
class TipoCambio
{
    const MONEDA = 'USD';
    const DESTINO = 'PEN';
    const ESCALA = 10000;
    const DESDE_MINIMO = '2000-01-01';
    const URL_BCRP = 'https://estadisticas.bcrp.gob.pe/estadisticas/series/api/PD04639PD-PD04640PD/json/%s/%s/ing';

    /** Para pruebas: function ($desde, $hasta) { return array('2026-12-16' => array(34730, 34800), ...); } (cierres de la SBS). */
    public static $proveedor = null;

    // ------------------------------------------------------------------ conversion de valores
    /** "3.471" | 3.471 -> 34710. null si no es un numero con hasta 4 decimales. */
    public static function aEntero($v)
    {
        $s = trim(str_replace(',', '.', (string) $v));
        if (!preg_match('/^\d{1,3}(\.\d{1,4})?$/', $s)) {
            return null;
        }
        return (int) round(((float) $s) * self::ESCALA);
    }

    public static function aNumero($e)
    {
        return round(((int) $e) / self::ESCALA, 4);
    }

    public static function texto($e)
    {
        return number_format(((int) $e) / self::ESCALA, 3, '.', '');
    }

    public static function fechaValida($f)
    {
        if (!is_string($f) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public static function sumarDias($fecha, $n)
    {
        return date('Y-m-d', strtotime($fecha . ' ' . ($n >= 0 ? '+' : '') . $n . ' day'));
    }

    private static function esFinDeSemana($fecha)
    {
        return (int) date('N', strtotime($fecha)) >= 6;
    }

    // ------------------------------------------------------------------ proveedor (BCRP)
    /**
     * Cierres de la SBS entre dos fechas, por fecha. Los dias sin dato (fines de semana, feriados, aun no publicado) no aparecen.
     * @throws RuntimeException si el BCRP no responde o responde algo inesperado.
     */
    public static function cierres($desde, $hasta)
    {
        if (self::$proveedor !== null) {
            $f = self::$proveedor;
            return $f($desde, $hasta);
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Falta la extension curl de PHP.');
        }
        $ch = curl_init(sprintf(self::URL_BCRP, $desde, $hasta));
        // Se verifica el certificado: un tercero en el medio podria alterar el tipo de cambio. Solo en una PC de desarrollo con un
        // antivirus/proxy que intercepta HTTPS se puede apagar con TIPO_CAMBIO_VERIFICAR_SSL=0, o indicar su CA con TIPO_CAMBIO_CA_BUNDLE.
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'tipo-cambio/1.0', CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => api_env('TIPO_CAMBIO_VERIFICAR_SSL', '1') !== '0'));
        if (api_env('TIPO_CAMBIO_CA_BUNDLE')) {
            curl_setopt($ch, CURLOPT_CAINFO, api_env('TIPO_CAMBIO_CA_BUNDLE'));
        }
        $cuerpo = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($cuerpo === false || $http !== 200) {
            throw new RuntimeException('El BCRP no respondio (' . ($err !== '' ? $err : 'HTTP ' . $http) . ').');
        }
        return self::leerBcrp($cuerpo);
    }

    /** Convierte la respuesta JSON del BCRP en array('AAAA-MM-DD' => array(compra, venta)) en diezmilesimas. */
    public static function leerBcrp($cuerpo)
    {
        $j = json_decode(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $cuerpo)), true);
        if (!is_array($j) || !isset($j['periods']) || !is_array($j['periods'])) {
            throw new RuntimeException('Respuesta inesperada del BCRP.');
        }
        $meses = array('Jan' => 1, 'Feb' => 2, 'Mar' => 3, 'Apr' => 4, 'May' => 5, 'Jun' => 6, 'Jul' => 7, 'Aug' => 8, 'Sep' => 9, 'Oct' => 10, 'Nov' => 11, 'Dec' => 12);
        $r = array();
        foreach ($j['periods'] as $p) {
            if (!isset($p['name'], $p['values']) || !is_array($p['values']) || count($p['values']) < 2
                || !preg_match('/^(\d{2})\.([A-Za-z]{3})\.(\d{2})$/', $p['name'], $m) || !isset($meses[ucfirst(strtolower($m[2]))])) {
                continue;
            }
            $yy = (int) $m[3];
            $fecha = sprintf('%04d-%02d-%02d', $yy >= 70 ? 1900 + $yy : 2000 + $yy, $meses[ucfirst(strtolower($m[2]))], (int) $m[1]);
            $c = self::aEntero($p['values'][0]);
            $v = self::aEntero($p['values'][1]);
            if ($c === null || $v === null || $c <= 0 || $v < $c || !self::fechaValida($fecha)) {
                continue; // "n.d." (sin dato) o valor no valido
            }
            $r[$fecha] = array($c, $v);
        }
        ksort($r);
        return $r;
    }

    /**
     * Asigna cada cierre a las fechas en que rige, con la regla de la SUNAT: el valor de la fecha D es el cierre del ultimo dia
     * con dato anterior a D. El ultimo cierre solo se proyecta hasta el primer dia de semana siguiente (sabado y domingo incluidos):
     * mas alla podria haber un cierre que todavia no se conoce.
     * @return array 'AAAA-MM-DD' => array(compra, venta, cierre)
     */
    public static function expandir(array $cierres)
    {
        ksort($cierres);
        $fechas = array_keys($cierres);
        $filas = array();
        foreach ($fechas as $i => $c) {
            $fin = isset($fechas[$i + 1]) ? $fechas[$i + 1] : null;
            if ($fin === null) {
                $fin = self::sumarDias($c, 1);
                while (self::esFinDeSemana($fin)) {
                    $fin = self::sumarDias($fin, 1);
                }
            }
            for ($d = self::sumarDias($c, 1); $d <= $fin; $d = self::sumarDias($d, 1)) {
                $filas[$d] = array($cierres[$c][0], $cierres[$c][1], $c);
            }
        }
        return $filas;
    }

    // ------------------------------------------------------------------ base de datos
    public static function ajuste($clave)
    {
        $f = Db::uno('SELECT valor FROM ajustes WHERE clave = ?', array($clave));
        return $f ? (string) $f['valor'] : '';
    }

    public static function guardarAjuste($clave, $valor)
    {
        $valor = mb_substr((string) $valor, 0, 500, 'UTF-8');
        if (Db::afectadas('UPDATE ajustes SET valor = ? WHERE clave = ?', array($valor, $clave)) === 0) {
            Db::ejecutar('INSERT INTO ajustes (clave, valor) VALUES (?, ?)', array($clave, $valor));
        }
    }

    public static function obtener($fecha)
    {
        return Db::uno('SELECT * FROM tipo_cambio WHERE fecha = ? AND moneda = ?', array($fecha, self::MONEDA));
    }

    private static function anotar($fecha, array $antes, $compra, $venta, $fuente, $usuario, $motivo)
    {
        Db::ejecutar('INSERT INTO tipo_cambio_cambios (fecha, moneda, compra_antes, venta_antes, compra_nueva, venta_nueva, fuente, usuario, motivo, creado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array($fecha, self::MONEDA, $antes ? (int) $antes['compra'] : null, $antes ? (int) $antes['venta'] : null, $compra, $venta, $fuente,
                mb_substr((string) $usuario, 0, 190, 'UTF-8'), $motivo !== null ? mb_substr((string) $motivo, 0, 300, 'UTF-8') : null, Db::ahora()));
    }

    /** Inserta/actualiza filas automaticas. Nunca toca una fila MANUAL. @return array nuevas, actualizadas, manuales (omitidas) */
    public static function guardarFilas(array $filas)
    {
        $r = array('nuevas' => 0, 'actualizadas' => 0, 'manuales' => 0);
        foreach ($filas as $fecha => $f) {
            $actual = self::obtener($fecha);
            if (!$actual) {
                Db::ejecutar('INSERT INTO tipo_cambio (fecha, moneda, compra, venta, fuente, cierre_sbs, registrado_por, nota, creado, actualizado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    array($fecha, self::MONEDA, $f[0], $f[1], 'SUNAT', $f[2], 'BCRP', null, Db::ahora(), Db::ahora()));
                $r['nuevas']++;
                continue;
            }
            if ($actual['fuente'] === 'MANUAL') {
                $r['manuales']++;
                continue;
            }
            if ((int) $actual['compra'] !== $f[0] || (int) $actual['venta'] !== $f[1] || $actual['cierre_sbs'] !== $f[2]) {
                self::anotar($fecha, $actual, $f[0], $f[1], 'SUNAT', 'BCRP', 'Correccion de la fuente');
                Db::ejecutar('UPDATE tipo_cambio SET compra = ?, venta = ?, cierre_sbs = ?, actualizado = ? WHERE id = ?', array($f[0], $f[1], $f[2], Db::ahora(), $actual['id']));
                $r['actualizadas']++;
            }
        }
        return $r;
    }

    /** Descarga del proveedor lo necesario para cubrir [desde, hasta] y lo guarda. @throws RuntimeException */
    public static function sincronizar($desde, $hasta)
    {
        self::guardarAjuste('tc_intento', Db::ahora());
        try {
            $filas = array();
            // en tramos de 1 ano: respuestas pequenas y rapidas
            $ini = self::sumarDias($desde, -10); // margen para conocer el cierre previo al primer dia pedido
            while ($ini <= $hasta) {
                $fin = min($hasta, self::sumarDias($ini, 365));
                $filas += self::expandir(self::cierres($ini, $fin));
                $ini = self::sumarDias($fin, 1);
            }
            $filas = array_filter($filas, function ($k) use ($desde, $hasta) {
                return $k >= $desde && $k <= self::sumarDias($hasta, 1);
            }, ARRAY_FILTER_USE_KEY);
            $r = Db::transaccion(function () use ($filas) {
                return TipoCambio::guardarFilas($filas);
            });
            self::guardarAjuste('tc_ok', Db::ahora());
            self::guardarAjuste('tc_error', '');
            return $r;
        } catch (PDOException $e) { // otro proceso escribio la misma fecha a la vez: se reintenta en el proximo ciclo
            error_log('[tipo-cambio] ' . $e->getMessage());
            throw new RuntimeException('Conflicto al guardar; se reintentara.');
        } catch (RuntimeException $e) {
            self::guardarAjuste('tc_error', Db::ahora() . ' ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Lo que hace el worker en cada ciclo: pide al proveedor solo cuando falta el valor de hoy o el de manana.
     * Faltando hoy se reintenta cada 5 minutos; faltando solo manana, cada 20; con todo al dia, no consulta (maximo una vez al dia por seguridad).
     */
    public static function sincronizarSiToca()
    {
        $hoy = date('Y-m-d');
        $manana = self::sumarDias($hoy, 1);
        $ultimo = self::ajuste('tc_intento');
        $espera = 86400;
        if (!self::obtener($hoy)) {
            $espera = 300;
        } elseif (!self::obtener($manana)) {
            $espera = 1200;
        }
        if ($ultimo !== '' && strtotime($ultimo) !== false && time() - strtotime($ultimo) < $espera) {
            return 0;
        }
        // primera vez: carga los ultimos 60 dias; despues basta con los recientes
        $hay = Db::uno('SELECT MAX(fecha) AS f FROM tipo_cambio WHERE moneda = ?', array(self::MONEDA));
        $desde = ($hay && $hay['f']) ? self::sumarDias($hoy, -15) : self::sumarDias($hoy, -60);
        $inicio = Db::ahora();
        try {
            $r = self::sincronizar($desde, $hoy);
        } catch (RuntimeException $e) {
            echo '  ' . $e->getMessage() . "\n";
            return 0;
        }
        // Deja en el registro del worker la hora en que aparecio cada valor nuevo: asi se sabe a que hora publica el BCRP
        foreach (Db::consultar('SELECT fecha, compra, venta FROM tipo_cambio WHERE moneda = ? AND creado >= ? ORDER BY fecha', array(self::MONEDA, $inicio)) as $n) {
            echo '  valor nuevo para ' . $n['fecha'] . ': compra ' . self::texto($n['compra']) . ', venta ' . self::texto($n['venta']) . "\n";
        }
        return $r['nuevas'] + $r['actualizadas'];
    }

    // ------------------------------------------------------------------ consulta (API)
    public static function vista(array $f, $provisional = false, $fechaPedida = null)
    {
        $d = array(
            'fecha' => $provisional ? $fechaPedida : $f['fecha'],
            'moneda' => self::MONEDA,
            'moneda_destino' => self::DESTINO,
            'compra' => self::aNumero($f['compra']),
            'venta' => self::aNumero($f['venta']),
            'fuente' => $f['fuente'],
            'cierre_sbs' => $f['cierre_sbs'],
            'provisional' => (bool) $provisional,
            'actualizado' => date('c', strtotime($f['actualizado'])),
        );
        if ($provisional) {
            $d['fecha_valor'] = $f['fecha'];
        }
        return $d;
    }

    private static function ultimoDisponible($fecha)
    {
        return Db::uno('SELECT * FROM tipo_cambio WHERE moneda = ? AND fecha <= ? ORDER BY fecha DESC LIMIT 1', array(self::MONEDA, $fecha));
    }

    /**
     * Valor de una fecha. Si la fecha es pasada y falta, se intenta completar desde el proveedor (como mucho cada 30 s).
     * @throws ApiError 404 si no hay valor publicado y no se pidio provisional
     */
    public static function consultar($fecha, $provisional = false)
    {
        $f = self::obtener($fecha);
        $hoy = date('Y-m-d');
        if (!$f && $fecha >= self::DESDE_MINIMO && $fecha <= self::sumarDias($hoy, 1)) {
            $ult = self::ajuste('tc_intento_consulta');
            if ($ult === '' || time() - (int) strtotime($ult) >= 30) {
                self::guardarAjuste('tc_intento_consulta', Db::ahora());
                try {
                    self::sincronizar(self::sumarDias($fecha, -5), min($hoy, self::sumarDias($fecha, 3)));
                } catch (RuntimeException $e) {
                    error_log('[tipo-cambio] ' . $e->getMessage());
                }
                $f = self::obtener($fecha);
            }
        }
        if ($f) {
            return self::vista($f);
        }
        $ult = self::ultimoDisponible($hoy);
        if ($provisional && $ult && $fecha > $ult['fecha'] && $fecha <= self::sumarDias($hoy, 1)) {
            return self::vista($ult, true, $fecha);
        }
        $det = array('fecha' => $fecha);
        if ($ult) {
            $det['ultimo_disponible'] = array('fecha' => $ult['fecha'], 'compra' => self::aNumero($ult['compra']), 'venta' => self::aNumero($ult['venta']));
        }
        $msg = $fecha > self::sumarDias($hoy, 1)
            ? 'Todavia no existe tipo de cambio para esa fecha: se publica el dia habil anterior por la noche.'
            : 'El tipo de cambio de esa fecha aun no esta publicado o no se pudo obtener. Reintente en unos minutos, o use provisional=true para recibir el ultimo valor publicado marcado como provisional.';
        throw new ApiError(404, 'tipo_cambio_no_publicado', $msg, $det);
    }

    /** Valores entre dos fechas (maximo 366 dias). Solo lo guardado: no consulta al proveedor. */
    public static function rango($desde, $hasta)
    {
        $filas = Db::consultar('SELECT * FROM tipo_cambio WHERE moneda = ? AND fecha >= ? AND fecha <= ? ORDER BY fecha', array(self::MONEDA, $desde, $hasta));
        $r = array();
        foreach ($filas as $f) {
            $r[] = self::vista($f);
        }
        return $r;
    }

    // ------------------------------------------------------------------ peticiones HTTP (GET /v1/tipo-cambio...)
    private static function parametro($nombre)
    {
        return (isset($_GET[$nombre]) && is_string($_GET[$nombre])) ? trim($_GET[$nombre]) : null;
    }

    private static function booleano($nombre)
    {
        $v = self::parametro($nombre);
        return $v !== null && in_array(strtolower($v), array('1', 'true', 'si', 'yes'), true);
    }

    /** GET /v1/tipo-cambio[/{fecha}|/rango|/convertir]. Responde y termina. */
    public static function atender($sub)
    {
        $v = new Validador();
        $m = self::parametro('moneda');
        if ($m !== null && strtoupper($m) !== self::MONEDA) {
            $v->error('moneda', 'por ahora solo USD (dolar estadounidense contra PEN)');
        }
        $hoy = date('Y-m-d');
        $fecha = null;
        if ($sub !== 'rango') {
            $fecha = self::parametro('fecha');
            if ($sub !== null && $sub !== 'convertir') {
                $fecha = $sub; // /tipo-cambio/2026-12-17
            }
            if ($fecha === null || $fecha === '') {
                $fecha = $hoy;
            } elseif (!self::fechaValida($fecha)) {
                $v->error('fecha', 'formato AAAA-MM-DD (ej. 2026-12-17)');
            }
        }
        if ($sub === 'rango') {
            $d = self::parametro('desde');
            $h = self::parametro('hasta');
            if ($d === null || !self::fechaValida($d)) {
                $v->error('desde', 'obligatorio, formato AAAA-MM-DD');
            }
            if ($h === null || !self::fechaValida($h)) {
                $v->error('hasta', 'obligatorio, formato AAAA-MM-DD');
            }
            if (!$v->lista() && ($d > $h || (strtotime($h) - strtotime($d)) / 86400 > 365)) {
                $v->error('hasta', 'debe ser igual o posterior a desde, con un maximo de 366 dias');
            }
            $v->lanzarSiHayErrores();
            $items = self::rango($d, $h);
            Respuesta::ok(array('desde' => $d, 'hasta' => $h, 'moneda' => self::MONEDA, 'moneda_destino' => self::DESTINO, 'total' => count($items), 'items' => $items));
        }
        if ($sub === 'convertir') {
            $monto = self::parametro('monto');
            $de = strtoupper((string) self::parametro('de'));
            $a = strtoupper((string) self::parametro('a'));
            $tipo = self::parametro('tipo') !== null ? strtolower(self::parametro('tipo')) : 'venta';
            if ($monto === null || !preg_match('/^\d{1,12}(\.\d{1,4})?$/', $monto)) {
                $v->error('monto', 'obligatorio: numero positivo con hasta 4 decimales');
            }
            if (!in_array($de, array('USD', 'PEN'), true)) {
                $v->error('de', 'USD o PEN');
            }
            if (!in_array($a, array('USD', 'PEN'), true) || $a === $de) {
                $v->error('a', 'USD o PEN, distinta de "de"');
            }
            if (!in_array($tipo, array('compra', 'venta'), true)) {
                $v->error('tipo', 'compra o venta (por defecto venta)');
            }
            $v->lanzarSiHayErrores();
            $r = self::consultar($fecha, self::booleano('provisional'));
            $tc = self::aEntero($r[$tipo]);
            $m4 = (int) round(((float) $monto) * self::ESCALA);
            $res4 = $de === 'USD' ? ($m4 * $tc) / self::ESCALA : ($m4 * self::ESCALA) / $tc;
            Respuesta::ok(array('fecha' => $r['fecha'], 'monto' => (float) $monto, 'de' => $de, 'a' => $a, 'tipo' => $tipo, 'tipo_cambio' => $r[$tipo],
                'resultado' => round($res4 / self::ESCALA, 2), 'fuente' => $r['fuente'], 'provisional' => $r['provisional']));
        }
        $v->lanzarSiHayErrores();
        Respuesta::ok(self::consultar($fecha, self::booleano('provisional')));
    }

    // ------------------------------------------------------------------ registro manual (panel del operador)
    /**
     * Registra o corrige a mano el valor de una fecha, con trazabilidad. @return array fila resultante
     * @throws InvalidArgumentException con el motivo, para mostrarlo en el panel
     */
    public static function registrarManual($fecha, $compra, $venta, $motivo, $usuario, $confirmarSalto = false)
    {
        if (!self::fechaValida($fecha) || $fecha < self::DESDE_MINIMO || $fecha > self::sumarDias(date('Y-m-d'), 7)) {
            throw new InvalidArgumentException('La fecha no es valida (formato AAAA-MM-DD, no mas de 7 dias en el futuro).');
        }
        $c = self::aEntero($compra);
        $v = self::aEntero($venta);
        if ($c === null || $v === null) {
            throw new InvalidArgumentException('Compra y venta deben ser numeros con hasta 4 decimales (ej. 3.471).');
        }
        if ($c < 5000 || $v > 200000) {
            throw new InvalidArgumentException('Los valores estan fuera de lo razonable (entre 0.5 y 20 soles por dolar).');
        }
        if ($v < $c) {
            throw new InvalidArgumentException('La venta no puede ser menor que la compra.');
        }
        $motivo = trim((string) $motivo);
        if (mb_strlen($motivo, 'UTF-8') < 5 || mb_strlen($motivo, 'UTF-8') > 300 || preg_match('/[\x00-\x1F\x7F]/', $motivo)) {
            throw new InvalidArgumentException('Indique el motivo del registro manual (entre 5 y 300 caracteres).');
        }
        $vecino = self::ultimoDisponible(self::sumarDias($fecha, -1));
        if ($vecino && !$confirmarSalto && abs($v - (int) $vecino['venta']) > 0.03 * (int) $vecino['venta']) {
            throw new InvalidArgumentException('La venta difiere mas de 3 % del valor de ' . $vecino['fecha'] . ' (' . self::texto($vecino['venta']) . '). Si es correcto, marque la casilla de confirmacion.');
        }
        return Db::transaccion(function () use ($fecha, $c, $v, $motivo, $usuario) {
            $actual = TipoCambio::obtener($fecha);
            if ($actual) {
                Db::ejecutar('UPDATE tipo_cambio SET compra = ?, venta = ?, fuente = ?, cierre_sbs = NULL, registrado_por = ?, nota = ?, actualizado = ? WHERE id = ?',
                    array($c, $v, 'MANUAL', mb_substr((string) $usuario, 0, 190, 'UTF-8'), $motivo, Db::ahora(), $actual['id']));
            } else {
                Db::ejecutar('INSERT INTO tipo_cambio (fecha, moneda, compra, venta, fuente, cierre_sbs, registrado_por, nota, creado, actualizado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    array($fecha, TipoCambio::MONEDA, $c, $v, 'MANUAL', null, mb_substr((string) $usuario, 0, 190, 'UTF-8'), $motivo, Db::ahora(), Db::ahora()));
            }
            TipoCambio::registrarCambio($fecha, $actual, $c, $v, 'MANUAL', $usuario, $motivo);
            return TipoCambio::obtener($fecha);
        });
    }

    /** (publico solo para usarse dentro de la transaccion) */
    public static function registrarCambio($fecha, $antes, $c, $v, $fuente, $usuario, $motivo)
    {
        self::anotar($fecha, $antes ? $antes : array(), $c, $v, $fuente, $usuario, $motivo);
    }

    /** Descarta el valor manual de una fecha y vuelve a descargar el automatico. @throws InvalidArgumentException|RuntimeException */
    public static function restaurarAutomatico($fecha, $usuario)
    {
        $actual = self::obtener($fecha);
        if (!$actual || $actual['fuente'] !== 'MANUAL') {
            throw new InvalidArgumentException('Esa fecha no tiene un valor manual.');
        }
        $filas = self::expandir(self::cierres(self::sumarDias($fecha, -12), min(date('Y-m-d'), $fecha)));
        if (!isset($filas[$fecha])) {
            throw new RuntimeException('El proveedor todavia no publica el valor de esa fecha; se conserva el manual.');
        }
        $f = $filas[$fecha];
        Db::transaccion(function () use ($fecha, $actual, $f, $usuario) {
            Db::ejecutar('UPDATE tipo_cambio SET compra = ?, venta = ?, fuente = ?, cierre_sbs = ?, registrado_por = ?, nota = NULL, actualizado = ? WHERE id = ?',
                array($f[0], $f[1], 'SUNAT', $f[2], 'BCRP', Db::ahora(), $actual['id']));
            TipoCambio::registrarCambio($fecha, $actual, $f[0], $f[1], 'SUNAT', $usuario, 'Se volvio al valor automatico');
        });
        return self::obtener($fecha);
    }

    // ------------------------------------------------------------------ estado (panel)
    public static function estado()
    {
        $hoy = date('Y-m-d');
        $ult = self::ajuste('tc_ok');
        $err = self::ajuste('tc_error');
        return array('hoy' => self::obtener($hoy), 'manana' => self::obtener(self::sumarDias($hoy, 1)),
            'ultima_descarga' => $ult, 'error' => $err, 'total' => (int) Db::uno('SELECT COUNT(*) AS n FROM tipo_cambio WHERE moneda = ?', array(self::MONEDA))['n']);
    }
}
