<?php
/** Preguntas frecuentes. */
$activo = '/preguntas';
$titulo = 'Preguntas frecuentes · ' . $marca;
$descripcion = 'Certificado digital, pruebas, caídas de SUNAT, numeración, PDF, consumo mensual y más.';
include __DIR__ . '/_cabecera.php';
$sobre = 'Preguntas frecuentes';
$encabezado = 'Lo que suelen preguntarnos';
$bajada = 'Elija un tema y toque una pregunta para ver la respuesta.';
include __DIR__ . '/_titulo.php';

include __DIR__ . '/_preguntas.php';
$temas = array('empezar' => array('cohete', 'Para empezar'), 'emision' => array('file', 'Emisión de documentos'), 'planes' => array('barras', 'Planes y consumo'));
?>
<nav class="atajos" aria-label="Temas">
  <?php foreach ($temas as $id => $t): ?><a href="#<?= h($id) ?>"><?= ico($t[0]) ?> <?= h($t[1]) ?></a><?php endforeach; ?>
</nav>

<section class="bloque">
  <div class="contenedor faq-grupos">
    <?php $n = 0; foreach ($temas as $id => $t): $n++; ?>
    <div class="faq-grupo ancla" id="<?= h($id) ?>">
      <h2><span class="icono-color tono-<?= $n ?>"><?= ico($t[0]) ?></span> <?= h($t[1]) ?></h2>
      <div class="faq faq-una">
        <?php foreach ($preguntas as $q): if ($q[2] !== $id) { continue; } ?>
        <details><summary><?= h($q[0]) ?></summary><p><?= h($q[1]) ?></p></details>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <p class="nota">¿No encontró su respuesta? <a href="<?= $url('/contacto') ?>">Escríbanos</a> · <a href="<?= $url('/verificar') ?>">Verificar un documento</a></p>
  </div>
</section>
<?php include __DIR__ . '/_cierre.php'; ?>
<?php include __DIR__ . '/_pie.php'; ?>
