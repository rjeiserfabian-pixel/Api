<?php
/** Banner de las paginas internas. Variables: $sobre, $encabezado, $bajada y $datos (opcional: lista de array(numero, texto)). */
?>
<div class="banner">
  <div class="contenedor">
    <a class="volver" href="<?= $url('/') ?>"><?= ico('volver') ?> Volver al inicio</a>
    <p class="banner-chip"><?= h($sobre) ?></p>
    <h1><?= h($encabezado) ?></h1>
    <p class="bajada"><?= h($bajada) ?></p>
    <?php if (!empty($datos)): ?>
    <ul class="banner-datos">
      <?php foreach ($datos as $d): ?><li><strong><?= h($d[0]) ?></strong><span><?= h($d[1]) ?></span></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</div>
