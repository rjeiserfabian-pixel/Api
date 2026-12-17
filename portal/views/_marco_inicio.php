<?php
/**
 * Marco del panel NEXOFACT (menu lateral y barra superior), compartido por el portal de clientes y el operador.
 * Espera $marco = array(menu, nombre, rol, detalle, buscar(accion, campo, texto), avisos(texto, url), cuenta, extra) y $seccion, $csrf.
 */
include_once __DIR__ . '/_iconos.php';
$raiz = rtrim(str_replace('\\', '/', dirname(Vista::$base)), '/');
$inicial = mb_strtoupper(mb_substr(trim((string) $marco['nombre']) !== '' ? trim((string) $marco['nombre']) : 'U', 0, 1, 'UTF-8'), 'UTF-8');
$nAvisos = 0;
foreach ($marco['avisos'] as $a) {
    $nAvisos += $a['n'];
}
?>
<div class="layout">
  <aside class="lateral" id="lateral">
    <a class="marca" href="<?= h(Vista::url('/')) ?>">
      <img src="<?= h($raiz . '/portal/assets/acceso/logo.svg') ?>" alt="" width="60" height="50">
      <span class="marca-nombre">NEXO<b>FACT</b></span>
      <span class="marca-lema">Electronic Invoicing API</span>
    </a>
    <div class="perfil">
      <span class="avatar"><?= h($inicial) ?></span>
      <span class="perfil-datos"><strong><?= h($marco['nombre']) ?></strong><span class="rol"><?= h($marco['rol']) ?></span></span>
    </div>
    <nav aria-label="Menú principal">
      <?php foreach ($marco['menu'] as $clave => $it): ?>
        <a href="<?= h(Vista::url($it[0])) ?>" class="<?= (isset($seccion) && $seccion === $clave) ? 'activo' : '' ?>"><?= icono($it[2]) ?><?= h($it[1]) ?><?= !empty($it[3]) ? ' <span class="badge espera">' . (int) $it[3] . '</span>' : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="promo" href="<?= h(Vista::url($marco['promo'])) ?>">
      <span>Facturación<br>más simple,<br>más inteligente</span><?= icono('nube') ?><em><?= icono('flecha') ?></em>
    </a>
  </aside>
  <button type="button" class="velo" data-menu aria-label="Cerrar menú" tabindex="-1"></button>
  <div class="principal">
    <header class="barra">
      <button type="button" class="boton-icono" data-menu aria-controls="lateral" aria-label="Mostrar u ocultar el menú"><?= icono('menu') ?></button>
      <form class="buscador" method="get" action="<?= h(Vista::url($marco['buscar'][0])) ?>" role="search">
        <?= icono('lupa') ?>
        <input type="search" name="<?= h($marco['buscar'][1]) ?>" placeholder="<?= h($marco['buscar'][2]) ?>" aria-label="<?= h($marco['buscar'][2]) ?>" maxlength="60" data-filtrar autocomplete="off">
      </form>
      <div class="barra-acciones">
        <?= $marco['extra'] ?>
        <details class="desplegable">
          <summary class="boton-icono" aria-label="Notificaciones"><?= icono('campana') ?><?php if ($nAvisos > 0): ?><span class="punto"><?= (int) $nAvisos ?></span><?php endif; ?></summary>
          <div class="desplegable-caja">
            <strong>Notificaciones</strong>
            <?php foreach ($marco['avisos'] as $a): ?><a href="<?= h(Vista::url($a['url'])) ?>"><?= h($a['texto']) ?></a><?php endforeach; ?>
            <?php if (!$marco['avisos']): ?><span class="ayuda">No tiene avisos pendientes.</span><?php endif; ?>
          </div>
        </details>
        <button type="button" class="boton-icono solo-grande" data-pantalla aria-label="Pantalla completa" hidden><?= icono('ampliar') ?></button>
        <details class="desplegable">
          <summary class="usuario-boton"><span class="avatar chico-avatar"><?= h($inicial) ?></span><span class="usuario-nombre"><?= h($marco['nombre']) ?></span></summary>
          <div class="desplegable-caja">
            <strong><?= h($marco['nombre']) ?></strong>
            <span class="ayuda"><?= h($marco['detalle']) ?></span>
            <a href="<?= h(Vista::url($marco['cuenta'])) ?>">Mi cuenta</a>
            <form method="post" action="<?= h(Vista::url('/logout')) ?>">
              <input type="hidden" name="_csrf" value="<?= h($csrf) ?>">
              <button type="submit" class="salir"><?= icono('salir') ?>Salir</button>
            </form>
          </div>
        </details>
      </div>
    </header>
    <div class="contenido">
