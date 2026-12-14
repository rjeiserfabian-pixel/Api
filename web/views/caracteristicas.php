<?php
/** Caracteristicas, documentos, seguridad y ayudas para desarrolladores. */
$activo = '/caracteristicas';
$titulo = 'Características · ' . $marca;
$descripcion = 'Funciones de la API de facturación electrónica: documentos soportados, seguridad, reintentos, webhooks, numeración, PDF y portal de clientes.';
include __DIR__ . '/_cabecera.php';
$sobre = 'Características';
$encabezado = 'Todo lo que necesita para facturar con confianza';
$bajada = 'Pensada para sistemas comerciales, ERP y plataformas que emiten a nombre de muchos clientes.';
$datos = array(array('9', 'tipos de documento'), array('2', 'entornos: pruebas y producción'), array('24 h', 'de reintentos de webhooks'), array('A4 y 80 mm', 'PDF listo para imprimir'));
include __DIR__ . '/_titulo.php';

$funciones = array(
    array('code', 'API REST con respuestas uniformes', 'Un JSON de entrada y uno de salida: ok, data o error, y un request_id para soporte. Los errores indican cada campo y cómo corregirlo.'),
    array('key', 'Pruebas y producción, por llave', 'Las llaves sk_test_ envían al beta de SUNAT sin efectos tributarios; las sk_live_ emiten documentos reales.'),
    array('refresh', 'Reintentos sin duplicados', 'Con Idempotency-Key, repetir una petición devuelve el resultado guardado. Si SUNAT falla, reintentamos solos.'),
    array('bell', 'Webhooks firmados', 'Aviso cuando un documento se acepta, rechaza o falla. Con firma HMAC y reintentos hasta por 24 horas.'),
    array('list', 'Numeración sincronizada', 'Lleve su propia numeración o deje que la API asigne correlativos, sin saltos ni duplicados.'),
    array('layout', 'Portal para sus clientes', 'Cada empresa ve sus documentos, descarga XML y CDR, administra llaves y controla su consumo.'),
    array('gauge', 'Límites y cuotas transparentes', 'Cada respuesta informa su cuota restante. Le avisamos al llegar al 80 % y al 100 %.'),
    array('file', 'PDF listo para imprimir', 'Factura, boleta y notas en A4 o ticket de 80 mm, con logo, colores, QR de SUNAT y verificación.'),
    array('medalla', 'Certificado por empresa', 'Cada empresa registra su certificado digital y su clave SOL una sola vez; no viajan en cada petición.'),
);
$documentos = array(
    array('Factura', 'Código 01'), array('Boleta de venta', 'Código 03'), array('Nota de crédito', 'Código 07'),
    array('Nota de débito', 'Código 08'), array('Comprobante de retención', 'Serie R001'), array('Guía de remisión (GRE)', 'Con llave de producción'),
    array('Resumen diario de boletas', 'Con consulta de ticket'), array('Comunicación de baja', 'Anulación de comprobantes'), array('Reversión', 'De retenciones'),
);
$seguridad = array(
    array('lock', 'Secretos cifrados', 'Clave SOL, secretos GRE y llaves privadas se guardan cifrados con AES-256-GCM.'),
    array('key', 'Llaves protegidas', 'De sus llaves API solo guardamos una huella: si nuestra base se filtrara, no sirven para emitir.'),
    array('shield', 'Webhooks seguros', 'Firmados con HMAC-SHA256 y con protección contra destinos internos (SSRF).'),
    array('list', 'Registro de actividad', 'Accesos, llaves, certificados y cambios de plan quedan registrados y visibles para su empresa.'),
);
?>
<nav class="atajos" aria-label="En esta página">
  <a href="#funciones"><?= ico('bolt') ?> Funciones</a>
  <a href="#documentos"><?= ico('file') ?> Documentos</a>
  <a href="#seguridad"><?= ico('shield') ?> Seguridad</a>
  <a href="#desarrolladores"><?= ico('code') ?> Desarrolladores</a>
</nav>

<section class="bloque ancla" id="funciones">
  <div class="contenedor">
    <div class="bloque-cabeza"><p class="sobretitulo">Funciones</p><h2>Una API completa, no solo un envío</h2></div>
    <div class="rejilla rejilla-3 elevar">
      <?php foreach ($funciones as $i => $f): ?>
      <article class="tarjeta"><span class="icono-color tono-<?= ($i % 6) + 1 ?>"><?= ico($f[0]) ?></span><h3><?= h($f[1]) ?></h3><p><?= h($f[2]) ?></p></article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="bloque bloque-blanco ancla" id="documentos">
  <div class="contenedor">
    <div class="bloque-cabeza"><p class="sobretitulo">Documentos</p><h2>Los comprobantes que su negocio necesita</h2></div>
    <div class="rejilla rejilla-3 elevar">
      <?php foreach ($documentos as $i => $d): ?>
      <article class="tarjeta tarjeta-fila"><span class="icono-color tono-<?= ($i % 6) + 1 ?>"><?= ico('file') ?></span><div><h3><?= h($d[0]) ?></h3><p><?= h($d[1]) ?></p></div></article>
      <?php endforeach; ?>
    </div>
    <p class="nota">Las guías de remisión se envían solo con llave de producción: SUNAT no ofrece un entorno de pruebas para ellas.</p>
  </div>
</section>

<section class="bloque bloque-oscuro ancla" id="seguridad">
  <div class="contenedor">
    <div class="bloque-cabeza"><p class="sobretitulo">Seguridad</p><h2>Los datos de sus clientes, tratados con cuidado</h2><p>Diseñamos cada parte pensando en lo que pasa cuando algo sale mal.</p></div>
    <div class="rejilla rejilla-4 elevar">
      <?php foreach ($seguridad as $s): ?>
      <article class="tarjeta"><span class="icono-color"><?= ico($s[0]) ?></span><h3><?= h($s[1]) ?></h3><p><?= h($s[2]) ?></p></article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="bloque bloque-blanco ancla" id="desarrolladores">
  <div class="contenedor">
    <div class="dos">
      <div>
        <p class="sobretitulo">Para desarrolladores</p>
        <h3>Errores que se entienden y reintentos seguros</h3>
        <p>Un HTTP 4xx significa que no se envió nada a SUNAT, y el detalle dice qué corregir. Con una clave de idempotencia por operación, repetir es seguro.</p>
        <ul class="lista-check">
          <li><?= ico('check') ?><span><strong>Estados claros:</strong> aceptado, rechazado, pendiente o error.</span></li>
          <li><?= ico('check') ?><span><strong>Cabeceras útiles:</strong> X-Request-Id, X-RateLimit-* y X-Quota-Remaining.</span></li>
          <li><?= ico('check') ?><span><strong>Cualquier lenguaje:</strong> HTTP y JSON.</span></li>
        </ul>
        <a class="boton boton-primario" href="<?= $url('/documentacion') ?>">Ir a la documentación <?= ico('arrow') ?></a>
      </div>
      <div class="muestra" aria-hidden="true">
        <div class="muestra-fila"><span>F001-00000150</span><span class="sello">aceptado</span></div>
        <div class="muestra-fila"><span>B001-00000873</span><span class="sello">aceptado</span></div>
        <div class="muestra-fila"><span>F001-00000151</span><span class="sello sello-ambar">pendiente</span></div>
        <div class="muestra-fila"><span>Webhook documento.aceptado</span><span class="sello sello-azul">enviado</span></div>
        <div class="muestra-fila"><span>Cuota del mes</span><span class="sello sello-azul">ejemplo</span></div>
        <div class="barra"><i></i></div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/_cierre.php'; ?>
<?php include __DIR__ . '/_pie.php'; ?>
