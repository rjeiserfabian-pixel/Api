<?php
/** Como funciona: flujo, pasos, ejemplo de llamada, webhook y verificacion. */
$activo = '/como-funciona';
$titulo = 'Cómo funciona · ' . $marca;
$descripcion = 'De la solicitud de acceso a su primera factura electrónica en tres pasos, con un ejemplo de la API y de los avisos por webhook.';
include __DIR__ . '/_cabecera.php';
$sobre = 'Cómo funciona';
$encabezado = 'De la solicitud a su primera factura en tres pasos';
$bajada = 'Usted envía un JSON. Nosotros lo validamos, firmamos el XML, lo enviamos a SUNAT y le devolvemos el resultado.';
include __DIR__ . '/_titulo.php';

$flujo = array(
    array('code', 'Su sistema', 'Envía los datos de la venta en un JSON.'),
    array('shield', $marca, 'Valida, arma el XML y lo firma con su certificado.'),
    array('file', 'SUNAT', 'Recibe el documento y responde con la constancia (CDR).'),
    array('check', 'Respuesta', 'Usted recibe el estado, el XML, el CDR y el PDF si lo pide.'),
);
?>
<section class="bloque">
  <div class="contenedor">
    <div class="bloque-cabeza"><p class="sobretitulo">El recorrido</p><h2>Qué pasa cuando usted emite un comprobante</h2></div>
    <ol class="flujo elevar">
      <?php foreach ($flujo as $i => $f): ?>
      <li><div class="tarjeta"><span class="icono-color tono-<?= $i + 1 ?>"><?= ico($f[0]) ?></span><h3><?= h($f[1]) ?></h3><p><?= h($f[2]) ?></p></div></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="bloque bloque-blanco">
  <div class="contenedor">
    <div class="bloque-cabeza"><p class="sobretitulo">Para empezar</p><h2>Tres pasos, sin complicaciones</h2></div>
    <ol class="linea">
      <li><span class="paso-num">1</span><div class="tarjeta"><h3>Solicite acceso</h3><p>Cuéntenos de su empresa y qué volumen espera. Le creamos su cuenta, su plan y su acceso al portal.</p><a class="saber" href="<?= $url('/contacto') ?>">Solicitar acceso <?= ico('arrow') ?></a></div></li>
      <li><span class="paso-num">2</span><div class="tarjeta"><h3>Pruebe sin riesgo</h3><p>Cree una llave de pruebas en su portal e integre su sistema contra el beta de SUNAT. Las pruebas no consumen cuota.</p><a class="saber" href="<?= $url('/documentacion') ?>">Ver documentación <?= ico('arrow') ?></a></div></li>
      <li><span class="paso-num">3</span><div class="tarjeta"><h3>Pase a producción</h3><p>Registre su certificado digital y sus credenciales, cree una llave de producción y empiece a emitir documentos reales.</p><a class="saber" href="<?= $url('/planes') ?>">Ver planes <?= ico('arrow') ?></a></div></li>
    </ol>
  </div>
</section>

<section class="bloque">
  <div class="contenedor">
    <div class="dos">
      <div>
        <p class="sobretitulo">Una sola llamada</p>
        <h3>Envíe la venta y reciba la respuesta</h3>
        <p>Con <code>Idempotency-Key</code>, si su conexión se corta puede repetir la petición sin miedo a emitir dos veces.</p>
        <a class="boton boton-primario" href="<?= $url('/documentacion') ?>">Ver ejemplos en su lenguaje <?= ico('arrow') ?></a>
      </div>
      <div>
        <div class="ventana">
          <div class="ventana-barra"><span class="ventana-titulo">Emitir una boleta</span><button type="button" class="copiar" data-copiar="#ej-curl">Copiar</button></div>
          <pre class="codigo" id="ej-curl" tabindex="0"><code><span class="c-cmd">curl</span> -X POST <span class="c-str"><?= h($apiUrl) ?>/comprobantes</span> \
  -H <span class="c-str">"Authorization: Bearer sk_test_…"</span> \
  -H <span class="c-str">"Idempotency-Key: venta-0001"</span> \
  -d <span class="c-str">'{ "cliente": { … },
        "venta": { "tipo_documento_codigo": "03",
                   "serie": "B001", … },
        "items": [ { … } ] }'</span></code></pre>
        </div>
      </div>
    </div>

    <div class="dos al-reves">
      <div>
        <p class="sobretitulo">Avisos automáticos</p>
        <h3>Su sistema se entera solo</h3>
        <p>Cuando un documento llega a un estado final le enviamos un aviso firmado. Verifique la firma con su secreto y rechace avisos viejos. Si su sistema no responde, lo reintentamos hasta por 24 horas.</p>
      </div>
      <div class="ventana">
        <div class="ventana-barra"><span class="ventana-titulo">Aviso (webhook) a su sistema</span></div>
        <pre class="codigo" tabindex="0"><code><span class="c-cmd">POST</span> https://su-sistema.com/hooks/facturacion
<span class="c-key">X-Webhook-Event</span>: documento.aceptado
<span class="c-key">X-Webhook-Signature</span>: t=1731412345,v1=9b2c…e41f

{
  <span class="c-key">"id"</span>: <span class="c-str">"evt_5d1e…"</span>,
  <span class="c-key">"tipo"</span>: <span class="c-str">"documento.aceptado"</span>,
  <span class="c-key">"entorno"</span>: <span class="c-str">"produccion"</span>,
  <span class="c-key">"data"</span>: { <span class="c-key">"id"</span>: <span class="c-str">"doc_8f3a1c…"</span>, <span class="c-key">"estado"</span>: <span class="c-str">"aceptado"</span> }
}</code></pre>
      </div>
    </div>
  </div>
</section>

<section class="bloque bloque-blanco">
  <div class="contenedor">
    <div class="dos">
      <div>
        <p class="sobretitulo">Verificación</p>
        <h3>¿Recibió un comprobante? Compruebe que es auténtico</h3>
        <p>Cada factura, boleta o nota emitida con <?= h($marca) ?> trae un enlace y un código QR de verificación.</p>
        <ul class="lista-check">
          <li><?= ico('check') ?><span>Sin crear cuenta ni instalar nada.</span></li>
          <li><?= ico('check') ?><span>Solo datos públicos mínimos: nunca datos del comprador.</span></li>
          <li><?= ico('check') ?><span>Los documentos de prueba se marcan como tales.</span></li>
        </ul>
        <a class="boton boton-primario" href="<?= $url('/verificar') ?>">Verificar un documento <?= ico('arrow') ?></a>
      </div>
      <div class="muestra verif-demo" aria-hidden="true">
        <div class="resultado resultado-ok"><span class="resultado-icono">✓</span><div><strong>Documento válido</strong><p>SUNAT lo aceptó</p></div></div>
        <dl><dt>Emisor</dt><dd>EMPRESA EJEMPLO S.A.C.</dd><dt>Documento</dt><dd>Factura electrónica F001-00000150</dd><dt>Importe</dt><dd>S/ 118.00</dd></dl>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/_cierre.php'; ?>
<?php include __DIR__ . '/_pie.php'; ?>
