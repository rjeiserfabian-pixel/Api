<?php
/** Planes (salen de la base de datos: los activos y marcados como publicos). */
$activo = '/planes';
$titulo = 'Planes · ' . $marca;
$descripcion = 'Planes de la API de facturación electrónica. Las pruebas, las consultas y los rechazos no consumen cuota.';
include __DIR__ . '/_cabecera.php';
$sobre = 'Planes';
$encabezado = 'Un plan para cada etapa de su negocio';
$bajada = 'Se cuenta un documento cuando SUNAT lo acepta con una llave de producción. Las pruebas, las consultas y los rechazos no consumen cuota.';
include __DIR__ . '/_titulo.php';
?>
<section class="bloque">
<div class="contenedor">
  <?php if ($planes): ?>
  <div class="planes planes-grandes elevar">
    <?php foreach ($planes as $p):
        $destacado = (strcasecmp($p['nombre'], 'Pro') === 0);
        $cuota = $p['cuota_mensual'];
        $precio = trim((string) $p['precio']);
        $pr = Cobros::precios($p);
    ?>
    <article class="tarjeta plan <?= $destacado ? 'plan-destacado' : '' ?>">
      <?php if ($destacado): ?><span class="plan-cinta">Más elegido</span><?php endif; ?>
      <h2><?= h($p['nombre']) ?></h2>
      <?php if ($pr['mensual'] !== null && $pr['mensual'] > 0): ?>
        <p class="plan-precio"><?= h(Dinero::formato($pr['mensual'])) ?><span class="plan-por"> al mes</span></p>
        <?php if ($pr['ahorro'] > 0): ?>
          <p class="plan-anual">o <strong><?= h(Dinero::formato($pr['anual'])) ?></strong> al año · <span class="plan-ahorro">ahorra <?= h(Dinero::formato($pr['ahorro'])) ?> (<?= (int) $pr['ahorro_pct'] ?> %)</span></p>
        <?php else: ?>
          <p class="plan-anual">o <?= h(Dinero::formato($pr['anual'])) ?> al año</p>
        <?php endif; ?>
      <?php elseif ($pr['mensual'] === 0): ?>
        <p class="plan-precio">Gratis</p>
      <?php else: ?>
        <p class="plan-precio"><?= $precio !== '' ? h($precio) : 'Consultar' ?></p>
      <?php endif; ?>
      <?php if ((int) $p['dias_prueba'] > 0): ?><p class="plan-prueba"><?= (int) $p['dias_prueba'] ?> días de prueba gratis</p><?php endif; ?>
      <ul class="lista-check">
        <li><?= ico('check') ?><span>
          <?php if ($cuota === null): ?><strong>Documentos ilimitados</strong>
          <?php elseif ((int) $cuota === 0): ?><strong>Solo pruebas</strong> (sin emisión en producción)
          <?php else: ?><strong><?= h(number_format((int) $cuota, 0, ',', ' ')) ?></strong> documentos al mes<?php endif; ?></span></li>
        <li><?= ico('check') ?><span><?= $p['limite_sunat_min'] === null ? 'Sin límite de emisiones por minuto' : 'Hasta <strong>' . (int) $p['limite_sunat_min'] . '</strong> emisiones por minuto' ?></span></li>
        <li><?= ico('check') ?><span><?= $p['limite_general_min'] === null ? 'Sin límite de consultas por minuto' : '<strong>' . (int) $p['limite_general_min'] . '</strong> peticiones por minuto' ?></span></li>
        <li><?= ico('check') ?><span><strong><?= (int) $p['max_webhooks'] ?></strong> <?= (int) $p['max_webhooks'] === 1 ? 'webhook' : 'webhooks' ?></span></li>
        <?php if (!empty($p['incluye_pdf'])): ?><li><?= ico('check') ?><span>PDF de comprobantes (A4 y ticket) con su logo</span></li><?php endif; ?>
      </ul>
      <a class="boton <?= $destacado ? 'boton-primario' : 'boton-contorno' ?>" href="<?= h($base . '/contacto?plan=' . rawurlencode($p['nombre'])) ?>"><?= (int) $p['dias_prueba'] > 0 ? 'Probar ' . h($p['nombre']) . ' gratis' : 'Solicitar ' . h($p['nombre']) ?></a>
    </article>
    <?php endforeach; ?>
  </div>
  <p class="nota">Todos incluyen pruebas con SUNAT beta, portal de clientes y documentación (OpenAPI y Postman). ¿Más volumen o necesidades especiales? <a href="<?= $url('/contacto') ?>">Hablemos</a>.</p>
  <?php else: ?>
  <p class="nota">Escríbanos y le armamos un plan a su medida. <a href="<?= $url('/contacto') ?>">Solicitar información</a>.</p>
  <?php endif; ?>
</div>
</section>

<?php if ($planes):
    $filas = array(
        'Documentos al mes' => function ($p) { return $p['cuota_mensual'] === null ? 'Ilimitados' : ((int) $p['cuota_mensual'] === 0 ? 'Solo pruebas' : number_format((int) $p['cuota_mensual'], 0, ',', ' ')); },
        'Emisiones por minuto' => function ($p) { return $p['limite_sunat_min'] === null ? 'Sin límite' : (string) (int) $p['limite_sunat_min']; },
        'Peticiones por minuto' => function ($p) { return $p['limite_general_min'] === null ? 'Sin límite' : (string) (int) $p['limite_general_min']; },
        'Webhooks' => function ($p) { return (string) (int) $p['max_webhooks']; },
        'PDF (A4 y ticket)' => function ($p) { return !empty($p['incluye_pdf']) ? '✓' : '—'; },
        'Pruebas con SUNAT beta' => function ($p) { return '✓'; },
        'Portal de clientes' => function ($p) { return '✓'; },
        'Documentación OpenAPI' => function ($p) { return '✓'; },
    );
?>
<section class="bloque bloque-blanco">
  <div class="contenedor">
    <div class="bloque-cabeza"><p class="sobretitulo">Comparativa</p><h2>Compare los planes</h2></div>
    <div class="tabla-caja">
      <table class="tabla">
        <thead><tr><th scope="col">Incluye</th><?php foreach ($planes as $p): ?><th scope="col"><?= h($p['nombre']) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($filas as $nombre => $valor): ?>
          <tr><th scope="row"><?= h($nombre) ?></th><?php foreach ($planes as $p): $v = $valor($p); ?><td<?= $v === '✓' ? ' class="si"' : '' ?>><?= h($v) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="bloque">
  <div class="contenedor angosto">
    <div class="bloque-cabeza"><p class="sobretitulo">Sobre su consumo</p><h2>Cuentas claras</h2></div>
    <div class="faq faq-una">
      <?php include __DIR__ . '/_preguntas.php';
      foreach ($preguntas as $q): if ($q[2] !== 'planes') { continue; } ?>
      <details name="faq"><summary><?= h($q[0]) ?></summary><p><?= h($q[1]) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/_cierre.php'; ?>
<?php include __DIR__ . '/_pie.php'; ?>
