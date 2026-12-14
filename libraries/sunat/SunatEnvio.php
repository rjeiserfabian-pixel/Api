<?php
/**
 * Envio a los servicios de SUNAT (antes eran scripts web en ws_sunat/, llamados por HTTP
 * con la clave SOL en la URL y accesibles para cualquiera).
 *
 * Cada metodo devuelve el MISMO texto que imprimia su script, para que post.php, baja.php,
 * resumen.php, etc. y la API v1 sigan interpretando las respuestas igual. Una cadena vacia
 * significa "SUNAT no respondio algo utilizable" (el detalle queda en el log de errores).
 *
 *   $modo  '1' = produccion, cualquier otro = beta (las guias no tienen beta)
 *   $base  direccion publica de la instalacion, para armar los enlaces a XML/CDR
 */
require_once __DIR__ . '/../pclzip/pclzip.lib.php';

class SunatSoapClient extends SoapClient
{
    public $sobre = '';

    #[\ReturnTypeWillChange]
    public function __doRequest($request, $location, $action, $version, $one_way = 0)
    {
        $dom = new DOMDocument('1.0');
        $dom->loadXML($this->sobre);
        return parent::__doRequest($dom->saveXML(), $location, $action, $version);
    }
}

class SunatEnvio
{
    const CPE_BETA = 'https://e-beta.sunat.gob.pe/ol-ti-itcpfegem-beta/billService';
    const CPE_PROD = 'https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService';
    const OTROS_BETA = 'https://e-beta.sunat.gob.pe/ol-ti-itemision-otroscpe-gem-beta/billService';
    const OTROS_PROD = 'https://e-factura.sunat.gob.pe/ol-ti-itemision-otroscpe-gem/billService';
    const GRE_TOKEN = 'https://api-seguridad.sunat.gob.pe/v1/clientessol/%s/oauth2/token/';
    const GRE_ENVIO = 'https://api-cpe.sunat.gob.pe/v1/contribuyente/gem/comprobantes/';

    // Guias, modo "2": servidor de PRUEBAS de Nubefact (un tercero, NO es SUNAT). Credenciales publicas de prueba.
    const GRE_PRUEBA_URL = 'https://gre-test.nubefact.com/v1';
    const GRE_PRUEBA_RUC = '20161515648';
    const GRE_PRUEBA_USUARIO = 'MODDATOS';
    const GRE_PRUEBA_CLAVE = 'MODDATOS';
    const GRE_PRUEBA_ID = 'test-85e5b0ae-255c-4891-a595-0b98c65c9854';
    const GRE_PRUEBA_SECRETO = 'test-Hty/M6QshYvPgItX2P0+Kw==';

    /** Direcciones de la API de guias segun el modo. */
    public static function urlsGre($modo)
    {
        if ((string) $modo === '2') {
            return array(self::GRE_PRUEBA_URL . '/clientessol/%s/oauth2/token/', self::GRE_PRUEBA_URL . '/contribuyente/gem/comprobantes/');
        }
        return array(self::GRE_TOKEN, self::GRE_ENVIO);
    }

    /** Factura, boleta, notas y liquidacion de compra (sendBill). */
    public static function comprobante($nombre, $modo, $ruc, $usuario, $clave, $base)
    {
        return self::proteger('comprobante', function () use ($nombre, $modo, $ruc, $usuario, $clave, $base) {
            $ruta = self::carpeta('FIRMA/');
            $rutaCdr = self::carpeta('CDR/');
            if (!file_exists($ruta . $nombre . '.xml') || filesize($ruta . $nombre . '.xml') == 0) {
                return 'XML invalido o vacio: ' . $nombre . '.xml';
            }
            $contenidoZip = self::comprimir($ruta, $nombre);
            $cuerpo = '<ser:sendBill><fileName>' . $nombre . '.zip</fileName><contentFile>' . base64_encode($contenidoZip) . '</contentFile></ser:sendBill>';
            $result = self::curlSoap($modo == 1 ? self::CPE_PROD . '?wsdl' : self::CPE_BETA, self::sobreSimple($ruc . $usuario, $clave, $cuerpo));

            if (strpos((string) $result, 'faultcode') !== false && strpos($result, 'faultstring') !== false) {
                return self::errorSoap($result);
            }
            $respuesta = self::guardarCdr($result, $rutaCdr, $nombre);
            if ($respuesta !== null) {
                return $respuesta;
            }
            $resultado = array();
            $cdr = self::leerCdr($rutaCdr . 'R-' . $nombre . '.xml');
            if ($cdr) {
                $general = $base . '/files/facturacion_electronica/';
                $hash = (array) self::firma($ruta . $nombre . '.xml');
                $resultado = array(
                    'error' => 'false',
                    'respuesta_sunat_codigo' => $cdr[0],
                    'respuesta_sunat_descripcion' => $cdr[1],
                    'ruta_xml' => $general . 'FIRMA/' . $nombre . '.xml',
                    'ruta_cdr' => $general . 'CDR/R-' . $nombre . '.xml',
                    'ruta_pdf' => $general . 'PDF/' . $nombre . '.pdf',
                    'codigo_hash' => $hash[0],
                    'xml_base_64' => base64_encode($contenidoZip),
                    'cdr_base_64' => base64_encode(file_get_contents($rutaCdr . 'R-' . $nombre . '.zip')),
                );
            }
            @unlink($rutaCdr . 'R-' . $nombre . '.zip');
            return json_encode($resultado);
        });
    }

    /** Comprobante de retencion. */
    public static function retencion($nombre, $modo, $ruc, $usuario, $clave, $base)
    {
        return self::proteger('retencion', function () use ($nombre, $modo, $ruc, $usuario, $clave, $base) {
            $ruta = self::carpeta('FIRMA/');
            $rutaCdr = self::carpeta('CDR/');
            $contenidoZip = self::comprimir($ruta, $nombre);
            $cuerpo = '<ser:sendBill>
        <fileName>' . $nombre . '.zip</fileName>
        <contentFile>' . base64_encode($contenidoZip) . '</contentFile>
    </ser:sendBill>';
            $result = self::curlSoap(self::otros($modo), self::sobreConTipo($ruc . $usuario, $clave, $cuerpo));
            $respuesta = self::guardarCdr($result, $rutaCdr, $nombre);
            if ($respuesta !== null) {
                return $respuesta;
            }
            $resultado = array();
            $cdr = self::leerCdr($rutaCdr . 'R-' . $nombre . '.xml');
            if ($cdr) {
                $general = $base . '/files/facturacion_electronica/';
                $resultado = array(
                    'respuesta_sunat_codigo' => $cdr[0],
                    'respuesta_sunat_descripcion' => $cdr[1],
                    'ruta_xml' => $general . 'FIRMA/' . $nombre . '.xml',
                    'ruta_cdr' => $general . 'CDR/R-' . $nombre . '.xml',
                    'codigo_hash' => self::firma($ruta . $nombre . '.xml'),
                    'xml_base_64' => base64_encode($contenidoZip),
                    'cdr_base_64' => base64_encode(file_get_contents($rutaCdr . 'R-' . $nombre . '.zip')),
                );
            }
            @unlink($rutaCdr . 'R-' . $nombre . '.zip');
            return json_encode($resultado);
        });
    }

    /** Resumen diario de boletas (sendSummary): devuelve el ticket. */
    public static function resumen($nombre, $modo, $ruc, $usuario, $clave)
    {
        return self::proteger('resumen', function () use ($nombre, $modo, $ruc, $usuario, $clave) {
            $ruta = self::carpeta('RESUMEN/FIRMA/');
            $contenidoZip = self::comprimir($ruta, $nombre);
            $cuerpo = '<ser:sendSummary>
            <fileName>' . $nombre . '.zip</fileName>
            <contentFile>' . base64_encode($contenidoZip) . '</contentFile>
        </ser:sendSummary>';
            $xml = self::xml(self::soap($modo, self::sobreSimple($ruc . $usuario, $clave, $cuerpo)));
            $ticket = (array) self::ultimo($xml, '//ticket');
            return json_encode($ticket[0], JSON_NUMERIC_CHECK);
        });
    }

    /** Consulta del ticket de un resumen diario (getStatus). */
    public static function ticketResumen($nombre, $modo, $ruc, $usuario, $clave, $ticket, $base)
    {
        return self::proteger('ticketResumen', function () use ($nombre, $modo, $ruc, $usuario, $clave, $ticket, $base) {
            $ruta = self::carpeta('RESUMEN/CDR/');
            $cuerpo = '<ser:getStatus><ticket>' . $ticket . '</ticket></ser:getStatus>';
            $xml = self::xml(self::soap($modo, self::sobreSimple($ruc . $usuario, $clave, $cuerpo)));

            $zip = $ruta . 'R-' . $nombre . '.zip';
            file_put_contents($zip, base64_decode((string) self::ultimo($xml, '//content')));
            $archivo = new PclZip($zip);
            if ($archivo->extract(PCLZIP_OPT_PATH, $ruta) == 0) {
                return 'Error : ' . $archivo->errorInfo(true);
            }
            $cdr = self::leerCdr($ruta . 'R-' . $nombre . '.xml');
            $general = $base . '/files/facturacion_electronica/RESUMEN/';
            return json_encode(array(
                'param_ver' => $cdr ? $cdr[0] : null,
                'mensaje' => $cdr ? $cdr[1] : null,
                'ruta_cdr' => $general . 'CDR/R-' . $nombre . '.xml',
                'ruta_xml' => $general . 'FIRMA/' . $nombre . '.xml',
                'success' => true,
                'error_mensaje' => '',
                'error_existe' => 0,
            ), JSON_UNESCAPED_UNICODE);
        });
    }

    /** Comunicacion de baja (sendSummary): devuelve el ticket. */
    public static function baja($nombre, $modo, $ruc, $usuario, $clave)
    {
        return self::proteger('baja', function () use ($nombre, $modo, $ruc, $usuario, $clave) {
            $ruta = self::carpeta('BAJA/FIRMA/');
            $contenidoZip = self::comprimir($ruta, $nombre);
            $cuerpo = '<ser:sendSummary><fileName>' . $nombre . '.zip</fileName><contentFile>' . base64_encode($contenidoZip) . '</contentFile></ser:sendSummary>';
            try {
                $result = self::soap($modo, self::sobreSimple($ruc . $usuario, $clave, $cuerpo));
            } catch (Exception $e) {
                return json_encode(array('error' => $e->getMessage()));
            }
            $ticket = self::ultimo(self::xml($result), '//ticket');
            return json_encode(array(
                'param_ver' => $ticket, 'mensaje' => null, 'success' => true,
                'error_mensaje' => '', 'error_existe' => 0, 'ticket' => $ticket,
            ), JSON_UNESCAPED_UNICODE);
        });
    }

    /** Consulta del ticket de una comunicacion de baja (getStatus). */
    public static function ticketBaja($modo, $ruc, $usuario, $clave, $ticket, $base)
    {
        return self::proteger('ticketBaja', function () use ($modo, $ruc, $usuario, $clave, $ticket, $base) {
            $url = $modo == 1 ? self::OTROS_PROD : self::CPE_BETA;
            return self::estadoTicket($url, self::sobreSimple($ruc . $usuario, $clave, self::getStatus($ticket)), $ticket,
                self::carpeta('BAJA/CDR/'), $base . '/files/facturacion_electronica/BAJA/CDR/', 0);
        });
    }

    /** Reversion de retenciones (sendSummary): devuelve el ticket. */
    public static function reversion($nombre, $modo, $ruc, $usuario, $clave)
    {
        return self::proteger('reversion', function () use ($nombre, $modo, $ruc, $usuario, $clave) {
            $ruta = self::carpeta('REVERSION/FIRMA/');
            $contenidoZip = self::comprimir($ruta, $nombre);
            $cuerpo = '<ser:sendSummary>
        <fileName>' . $nombre . '.zip</fileName>
        <contentFile>' . base64_encode($contenidoZip) . '</contentFile>
    </ser:sendSummary>';
            $xml = self::xml(self::curlSoap(self::otros($modo), self::sobreConTipo($ruc . $usuario, $clave, $cuerpo)));
            $ticket = (array) self::ultimo($xml, '//ticket');
            return json_encode($ticket[0], JSON_NUMERIC_CHECK);
        });
    }

    /** Consulta del ticket de una reversion (getStatus). */
    public static function ticketReversion($modo, $ruc, $usuario, $clave, $ticket, $base)
    {
        return self::proteger('ticketReversion', function () use ($modo, $ruc, $usuario, $clave, $ticket, $base) {
            return self::estadoTicket(self::otros($modo), self::sobreConTipo($ruc . $usuario, $clave, self::getStatus($ticket)), $ticket,
                self::carpeta('REVERSION/CDR/'), $base . '/files/facturacion_electronica/REVERSION/CDR/', 1);
        });
    }

    /** Guia de remision (API REST GRE con OAuth). OJO: no existe entorno beta, lo que se envia queda emitido. */
    public static function guia($nombre, $ruc, $usuario, $clave, $clientId, $clientSecret, $base, $modo = '1')
    {
        return self::proteger('guia', function () use ($nombre, $ruc, $usuario, $clave, $clientId, $clientSecret, $base, $modo) {
            if ((string) $modo === '2') { // nunca se mandan credenciales reales al servidor de pruebas
                $usuario = self::GRE_PRUEBA_USUARIO;
                $clave = self::GRE_PRUEBA_CLAVE;
                $clientId = self::GRE_PRUEBA_ID;
                $clientSecret = self::GRE_PRUEBA_SECRETO;
            }
            list($urlToken, $urlEnvio) = self::urlsGre($modo);
            if ($clientId === '' || $clientSecret === '') {
                return self::errorGre('GRE_CREDENTIALS_MISSING', 'SUNAT exige usar el nuevo sistema GRE. Las credenciales GRE (gre_client_id y gre_client_secret) son obligatorias. Obténgalas en SUNAT SOL → Gestión de Credenciales de API.');
            }
            $ruta = self::carpeta('GUIA/FIRMA/');
            $rutaCdr = self::carpeta('GUIA/CDR/');
            if (!file_exists($ruta . $nombre . '.xml') || filesize($ruta . $nombre . '.xml') == 0) {
                return self::errorGre('FILE_ERROR', 'XML vacío.');
            }
            $contenidoZip = self::comprimir($ruta, $nombre);

            list($token, $error, $http) = self::tokenGre($urlToken, $clientId, $clientSecret, $ruc, $usuario, $clave);
            if ($token === null) {
                return self::errorGre('OAUTH_ERROR (HTTP ' . $http . ')', 'Error al obtener token OAuth: ' . $error);
            }

            $zip = $contenidoZip;
            $zip64 = base64_encode($zip);
            $r = self::enviarGre($urlEnvio, $nombre, $token, $zip64, hash('sha256', $zip));
            file_put_contents($rutaCdr . 'debug_rest_response.json', json_encode($r));

            $general = $base . '/files/facturacion_electronica/GUIA/';
            if (isset($r['numTicket']) && $r['numTicket'] != '') {
                $resultado = array(
                    'error' => 'false',
                    'respuesta_sunat_codigo' => 'TICKET_GENERADO',
                    'respuesta_sunat_descripcion' => 'Documento GRE enviado correctamente. SUNAT devolvio ticket para consulta posterior.',
                    'num_ticket' => $r['numTicket'],
                    'fecha_recepcion' => isset($r['fecRecepcion']) ? $r['fecRecepcion'] : '',
                    'ruta_xml' => $general . 'FIRMA/' . $nombre . '.xml',
                    'codigo_hash' => (string) self::firma($ruta . $nombre . '.xml'),
                    'xml_base_64' => $zip64,
                    'respuesta_sunat' => $r,
                );
            } elseif (isset($r['codRespuesta']) && ($r['codRespuesta'] === '0' || $r['codRespuesta'] === '98')) {
                $cdr64 = '';
                if (!empty($r['arcCdr'])) {
                    $zipCdr = $rutaCdr . 'R-' . $nombre . '.zip';
                    file_put_contents($zipCdr, base64_decode($r['arcCdr']));
                    $cdr64 = $r['arcCdr'];
                    $archivo = new PclZip($zipCdr);
                    $archivo->extract(PCLZIP_OPT_PATH, $rutaCdr);
                }
                $resultado = array(
                    'error' => 'false',
                    'respuesta_sunat_codigo' => $r['codRespuesta'],
                    'respuesta_sunat_descripcion' => isset($r['excCdr']) ? 'Aceptado con obs: ' . $r['excCdr'] : 'Aceptado correctamente.',
                    'ruta_xml' => $general . 'FIRMA/' . $nombre . '.xml',
                    'ruta_cdr' => $general . 'CDR/R-' . $nombre . '.xml',
                    'codigo_hash' => (string) self::firma($ruta . $nombre . '.xml'),
                    'xml_base_64' => $zip64,
                    'cdr_base_64' => $cdr64,
                );
            } else {
                if (isset($r['error'])) {
                    $desc = isset($r['error_description']) ? $r['error_description'] : json_encode($r);
                    $codigo = $r['error'];
                } elseif (isset($r['message']) || isset($r['status'])) {
                    $desc = json_encode($r);
                    $codigo = 'REST_HTTP_' . (isset($r['http_code']) ? $r['http_code'] : (isset($r['status']) ? $r['status'] : 'ERROR'));
                } else {
                    $desc = isset($r['desRespuesta']) ? $r['desRespuesta'] : json_encode($r);
                    $codigo = isset($r['codRespuesta']) ? $r['codRespuesta'] : 'REST_ERROR';
                }
                $resultado = array(
                    'error' => 'true',
                    'respuesta_sunat_codigo' => $codigo,
                    'respuesta_sunat_descripcion' => $desc,
                    'debug_rest' => array(
                        'http_code' => isset($r['http_code']) ? $r['http_code'] : '',
                        'request_url' => isset($r['request_url']) ? $r['request_url'] : '',
                        'jwt_payload' => isset($r['jwt_payload']) ? $r['jwt_payload'] : null,
                        'intentos' => isset($r['debug_intentos']) ? $r['debug_intentos'] : array(),
                    ),
                );
            }
            if ((string) $modo === '2') { // que nadie confunda una prueba con una guia emitida
                $detalle = $resultado['respuesta_sunat_codigo'] === 'TICKET_GENERADO' ? 'Ticket generado; consultelo para ver el resultado.' : $resultado['respuesta_sunat_descripcion'];
                $resultado['respuesta_sunat_descripcion'] = 'PRUEBA en servidor de Nubefact (sin validez ante SUNAT). ' . $detalle;
                $resultado['servidor_pruebas'] = true;
            }
            return json_encode($resultado);
        });
    }

    // ------------------------------------------------------------------ piezas comunes

    /** Ejecuta un envio; cualquier fallo se registra y devuelve '' (como antes hacia el script al caerse). */
    private static function proteger($operacion, Closure $envio)
    {
        @set_time_limit(150);
        try {
            return $envio();
        } catch (Exception $e) {
            error_log('[sunat] ' . $operacion . ': ' . $e->getMessage());
        } catch (Error $e) {
            error_log('[sunat] ' . $operacion . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        }
        return '';
    }

    private static function carpeta($sub)
    {
        return str_replace('\\', '/', dirname(__DIR__, 2)) . '/files/facturacion_electronica/' . $sub;
    }

    /** Crea de nuevo el ZIP (nunca se reutiliza uno de un envio anterior). */
    /**
     * Devuelve el ZIP del XML (contenido binario). Se arma en una carpeta temporal unica: reutilizar la
     * misma ruta falla en Windows, donde un ZIP recien borrado puede seguir retenido (antivirus) y
     * volver a crearlo da "Permission denied" (p. ej. al corregir y reenviar un comprobante rechazado).
     */
    private static function comprimir($ruta, $nombre)
    {
        $temporal = sys_get_temp_dir() . '/sunat_' . bin2hex(random_bytes(8));
        if (!mkdir($temporal, 0700)) {
            throw new RuntimeException('ZIP ERROR: no se pudo crear la carpeta temporal');
        }
        $rutaZip = $temporal . '/' . $nombre . '.zip';
        $zip = new PclZip($rutaZip);
        $ok = $zip->add($ruta . $nombre . '.xml', PCLZIP_OPT_REMOVE_ALL_PATH) != 0;
        $contenido = $ok ? file_get_contents($rutaZip) : false;
        @unlink($rutaZip);
        @rmdir($temporal);
        if ($contenido === false) {
            throw new RuntimeException('ZIP ERROR: ' . $zip->errorInfo(true));
        }
        return $contenido;
    }

    private static function otros($modo)
    {
        return $modo == 1 ? self::OTROS_PROD : self::OTROS_BETA;
    }

    private static function getStatus($ticket)
    {
        return '<ser:getStatus>
        <ticket>' . $ticket . '</ticket>
    </ser:getStatus>';
    }

    private static function sobreSimple($usuario, $clave, $cuerpo)
    {
        return '<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ser="http://service.sunat.gob.pe" xmlns:wsse="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd">
 <soapenv:Header>
     <wsse:Security>
         <wsse:UsernameToken>
             <wsse:Username>' . self::escapar($usuario) . '</wsse:Username>
             <wsse:Password>' . self::escapar($clave) . '</wsse:Password>
         </wsse:UsernameToken>
     </wsse:Security>
 </soapenv:Header>
 <soapenv:Body>
     ' . $cuerpo . '
 </soapenv:Body>
</soapenv:Envelope>';
    }

    /** Variante que usan retenciones y reversiones (clave con Type=PasswordText). */
    private static function sobreConTipo($usuario, $clave, $cuerpo)
    {
        return '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ser="http://service.sunat.gob.pe" xmlns:wsse="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd">
<soapenv:Header>
    <wsse:Security>
        <wsse:UsernameToken>
            <wsse:Username>' . self::escapar($usuario) . '</wsse:Username>
            <wsse:Password Type="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-username-token-profile-1.0#PasswordText">' . self::escapar($clave) . '</wsse:Password>
        </wsse:UsernameToken>
    </wsse:Security>
</soapenv:Header>
<soapenv:Body>
    ' . $cuerpo . '
</soapenv:Body>
</soapenv:Envelope>';
    }

    private static function escapar($texto)
    {
        return htmlspecialchars($texto, ENT_NOQUOTES | ENT_XML1, 'UTF-8');
    }

    /** Envio por SoapClient (resumen y baja): en produccion la direccion sale del WSDL local. */
    private static function soap($modo, $sobre)
    {
        $wsdl = $modo == 1 ? __DIR__ . '/wsdl/billService.wsdl' : self::CPE_BETA . '?wsdl';
        $cliente = new SunatSoapClient($wsdl, array('trace' => true));
        $cliente->sobre = $sobre;
        $cliente->__soapCall('sendBill', array());
        return $cliente->__getLastResponse();
    }

    private static function curlSoap($url, $sobre)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            // TODO: activar la verificacion SSL (requiere configurar curl.cainfo en el servidor)
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPAUTH => CURLAUTH_ANY,
            CURLOPT_TIMEOUT => 100,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $sobre,
            CURLOPT_HTTPHEADER => array(
                'Content-type: text/xml;charset="utf-8"',
                'Accept: text/xml',
                'Accept-Header: application/xml+',
                'Cache-Control: no-cache',
                'Pragma: no-cache',
                'SOAPAction: urn:sendBill',
                'Content-length: ' . strlen($sobre),
            ),
        ));
        $result = curl_exec($ch);
        if ($result === false) {
            error_log('[sunat] sin respuesta de ' . $url . ': ' . curl_error($ch));
        }
        curl_close($ch);
        return $result;
    }

    private static function xml($texto)
    {
        $previo = libxml_use_internal_errors(true);
        $xml = simplexml_load_string((string) $texto);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);
        if ($xml === false) {
            throw new RuntimeException('SUNAT devolvio una respuesta que no es XML: ' . substr((string) $texto, 0, 300));
        }
        return $xml;
    }

    /** Ultimo nodo que cumple la ruta XPath, o null. */
    private static function ultimo(SimpleXMLElement $xml, $ruta)
    {
        $nodos = $xml->xpath($ruta);
        return $nodos ? $nodos[count($nodos) - 1] : null;
    }

    /** Guarda y descomprime el CDR de una respuesta sendBill. Devuelve null si todo fue bien, o el texto de error. */
    private static function guardarCdr($result, $rutaCdr, $nombre)
    {
        $contenido = self::ultimo(self::xml($result), '//applicationResponse');
        $zip = $rutaCdr . 'R-' . $nombre . '.zip';
        file_put_contents($zip, base64_decode((string) $contenido));
        $archivo = new PclZip($zip);
        if ($archivo->extract(PCLZIP_OPT_PATH, $rutaCdr) == 0) {
            return 'Error : ' . $archivo->errorInfo(true);
        }
        return null;
    }

    /** array(codigo, descripcion) del CDR, o null si no existe el archivo. */
    private static function leerCdr($archivo)
    {
        if (!file_exists($archivo)) {
            return null;
        }
        $xml = new SimpleXMLElement($archivo, 0, true);
        $ns = $xml->getDocNamespaces();
        $respuesta = $xml->children($ns['cac'])->DocumentResponse->children($ns['cac'])->children($ns['cbc']);
        return array(trim($respuesta->ResponseCode), trim($respuesta->Description));
    }

    private static function firma($archivo)
    {
        return file_exists($archivo) ? self::ultimo(simplexml_load_file($archivo), '//ds:DigestValue') : null;
    }

    private static function errorSoap($result)
    {
        try {
            $xml = self::xml($result);
        } catch (RuntimeException $e) {
            return json_encode(array(
                'error' => 'true', 'respuesta_sunat_codigo' => 'PARSE_ERROR',
                'respuesta_sunat_descripcion' => 'No se pudo leer la respuesta de error de SUNAT.', 'raw_response' => $result,
            ));
        }
        return json_encode(array(
            'error' => 'true',
            'respuesta_sunat_codigo' => trim((string) self::ultimo($xml, '//faultcode')),
            'respuesta_sunat_descripcion' => trim((string) self::ultimo($xml, '//faultstring')),
        ));
    }

    /** getStatus por cURL (bajas y reversiones): devuelve el estado o, si ya termino, lo que dice el CDR. */
    private static function estadoTicket($url, $sobre, $ticket, $rutaCdr, $urlCdr, $indiceZip)
    {
        $xml = self::xml(self::curlSoap($url, $sobre));
        $estado = self::ultimo($xml, '//statusCode');
        $contenido = self::ultimo($xml, '//content');

        if ($estado != '0' && $estado != '99') {
            return json_encode(array('statusCode' => $estado, 'content' => $contenido, 'neple' => 'abc'), JSON_UNESCAPED_UNICODE);
        }
        // $ticket llega desde la peticion: se limpia antes de usarlo como nombre de archivo
        $rutaZip = $rutaCdr . preg_replace('/[^A-Za-z0-9\-]/', '_', $ticket) . '.zip';
        file_put_contents($rutaZip, base64_decode((string) $contenido));

        $resultado = null;
        $zip = new ZipArchive();
        if ($zip->open($rutaZip) === true) {
            $zip->extractTo($rutaCdr);
            $indice = $indiceZip;
            if ($indice === 0 && $zip->getNameIndex(0) === 'dummy/') {
                $indice = 1;
            }
            $nombreCdr = $zip->getNameIndex($indice);
            if ($nombreCdr === false) {
                $nombreCdr = $zip->getNameIndex(0);
            }
            $zip->close();

            $resultado = array();
            $cdr = self::leerCdr($rutaCdr . $nombreCdr);
            if ($cdr) {
                $resultado = array('respuesta_sunat_codigo' => $cdr[0], 'respuesta_sunat_descripcion' => $cdr[1]);
            }
            $resultado['ruta_cdr'] = $urlCdr . $nombreCdr;
        }
        return json_encode($resultado, JSON_UNESCAPED_UNICODE);
    }

    private static function errorGre($codigo, $descripcion)
    {
        return json_encode(array('error' => 'true', 'respuesta_sunat_codigo' => $codigo, 'respuesta_sunat_descripcion' => $descripcion));
    }

    /** array(token|null, mensajeDeError, codigoHttp) */
    private static function tokenGre($urlToken, $clientId, $clientSecret, $ruc, $usuario, $clave)
    {
        $ch = curl_init(sprintf($urlToken, rawurlencode($clientId)));
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_POSTFIELDS => http_build_query(array(
                'grant_type' => 'password',
                'scope' => 'https://api-cpe.sunat.gob.pe',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'username' => $ruc . $usuario,
                'password' => $clave,
            ), '', '&', PHP_QUERY_RFC3986),
            CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
        ));
        $result = curl_exec($ch);
        $errorCurl = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($result === false) {
            return array(null, 'Error cURL: ' . $errorCurl, $http);
        }
        $data = json_decode($result, true);
        if (!isset($data['access_token'])) {
            return array(null, $result, $http);
        }
        return array($data['access_token'], '', $http);
    }

    private static function enviarGre($urlEnvio, $nombre, $token, $zip64, $hashZip)
    {
        $url = $urlEnvio . rawurlencode($nombre);
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_POSTFIELDS => json_encode(array('archivo' => array('nomArchivo' => $nombre . '.zip', 'arcGreZip' => $zip64, 'hashZip' => $hashZip))),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: API_SUNAT/1.0',
            ),
        ));
        $result = curl_exec($ch);
        $errorCurl = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($result === false) {
            $data = array('error' => 'CURL_ERROR', 'error_description' => $errorCurl);
        } else {
            $data = json_decode($result, true);
            if ($data === null) {
                $data = array('error' => 'PARSE_ERROR', 'error_description' => $result);
            }
        }
        $data['http_code'] = $http;
        $data['request_url'] = $url;
        $intentos = array(array('http_code' => $http, 'request_url' => $url, 'respuesta' => $data));

        $partes = explode('.', $token);
        $data['jwt_payload'] = count($partes) < 2 ? null : json_decode(base64_decode(strtr($partes[1], '-_', '+/')), true);
        $data['debug_intentos'] = $intentos;
        return $data;
    }
}
