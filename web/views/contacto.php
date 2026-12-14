<?php
/** Contacto / solicitud de acceso. Variables: $errores, $valores, $estadoContacto, $tokenForm, $planes */
$activo = '/contacto';
$titulo = 'Contacto · ' . $marca;
$descripcion = 'Solicite acceso a la API de facturación electrónica: entorno de pruebas, documentación y portal.';
include __DIR__ . '/_cabecera.php';
$sobre = 'Contacto';
$encabezado = 'Empecemos con su integración';
$bajada = 'Déjenos sus datos y le responderemos al correo indicado con los siguientes pasos.';
include __DIR__ . '/_titulo.php';

$err = function ($c) use ($errores) {
    return isset($errores[$c]) ? '<p class="campo-error" id="err-' . h($c) . '">' . h($errores[$c]) . '</p>' : '';
};
$marcar = function ($c) use ($errores) {
    return isset($errores[$c]) ? 'aria-invalid="true" aria-describedby="err-' . h($c) . '"' : '';
};
?>
<section class="bloque">
<div class="contenedor">
<div class="contacto-caja">
  <div class="contacto-panel">
    <h2>Solicite su acceso</h2>
    <p>Complete el formulario y le escribimos con los siguientes pasos.</p>
    <ul>
      <?php foreach (array(
          array('cohete', 'Entorno de pruebas', 'Integre sin riesgo contra el beta de SUNAT.'),
          array('book', 'Documentación', 'Referencia OpenAPI y ejemplos de código.'),
          array('layout', 'Portal propio', 'Administre llaves, webhooks y certificado.'),
      ) as $v): ?>
      <li><?= ico($v[0]) ?><div><strong><?= h($v[1]) ?></strong><span><?= h($v[2]) ?></span></div></li>
      <?php endforeach; ?>
    </ul>
    <img src="<?= $recurso('hero.svg') ?>" alt="" width="640" height="420">
  </div>

  <div class="formulario-caja">
    <div id="contacto-estado" role="status" aria-live="polite">
      <?php if ($estadoContacto === 'ok'): ?>
        <div class="aviso aviso-ok"><strong>¡Gracias!</strong> Recibimos su solicitud. Le responderemos al correo que nos indicó.</div>
      <?php elseif ($estadoContacto === 'error'): ?>
        <div class="aviso aviso-error"><strong>Revise el formulario.</strong> <?= isset($errores['general']) ? h($errores['general']) : 'Hay datos por corregir.' ?></div>
      <?php endif; ?>
    </div>
    <form id="form-contacto" method="post" action="<?= $url('/contacto') ?>" novalidate>
      <input type="hidden" name="_t" value="<?= h($tokenForm) ?>">
      <div class="trampa" aria-hidden="true"><label for="sitio_web">No llenar este campo</label><input id="sitio_web" type="text" name="sitio_web" tabindex="-1" autocomplete="off"></div>
      <div class="fila-2">
        <div class="campo"><label for="nombre">Nombre y apellido *</label>
          <input id="nombre" type="text" name="nombre" value="<?= h($valores['nombre']) ?>" maxlength="120" required autocomplete="name" <?= $marcar('nombre') ?>><?= $err('nombre') ?></div>
        <div class="campo"><label for="email">Correo *</label>
          <input id="email" type="email" name="email" value="<?= h($valores['email']) ?>" maxlength="190" required autocomplete="email" <?= $marcar('email') ?>><?= $err('email') ?></div>
      </div>
      <div class="fila-2">
        <div class="campo"><label for="empresa">Empresa</label>
          <input id="empresa" type="text" name="empresa" value="<?= h($valores['empresa']) ?>" maxlength="150" autocomplete="organization"></div>
        <div class="campo"><label for="telefono">Teléfono / WhatsApp</label>
          <input id="telefono" type="tel" name="telefono" value="<?= h($valores['telefono']) ?>" maxlength="30" autocomplete="tel" <?= $marcar('telefono') ?>><?= $err('telefono') ?></div>
      </div>
      <div class="campo"><label for="interes">Plan de interés</label>
        <select id="interes" name="interes">
          <option value="">Aún no lo sé</option>
          <?php foreach ($planes as $p): ?><option value="<?= h($p['nombre']) ?>" <?= $valores['interes'] === $p['nombre'] ? 'selected' : '' ?>><?= h($p['nombre']) ?></option><?php endforeach; ?>
          <option value="otro" <?= $valores['interes'] === 'otro' ? 'selected' : '' ?>>Otro / a medida</option>
        </select></div>
      <div class="campo"><label for="mensaje">Cuéntenos de su proyecto</label>
        <textarea id="mensaje" name="mensaje" rows="3" maxlength="1000" placeholder="¿Qué sistema usa? ¿Cuántos documentos emite al mes?"><?= h($valores['mensaje']) ?></textarea></div>
      <div class="campo campo-check"><input id="acepto" type="checkbox" name="acepto" value="1" <?= $marcar('acepto') ?>>
        <label for="acepto">Acepto que usen mis datos solo para responder esta solicitud.</label><?= $err('acepto') ?></div>
      <button class="boton boton-primario boton-grande boton-bloque" type="submit">Enviar solicitud</button>
    </form>
  </div>
</div>
</div>
</section>

<section class="bloque bloque-blanco">
  <div class="contenedor">
    <div class="bloque-cabeza"><p class="sobretitulo">Qué sigue</p><h2>Después de enviar su solicitud</h2></div>
    <ol class="rejilla rejilla-3 pasos elevar">
      <li class="tarjeta"><span class="paso-num">1</span><h3>Le escribimos</h3><p>Respondemos al correo que nos indicó para conocer su proyecto y su volumen.</p></li>
      <li class="tarjeta"><span class="paso-num">2</span><h3>Creamos su cuenta</h3><p>Recibe su acceso al portal y crea su llave de pruebas.</p></li>
      <li class="tarjeta"><span class="paso-num">3</span><h3>Integra y emite</h3><p>Prueba contra el beta de SUNAT y, cuando esté listo, pasa a producción.</p></li>
    </ol>
  </div>
</section>
<?php include __DIR__ . '/_pie.php'; ?>
