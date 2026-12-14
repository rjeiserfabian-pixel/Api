<?php
/** Portada. */
$activo = '/';
$titulo = $marca . ' · API de facturación electrónica para SUNAT (Perú)';
$descripcion = 'Emita facturas, boletas, notas de crédito y débito, guías de remisión y más desde su sistema con una API REST. Pruebas con el beta de SUNAT, reintentos automáticos, webhooks firmados y portal de clientes.';
include __DIR__ . '/_cabecera.php';

$destacados = array(
    array('code', 'API REST con respuestas uniformes', 'Un JSON de entrada y un JSON de salida: rápido, simple y confiable.', '#funciones'),
    array('shield', 'Pruebas y producción, por llave', 'Integre contra el beta de SUNAT y pase a producción cambiando de llave.', '#funciones'),
    array('medalla', 'Certificado y credenciales por empresa', 'Cada empresa registra su certificado digital una sola vez, cifrado.', '#seguridad'),
    array('soporte', 'Soporte y documentación', 'Guía de integración, referencia OpenAPI y colección de Postman.', '#desarrolladores'),
);
$franja = array(
    array('bolt', 'Respuesta rápida', 'Una sola llamada por documento'),
    array('lock', 'Seguridad', 'Claves y certificados cifrados'),
    array('barras', 'Reintentos automáticos', 'Sin duplicar documentos'),
    array('soporte', 'Soporte', 'Le acompañamos a integrar'),
);
?>
<section class="hero">
  <div class="contenedor hero-grid">
    <div class="hero-texto">
      <p class="chip"><?= ico('shield') ?> API de facturación electrónica · SUNAT, Perú</p>
      <h1>Facturación electrónica para su sistema, <span class="degradado">con una sola llamada.</span></h1>
      <p class="hero-sub">Integre nuestra <strong>API REST</strong> con respuestas uniformes y cumpla con SUNAT de forma rápida, segura y confiable.</p>
      <div class="hero-botones">
        <a class="boton boton-primario boton-grande" href="<?= $url('/contacto') ?>"><?= ico('cohete') ?> Comenzar ahora <?= ico('arrow') ?></a>
        <a class="enlace-play" href="<?= $url('/como-funciona') ?>"><span><?= ico('play') ?></span> Ver cómo funciona</a>
      </div>
    </div>
    <div class="hero-imagen">
      <img src="<?= $recurso('hero.svg') ?>" alt="" width="640" height="420">
    </div>
  </div>
</section>

<section class="destacados" aria-labelledby="t-destacados">
  <div class="contenedor">
    <p class="sobretitulo con-lineas">Características</p>
    <h2 id="t-destacados">Todo lo que necesita para facturar con confianza</h2>
    <p class="destacados-sub">Pensada para sistemas comerciales, ERP y plataformas que emiten a nombre de muchos clientes.</p>
    <div class="rejilla rejilla-4">
      <?php foreach ($destacados as $d): ?>
      <article class="tarjeta">
        <span class="icono-redondo"><?= ico($d[0]) ?></span>
        <h3><?= h($d[1]) ?></h3>
        <p><?= h($d[2]) ?></p>
        <a class="saber" href="<?= $url('/caracteristicas' . $d[3]) ?>">Saber más <?= ico('arrow') ?></a>
      </article>
      <?php endforeach; ?>
    </div>
    <ul class="franja">
      <?php foreach ($franja as $f): ?>
      <li><?= ico($f[0]) ?><div><strong><?= h($f[1]) ?></strong><span><?= h($f[2]) ?></span></div></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<section class="bloque bloque-blanco">
  <div class="contenedor dos">
    <div>
      <p class="sobretitulo">Para desarrolladores</p>
      <h2>Usted envía un JSON, nosotros hacemos el resto</h2>
      <p class="bloque-texto">Validamos sus datos, firmamos el XML, lo enviamos a SUNAT y le devolvemos el resultado con su XML firmado, la constancia (CDR) y, si lo desea, el PDF.</p>
      <ul class="lista-check">
        <li><?= ico('check') ?><span><strong>Cualquier lenguaje:</strong> PHP, Node, Python, Java, .NET…</span></li>
        <li><?= ico('check') ?><span><strong>Sin duplicados:</strong> los reintentos son seguros.</span></li>
        <li><?= ico('check') ?><span><strong>Webhooks firmados</strong> cuando cambia el estado.</span></li>
      </ul>
      <a class="boton boton-primario" href="<?= $url('/documentacion') ?>">Ver la documentación <?= ico('arrow') ?></a>
    </div>
    <div class="ventana">
      <div class="ventana-barra"><span class="ventana-titulo">Emitir una boleta</span><button type="button" class="copiar" data-copiar="#ej-inicio">Copiar</button></div>
      <pre class="codigo" id="ej-inicio" tabindex="0"><code><span class="c-cmd">curl</span> -X POST <span class="c-str"><?= h($apiUrl) ?>/comprobantes</span> \
  -H <span class="c-str">"Authorization: Bearer sk_test_…"</span> \
  -H <span class="c-str">"Idempotency-Key: venta-0001"</span> \
  -d <span class="c-str">'{ "cliente": { … },
        "venta": { "tipo_documento_codigo": "03",
                   "serie": "B001", … },
        "items": [ { … } ] }'</span></code></pre>
    </div>
  </div>
</section>

<section class="bloque">
  <div class="contenedor centrado">
    <p class="sobretitulo con-lineas">Documentos</p>
    <h2>Los comprobantes que su negocio necesita</h2>
    <ul class="chips">
      <?php foreach (array('Factura', 'Boleta de venta', 'Nota de crédito', 'Nota de débito', 'Guía de remisión', 'Comprobante de retención', 'Resumen diario', 'Comunicación de baja', 'Reversión') as $doc): ?>
      <li><?= ico('file') ?> <?= h($doc) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="bloque bloque-blanco">
  <div class="contenedor centrado">
    <p class="sobretitulo con-lineas">Cómo funciona</p>
    <h2>Su primera factura en tres pasos</h2>
    <ol class="rejilla rejilla-3 pasos">
      <li class="tarjeta"><span class="paso-num">1</span><h3>Solicite acceso</h3><p>Le creamos su cuenta, su plan y su acceso al portal.</p></li>
      <li class="tarjeta"><span class="paso-num">2</span><h3>Pruebe sin riesgo</h3><p>Integre su sistema contra el beta de SUNAT. Las pruebas no consumen cuota.</p></li>
      <li class="tarjeta"><span class="paso-num">3</span><h3>Pase a producción</h3><p>Registre su certificado digital y empiece a emitir documentos reales.</p></li>
    </ol>
  </div>
</section>

<?php if ($planes): ?>
<section class="bloque">
  <div class="contenedor centrado">
    <p class="sobretitulo con-lineas">Planes</p>
    <h2>Un plan para cada etapa de su negocio</h2>
    <div class="planes planes-resumen">
      <?php foreach ($planes as $p):
          $pr = Cobros::precios($p);
          $cuota = $p['cuota_mensual'];
          $precio = trim((string) $p['precio']);
          $valor = $pr['mensual'] !== null && $pr['mensual'] > 0 ? Dinero::formato($pr['mensual']) . ' al mes' : ($pr['mensual'] === 0 ? 'Gratis' : ($precio !== '' ? $precio : 'Consultar'));
      ?>
      <a class="tarjeta plan-mini" href="<?= h($base . '/contacto?plan=' . rawurlencode($p['nombre'])) ?>">
        <strong><?= h($p['nombre']) ?></strong>
        <span class="plan-mini-precio"><?= h($valor) ?></span>
        <span><?= $cuota === null ? 'Documentos ilimitados' : ((int) $cuota === 0 ? 'Solo pruebas' : h(number_format((int) $cuota, 0, ',', ' ')) . ' documentos al mes') ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <p class="nota"><a class="boton boton-contorno" href="<?= $url('/planes') ?>">Comparar los planes <?= ico('arrow') ?></a></p>
  </div>
</section>
<?php endif; ?>

<section class="bloque bloque-blanco">
  <div class="contenedor angosto centrado">
    <p class="sobretitulo con-lineas">Preguntas frecuentes</p>
    <h2>Lo que suelen preguntarnos</h2>
    <div class="faq faq-una">
      <?php include __DIR__ . '/_preguntas.php';
      foreach (array_slice($preguntas, 0, 4) as $q): ?>
      <details name="faq"><summary><?= h($q[0]) ?></summary><p><?= h($q[1]) ?></p></details>
      <?php endforeach; ?>
    </div>
    <p class="nota"><a href="<?= $url('/preguntas') ?>">Ver todas las preguntas</a></p>
  </div>
</section>

<?php include __DIR__ . '/_cierre.php'; ?>
<?php include __DIR__ . '/_pie.php'; ?>
