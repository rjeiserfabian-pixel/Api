<?php
/**
 * Pantalla de acceso (NEXOFACT), compartida por el portal de clientes y el panel del operador.
 * Espera: $accesoSubtitulo, $accesoEtiqueta, $accesoSoporte (mostrar "Contacta con soporte") y las variables del login ($csrf, $email, $expirada, $flash).
 */
$accesoRaiz = rtrim(str_replace('\\', '/', dirname(Vista::$base)), '/');   // carpeta del proyecto en la URL
$accesoImg = $accesoRaiz . '/portal/assets/acceso';

// Archivos propios opcionales en portal/assets/acceso/: si existen, reemplazan a los dibujados.
//   sunat.(svg|png|webp)  logo oficial para la tarjeta    escena.(png|webp|jpg)  ilustracion completa de la izquierda
$accesoBuscar = function ($nombre, array $tipos) use ($accesoImg) {
    foreach ($tipos as $t) {
        $archivo = __DIR__ . '/../assets/acceso/' . $nombre . '.' . $t;
        if (is_file($archivo)) {
            return $accesoImg . '/' . $nombre . '.' . $t . '?v=' . filemtime($archivo);
        }
    }
    return null;
};
$accesoIlustracion = $accesoBuscar('escena', array('webp', 'png', 'jpg'));
$accesoSunat = $accesoBuscar('sunat', array('svg', 'png', 'webp'));
?>
<main class="nx">
  <section class="nx-marca" aria-label="NEXOFACT, API de facturación electrónica">
    <div class="nx-logo">
      <img src="<?= h($accesoImg . '/logo.svg') ?>" alt="" width="76" height="64">
      <div>
        <p class="nx-nombre">NEXO<span>FACT</span></p>
        <p class="nx-lema">Electronic Invoicing API</p>
      </div>
    </div>
    <h1 class="nx-titular">Simplifica,<br> conecta y <span>factura</span></h1>
    <p class="nx-texto">Tu aliado tecnológico para enviar comprobantes electrónicos a SUNAT de forma rápida y segura.</p>
    <ul class="nx-ventajas">
      <li><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 1 4 13.5h6L8.5 23 20 9.5h-6.5z"/></svg><span>Proceso<br>ultra rápido</span></li>
      <li><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1 3 4.5v7c0 5.4 3.8 9.9 9 11.5 5.2-1.6 9-6.1 9-11.5v-7zm-1.3 15.2-4-4 1.6-1.6 2.4 2.4 5-5 1.6 1.6z"/></svg><span>Máxima<br>seguridad</span></li>
      <li><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19.4 10A7.5 7.5 0 0 0 5.3 8 6 6 0 0 0 6 20h13a5 5 0 0 0 .4-10zM14 13v4h-4v-4H7l5-5 5 5z"/></svg><span>Integración<br>flexible</span></li>
    </ul>
    <?php if ($accesoIlustracion): ?>
    <img class="nx-escena nx-propia" src="<?= h($accesoIlustracion) ?>" alt="">
    <?php else: ?>
    <div class="nx-escena">
      <img src="<?= h($accesoBuscar('escena', array('svg'))) ?>" alt="" width="680" height="360">
      <div class="nx-sunat">
        <?php if ($accesoSunat): ?>
        <span>Envío a</span><img src="<?= h($accesoSunat) ?>" alt="SUNAT">
        <?php else: ?>
        <svg viewBox="0 0 48 32" aria-hidden="true"><path fill="#0b63f6" d="M12 31a11 11 0 0 1-1-22 14 14 0 0 1 26 3 10 10 0 0 1-1 19z"/><path fill="none" stroke="#fff" stroke-width="3.500" stroke-linecap="round" stroke-linejoin="round" d="m17 19 5 5 10-10"/></svg>
        <span>Envío a</span><strong>SUNAT</strong>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <section class="nx-lado">
    <div class="nx-tarjeta">
      <p class="nx-segura"><span></span><?= h($accesoEtiqueta) ?></p>
      <img class="nx-doc" src="<?= h($accesoImg . '/documento.svg') ?>" alt="" width="280" height="170">
      <h2>Iniciar Sesión</h2>
      <p class="nx-sub"><?= h($accesoSubtitulo) ?></p>
      <?php if (!empty($flash)): ?><div class="nx-aviso <?= $flash['tipo'] === 'ok' ? 'ok' : 'error' ?>" role="alert"><?= h($flash['msg']) ?></div><?php endif; ?>
      <?php if (!empty($expirada)): ?><div class="nx-aviso" role="status">Su sesión terminó (<?= $expirada === 'tiempo' ? 'por inactividad o tiempo máximo' : 'se detectó un cambio de navegador' ?>). Ingrese de nuevo.</div><?php endif; ?>
      <form method="post" action="<?= h(Vista::url('/login')) ?>" autocomplete="on">
        <input type="hidden" name="_csrf" value="<?= h($csrf) ?>">
        <div class="nx-campo">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-5 0-9 2.7-9 6v2h18v-2c0-3.3-4-6-9-6z"/></svg>
          <label for="email" class="nx-oculto">Correo electrónico</label>
          <input id="email" type="email" name="email" value="<?= h($email) ?>" placeholder="Correo electrónico" required autofocus autocomplete="username" maxlength="190">
        </div>
        <div class="nx-campo">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17 9V7A5 5 0 0 0 7 7v2H5v13h14V9zM9 7a3 3 0 0 1 6 0v2H9zm3 11a2.2 2.2 0 1 1 0-4.4 2.2 2.2 0 0 1 0 4.4z"/></svg>
          <label for="clave" class="nx-oculto">Contraseña</label>
          <input id="clave" type="password" name="clave" placeholder="Contraseña" required autocomplete="current-password" maxlength="128">
          <button type="button" class="nx-ojo" data-ver="clave" aria-label="Mostrar contraseña" aria-pressed="false" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.500 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3" fill="currentColor"/><path class="nx-tachado" stroke="currentColor" stroke-width="2" d="M4 3l16 18"/></svg>
          </button>
        </div>
        <button type="submit" class="nx-entrar">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5M3 12h12m-4-5 5 5-5 5"/></svg>
          Ingresar
        </button>
      </form>
      <?php if (!empty($accesoSoporte)): // solo los clientes: el operador es el duenio del sistema ?>
      <p class="nx-problemas"><span>¿Problemas para acceder?</span></p>
      <a class="nx-soporte" href="<?= h($accesoRaiz . '/web/#contacto') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a9 9 0 0 0-9 9v6a3 3 0 0 0 3 3h2v-8H5v-1a7 7 0 0 1 14 0v1h-3v8h3a3 3 0 0 1-1 .8V21h-5v2h7v-3.400a3 3 0 0 0 1-2.600v-6a9 9 0 0 0-9-9z"/></svg>
        Contacta con soporte
      </a>
      <?php endif; ?>
    </div>
  </section>
</main>
