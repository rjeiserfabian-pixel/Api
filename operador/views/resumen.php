<?php
include_once __DIR__ . '/../../portal/views/_iconos.php';
$w = $worker;
$nombresW = array('activo' => 'Activo', 'demorado' => 'Lento', 'detenido' => 'DETENIDO', 'nunca' => 'Nunca se inició');
$claseW = $w['estado'] === 'activo' ? 'bien' : ($w['estado'] === 'demorado' ? 'lento' : '');
$raiz = rtrim(str_replace('\\', '/', dirname(Vista::$base)), '/');
?>
<section class="portada">
  <div>
    <p class="saludo">Bienvenido al panel de administración</p>
    <h1>Resumen <span>del servicio</span></h1>
    <p class="texto">Gestiona empresas, cobros y solicitudes de plan de forma rápida y segura con NEXOFACT.</p>
    <a class="boton" href="#estadisticas"><?= icono('grafico') ?>Ver estadísticas<?= icono('flecha') ?></a>
  </div>
  <img src="<?= h($raiz . '/portal/assets/marco/portada.svg') ?>" alt="" width="480" height="280">
</section>

<section class="tarjeta" id="estadisticas">
  <div class="bloque-cab">
    <h2>Resumen del servicio</h2>
    <span class="pastilla"><?= icono('check') ?>Actualizado a las <?= h(date('H:i')) ?></span>
  </div>
  <div class="alerta-worker <?= $claseW ?>">
    <span class="redondo"><?= icono($claseW === 'bien' ? 'check' : 'alerta') ?></span>
    <div>
      <h3>Worker (reintentos y avisos en segundo plano) <span class="badge <?= $w['estado'] === 'activo' ? 'ok' : ($w['estado'] === 'demorado' ? 'espera' : 'mal') ?>"><?= h($nombresW[$w['estado']]) ?></span></h3>
      <p class="ayuda">Último latido: <?= h($w['ultimo'] ? $w['ultimo'] . ' (' . Salud::edadTexto($w['edad']) . ')' : 'nunca') ?></p>
      <?php if ($w['estado'] === 'detenido' || $w['estado'] === 'nunca'): ?>
        <p>El worker no está corriendo: los documentos con error <strong>no se reintentan</strong> y los webhooks <strong>no se envían</strong>.
          Inícielo con <code>php bin/worker.php</code> (en producción como tarea programada o servicio; ver la guía, sección 7).</p>
      <?php elseif ($w['estado'] === 'demorado'): ?>
        <p>El worker no ha dado señales hace unos minutos; puede estar procesando algo lento o a punto de caerse. Revise <code>logs/worker.log</code>.</p>
      <?php endif; ?>
      <div class="colas">
        <span>Reintentos programados: <strong><?= (int) $colas['reintentos_programados'] ?></strong> (vencidos: <?= (int) $colas['reintentos_vencidos'] ?>)</span>
        <span>Avisos pendientes: <strong><?= (int) $colas['entregas_pendientes'] ?></strong></span>
        <span>Avisos fallidos (7 días): <strong><?= (int) $colas['entregas_fallidas_7d'] ?></strong></span>
        <span>Documentos con error (7 días): <strong><?= (int) $colas['documentos_error_7d'] ?></strong></span>
        <?php if ($colas['espera_max'] > 120): ?><span><strong>Trabajo vencido esperando <?= h(Salud::edadTexto($colas['espera_max'])) ?></strong></span><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<div class="cifras">
  <div class="dato"><span class="redondo"><?= icono('empresa') ?></span><div class="etiqueta">Empresas activas</div><div class="cifra"><?= (int) $nEmpresas ?></div>
    <div class="ayuda"><?= (int) $nInactivas ?> desactivadas · <a href="<?= h(Vista::url('/empresas')) ?>">Ver</a></div></div>
  <div class="dato verde"><span class="redondo"><?= icono('usuarios') ?></span><div class="etiqueta">Usuarios del portal</div><div class="cifra"><?= (int) $nUsuarios ?></div>
    <div class="ayuda"><?= (int) $sinUsuarios ?> empresas sin ningún usuario</div></div>
  <div class="dato morado"><span class="redondo"><?= icono('documento') ?></span><div class="etiqueta">Documentos en producción (<?= h($periodo) ?>)</div><div class="cifra"><?= (int) $docsMes ?></div>
    <div class="ayuda">Aceptados o en proceso, todas las empresas</div></div>
  <div class="dato naranja"><span class="redondo"><?= icono('contacto') ?></span><div class="etiqueta">Contactos del sitio sin atender</div><div class="cifra"><?= (int) $nContactos ?></div>
    <div class="ayuda"><a href="<?= h(Vista::url('/contactos')) ?>">Ver bandeja</a></div></div>
  <div class="dato celeste"><span class="redondo"><?= icono('solicitud') ?></span><div class="etiqueta">Solicitudes de plan</div><div class="cifra"><?= (int) $nSolicitudes ?></div>
    <div class="ayuda"><a href="<?= h(Vista::url('/solicitudes')) ?>">Revisar</a></div></div>
</div>

<?php if ($nSinPlan > 0): ?>
  <div class="aviso info"><?= (int) $nSinPlan ?> empresa(s) activa(s) <strong>sin plan</strong>: no tienen ningún límite de velocidad ni de cuota. Asígneles un plan desde <a href="<?= h(Vista::url('/empresas')) ?>">Empresas</a>.</div>
<?php endif; ?>

<h2>Cerca del límite de su cuota (80 % o más)</h2>
<div class="tabla-scroll">
<table>
  <tr><th>Empresa</th><th>Plan</th><th>Usados</th><th>%</th></tr>
  <?php foreach ($cerca as $c): $pct = (int) round(100 * $c['usados'] / $c['cuota']); ?>
    <tr>
      <td><a href="<?= h(Vista::url('/empresas/' . $c['id'])) ?>"><?= h($c['ruc']) ?> · <?= h($c['razon_social']) ?></a></td>
      <td><?= h($c['plan']) ?></td>
      <td><?= (int) $c['usados'] ?> / <?= (int) $c['cuota'] ?></td>
      <td><span class="badge <?= $pct >= 100 ? 'mal' : 'espera' ?>"><?= $pct ?> %</span></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$cerca): ?><tr><td colspan="4" class="ayuda">Ninguna empresa está cerca de su límite este mes.</td></tr><?php endif; ?>
</table>
</div>
