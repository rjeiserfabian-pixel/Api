<?php
/** Documentacion completa: cada operacion con sus campos, ejemplos y respuestas. Sale de docs/openapi.json, para que no se desactualice. */
$activo = '/documentacion';
$titulo = 'Documentación · ' . $marca;
$descripcion = 'Guía de inicio y lista de operaciones de la API de facturación electrónica: autenticación, comprobantes, guías, webhooks y verificación.';
include __DIR__ . '/_cabecera.php';
require_once __DIR__ . '/_doc.php';
$sobre = 'Documentación';
$encabezado = 'Integre en minutos';
$bajada = 'Sin importar el lenguaje de su sistema: si puede enviar un JSON, puede facturar.';
include __DIR__ . '/_titulo.php';

$archivo = dirname(__DIR__, 2) . '/docs/openapi.json';
$spec = is_file($archivo) ? json_decode((string) file_get_contents($archivo), true) : null;
$spec = is_array($spec) ? $spec : array();

$grupos = array();
foreach (isset($spec['paths']) ? $spec['paths'] : array() as $ruta => $metodos) {
    foreach ($metodos as $metodo => $op) {
        if (!in_array($metodo, array('get', 'post', 'put', 'patch', 'delete'), true)) {
            continue;
        }
        $id = 'op-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($metodo . '-' . $ruta)), '-');
        $grupos[isset($op['tags'][0]) ? $op['tags'][0] : 'Otros'][$id] = array(strtoupper($metodo), $ruta, $op);
    }
}
// Ejemplo real de factura (el mismo formato de la referencia OpenAPI)
$venta = array(
    'cliente' => array('codigo_tipo_entidad' => '6', 'numero_documento' => '20987654321', 'razon_social_nombres' => 'CLIENTE S.A.C.', 'cliente_direccion' => 'AV. CLIENTE 456'),
    'venta' => array('tipo_documento_codigo' => '01', 'serie' => 'F001', 'numero' => '00000001', 'fecha_emision' => date('Y-m-d'), 'hora_emision' => '10:00:00',
        'fecha_vencimiento' => date('Y-m-d'), 'moneda_id' => 1, 'forma_pago_id' => 1, 'total_gravada' => 100, 'total_igv' => 18),
    'items' => array(array('codigo_producto' => 'PROD001', 'producto' => 'PRODUCTO DE EJEMPLO', 'codigo_sunat' => '50202201', 'cantidad' => 2, 'codigo_unidad' => 'NIU', 'precio_base' => 50, 'tipo_igv_codigo' => '10')),
);
$json = json_encode($venta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$u = $apiUrl . '/comprobantes';
$ejemplos = array(
    'curl' => array('cURL', "curl -X POST $u \\\n  -H \"Authorization: Bearer sk_test_SU_LLAVE\" \\\n  -H \"Content-Type: application/json\" \\\n  -H \"Idempotency-Key: venta-0001\" \\\n  -d @factura.json"),
    'php' => array('PHP', "<?php\n\$ch = curl_init('$u');\ncurl_setopt_array(\$ch, [\n    CURLOPT_POST => true,\n    CURLOPT_RETURNTRANSFER => true,\n    CURLOPT_HTTPHEADER => [\n        'Authorization: Bearer sk_test_SU_LLAVE',\n        'Content-Type: application/json',\n        'Idempotency-Key: venta-0001',\n    ],\n    CURLOPT_POSTFIELDS => file_get_contents('factura.json'),\n]);\n\$respuesta = json_decode(curl_exec(\$ch), true);\necho \$respuesta['ok'] ? \$respuesta['data']['estado'] : \$respuesta['error']['message'];"),
    'js' => array('JavaScript (Node)', "const fs = require('fs');\n\nfetch('$u', {\n  method: 'POST',\n  headers: {\n    'Authorization': 'Bearer sk_test_SU_LLAVE',\n    'Content-Type': 'application/json',\n    'Idempotency-Key': 'venta-0001'\n  },\n  body: fs.readFileSync('factura.json')\n})\n  .then(r => r.json())\n  .then(r => console.log(r.ok ? r.data.estado : r.error.message));"),
    'python' => array('Python', "import requests\n\nwith open('factura.json', 'rb') as f:\n    r = requests.post(\n        '$u',\n        headers={\n            'Authorization': 'Bearer sk_test_SU_LLAVE',\n            'Content-Type': 'application/json',\n            'Idempotency-Key': 'venta-0001',\n        },\n        data=f.read(),\n    )\n\nrespuesta = r.json()\nprint(respuesta['data']['estado'] if respuesta['ok'] else respuesta['error']['message'])"),
);
?>
<section class="bloque">
  <div class="contenedor">
    <div class="rejilla rejilla-3 elevar">
      <article class="tarjeta"><span class="icono-color tono-1"><?= ico('code') ?></span><h3>Sin importar su lenguaje</h3><p>Use PHP, Node, Python, Java, .NET o el que ya tenga: basta con enviar un JSON por HTTPS. Sin librerías SOAP ni firma de documentos.</p></article>
      <article class="tarjeta"><span class="icono-color tono-2"><?= ico('book') ?></span><h3>Referencia de la API</h3><p>Todos los campos, respuestas y errores, más la especificación OpenAPI para importar en sus herramientas.</p>
        <p><a class="saber" href="<?= h($docsUrl) ?>">Abrir la referencia <?= ico('arrow') ?></a></p>
        <p><a class="saber" href="<?= h($docsUrl . 'openapi.json') ?>">OpenAPI (JSON) <?= ico('arrow') ?></a></p></article>
      <article class="tarjeta"><span class="icono-color tono-3"><?= ico('bolt') ?></span><h3>Integración fácil</h3><p>Solo necesita tres cosas: la dirección de la API, su llave y el JSON de la venta.</p><p><code><?= h($apiUrl) ?></code></p></article>
    </div>
  </div>
</section>

<section class="bloque bloque-blanco">
  <div class="contenedor doc" data-pestanas>
    <aside class="doc-lado">
      <input type="search" class="doc-buscar" id="doc-buscar" placeholder="Buscar: boleta, guía, webhook…" aria-label="Buscar en la documentación" hidden>
      <div class="pestanas pestanas-verticales" role="tablist" aria-label="Temas">
        <p class="doc-titulo">Guía</p>
        <a href="#inicio-rapido" role="tab">Primeros pasos</a>
        <a href="#ejemplos" role="tab">Ejemplos por lenguaje</a>
        <a href="#general" role="tab">Respuestas y errores</a>
        <p class="doc-titulo doc-titulo-api">Operaciones</p>
        <?php foreach ($grupos as $tag => $ops): ?>
        <details class="doc-grupo">
          <summary><?= h($tag) ?> <span><?= count($ops) ?></span></summary>
        <?php foreach ($ops as $id => $o): ?>
        <a href="#<?= h($id) ?>" role="tab" data-buscar="<?= h(mb_strtolower($tag . ' ' . $o[1] . ' ' . (isset($o[2]['summary']) ? $o[2]['summary'] : ''), 'UTF-8')) ?>"><span class="metodo metodo-<?= h(strtolower($o[0])) ?>"><?= h($o[0]) ?></span><span><?= h(isset($o[2]['summary']) ? $o[2]['summary'] : $o[1]) ?></span></a>
        <?php endforeach; ?>
        </details>
        <?php endforeach; ?>
      </div>
    </aside>

    <div class="doc-contenido">
      <section class="panel" id="inicio-rapido">
        <h2>Primeros pasos</h2>
        <ol class="doc-pasos">
          <li>Obtenga su <strong>API key</strong>: <code>sk_test_…</code> envía al beta de SUNAT (sin efectos tributarios) y <code>sk_live_…</code> emite documentos reales.</li>
          <li>Envíela en cada petición con la cabecera <code>Authorization: Bearer sk_test_…</code></li>
          <li>Compruebe la conexión con <code>GET /me</code></li>
          <li>Emita su primera factura con <code>POST /comprobantes</code></li>
        </ol>
        <p>Dirección base: <code><?= h($apiUrl) ?></code></p>
        <?= doc_codigo('ej-me', 'Probar la conexión', 'curl ' . $apiUrl . '/me -H "Authorization: Bearer sk_test_SU_LLAVE"') ?>
        <h3>En cada operación encontrará</h3>
        <ul class="lista-check">
          <li><?= ico('check') ?><span>Los campos que acepta, con su tipo y si son obligatorios.</span></li>
          <li><?= ico('check') ?><span>El JSON de envío de cada caso y el comando para probarlo.</span></li>
          <li><?= ico('check') ?><span>Las respuestas y los errores posibles.</span></li>
        </ul>
        <p><a class="saber" href="<?= h($docsUrl) ?>">Referencia interactiva <?= ico('arrow') ?></a> &nbsp; <a class="saber" href="<?= h($docsUrl . 'openapi.json') ?>">Descargar OpenAPI (JSON) <?= ico('arrow') ?></a></p>
      </section>

      <section class="panel" id="ejemplos">
        <h2>Emita su primera factura en su lenguaje</h2>
        <p>Guarde este JSON como <code>factura.json</code> y envíelo.</p>
        <?= doc_codigo('ej-json', 'factura.json', $json) ?>
        <?= doc_casos('cod', array_values(array_map(function ($e) { return array($e[0], $e[1]); }, $ejemplos))) ?>
      </section>

      <section class="panel" id="general">
        <h2>Respuestas, errores y reglas generales</h2>
        <?= doc_texto(isset($spec['info']['description']) ? $spec['info']['description'] : '') ?>
      </section>

      <?php foreach ($grupos as $tag => $ops): foreach ($ops as $id => $o):
          list($metodo, $ruta, $op) = $o;
          // cuerpo de envio
          $medio = isset($op['requestBody']['content']['application/json']) ? $op['requestBody']['content']['application/json'] : null;
          $esquema = $medio ? doc_ref($spec, $medio['schema']) : array();
          $casos = array();
          foreach (isset($medio['examples']) ? $medio['examples'] : array() as $nombre => $e) {
              $casos[] = array(isset($e['summary']) ? $e['summary'] : $nombre, doc_json($e['value']));
          }
          // parametros de la direccion y cabeceras
          $params = array();
          foreach (isset($op['parameters']) ? $op['parameters'] : array() as $p) {
              $p = doc_ref($spec, $p);
              $donde = array('path' => 'ruta', 'query' => 'consulta (?)', 'header' => 'cabecera');
              $params[] = array($p['name'], isset($donde[$p['in']]) ? $donde[$p['in']] : $p['in'], !empty($p['required']), isset($p['description']) ? $p['description'] : '');
          }
          // respuestas
          $respuestas = array();
          $codigos = array();
          $campoResp = array();
          foreach (isset($op['responses']) ? $op['responses'] : array() as $http => $r) {
              $r = doc_ref($spec, $r);
              $m = isset($r['content']['application/json']) ? $r['content']['application/json'] : array();
              if ((int) $http >= 300) {
                  $codigos[] = array($http, isset($r['description']) ? $r['description'] : '');
                  continue;
              }
              if (isset($m['examples'])) {
                  foreach ($m['examples'] as $nombre => $e) {
                      $respuestas[] = array($http . ' · ' . (isset($e['summary']) ? $e['summary'] : $nombre), doc_json($e['value']));
                  }
              } elseif (isset($m['example']) && !$respuestas) {
                  $respuestas[] = array('Respuesta ' . $http, doc_json($m['example']));
              }
              if (!$campoResp && isset($m['schema'])) {
                  $env = doc_ref($spec, $m['schema']);
                  if (isset($env['properties']['data'])) {
                      $campoResp = doc_campos($spec, $env['properties']['data']);
                  }
              }
          }
          // comando de ejemplo
          $destino = $apiUrl . $ruta;
          $curl = ($metodo === 'GET' ? 'curl "' . $destino . '"' : "curl -X $metodo \"$destino\"");
          if (!empty($op['security']) || !isset($op['security'])) {
              $curl .= " \\\n  -H \"Authorization: Bearer sk_test_SU_LLAVE\"";
          }
          if ($casos) {
              $curl .= " \\\n  -H \"Content-Type: application/json\" \\\n  -H \"Idempotency-Key: operacion-0001\" \\\n  -d @datos.json";
          }
      ?>
      <section class="panel" id="<?= h($id) ?>">
        <p class="doc-etiqueta"><?= h($tag) ?></p>
        <h2><?= h(isset($op['summary']) ? $op['summary'] : $ruta) ?></h2>
        <p class="doc-ruta"><span class="metodo metodo-<?= h(strtolower($metodo)) ?>"><?= h($metodo) ?></span> <code><?= h($ruta) ?></code></p>
        <?= doc_texto(isset($op['description']) ? $op['description'] : '') ?>

        <?php if ($params): ?>
        <h3>Parámetros y cabeceras</h3>
        <?= doc_tabla($params) ?>
        <?php endif; ?>

        <?php if ($medio): ?>
        <h3>Campos que se envían</h3>
        <?php if (isset($esquema['oneOf'])): foreach ($esquema['oneOf'] as $i => $alternativa): ?>
        <p><strong>Opción <?= $i + 1 ?></strong></p>
        <?= doc_tabla(doc_campos($spec, $alternativa)) ?>
        <?php endforeach; else: ?>
        <?= doc_texto(isset($esquema['description']) ? $esquema['description'] : '') ?>
        <?= doc_tabla(doc_campos($spec, $esquema)) ?>
        <?php endif; ?>
        <?php if ($casos): ?>
        <h3>JSON de envío<?= count($casos) > 1 ? ' (elija el caso)' : '' ?></h3>
        <?php if (strpos($casos[0][1], '"fecha') !== false): ?><p>Cambie las fechas por las de hoy: SUNAT rechaza comprobantes fuera de su plazo de envío.</p><?php endif; ?>
        <?= doc_casos($id . '-env', $casos) ?>
        <?php endif; ?>
        <?php endif; ?>

        <h3>Probar desde la consola</h3>
        <?= doc_codigo($id . '-curl', 'cURL', $curl) ?>

        <?php if ($respuestas || $campoResp): ?>
        <h3>Respuesta</h3>
        <?php if ($respuestas): ?><?= doc_casos($id . '-res', $respuestas) ?><?php endif; ?>
        <?php if ($campoResp): ?>
        <details class="doc-mas"><summary>Ver los campos de la respuesta (dentro de <code>data</code>)</summary><?= doc_tabla($campoResp, false) ?></details>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($codigos): ?>
        <details class="doc-mas"><summary>Errores posibles (<?= count($codigos) ?>)</summary>
          <div class="tabla-doc"><table><thead><tr><th>HTTP</th><th>Cuándo ocurre</th></tr></thead><tbody>
            <?php foreach ($codigos as $c): ?><tr><td><span class="metodo metodo-delete"><?= h($c[0]) ?></span></td><td><?= doc_linea($c[1]) ?></td></tr><?php endforeach; ?>
          </tbody></table></div>
        </details>
        <?php endif; ?>
      </section>
      <?php endforeach; endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/_cierre.php'; ?>
<?php include __DIR__ . '/_pie.php'; ?>
