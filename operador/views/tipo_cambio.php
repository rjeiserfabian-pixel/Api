<?php
include_once __DIR__ . '/../../portal/views/_iconos.php';
$dias = array(1 => 'lun', 2 => 'mar', 3 => 'mié', 4 => 'jue', 5 => 'vie', 6 => 'sáb', 7 => 'dom');
$meses = array('01' => 'enero', '02' => 'febrero', '03' => 'marzo', '04' => 'abril', '05' => 'mayo', '06' => 'junio', '07' => 'julio', '08' => 'agosto', '09' => 'septiembre', '10' => 'octubre', '11' => 'noviembre', '12' => 'diciembre');
$nombreMes = $meses[substr($mes, 5, 2)] . ' ' . substr($mes, 0, 4);
$h0 = $estado['hoy'];
$m0 = $estado['manana'];
$hayError = $estado['error'] !== '';
?>
<h1>Tipo de cambio <span class="ayuda">USD / PEN</span></h1>
<p class="ayuda">Los sistemas comerciales consultan <code>GET /v1/tipo-cambio</code> con su API key y reciben el valor de la fecha pedida. Aquí ve el historial, corrige un valor a mano y fuerza la descarga.
  El valor de cada fecha es el que publica la SUNAT: el cierre de la SBS del último día hábil anterior (por eso el valor de mañana se conoce hoy por la noche).</p>

<div class="cifras">
  <div class="dato <?= $h0 ? 'verde' : 'naranja' ?>"><span class="redondo"><?= icono($h0 ? 'check' : 'alerta') ?></span>
    <div class="etiqueta">Hoy, <?= h($dias[(int) date('N')]) ?> <?= h(date('d/m')) ?></div>
    <?php if ($h0): ?>
      <div class="cifra"><?= h(TipoCambio::texto($h0['compra'])) ?> <span class="ayuda">compra</span> · <?= h(TipoCambio::texto($h0['venta'])) ?> <span class="ayuda">venta</span></div>
      <div class="ayuda"><?= $h0['fuente'] === 'MANUAL' ? '<span class="badge espera">manual</span>' : '<span class="badge ok">SUNAT</span>' ?> Cierre SBS del <?= h($h0['cierre_sbs'] ? $h0['cierre_sbs'] : '—') ?></div>
    <?php else: ?>
      <div class="cifra">Sin valor</div>
      <div class="ayuda">El BCRP aún no publica el cierre. Los sistemas reciben un error hasta que llegue. Puede <button type="button" class="enlace" data-abrir="modal-manual">registrarlo a mano</button>.</div>
    <?php endif; ?>
  </div>
  <div class="dato <?= $m0 ? 'celeste' : '' ?>"><span class="redondo"><?= icono('grafico') ?></span>
    <div class="etiqueta">Mañana, <?= h($dias[(int) date('N', strtotime('+1 day'))]) ?> <?= h(date('d/m', strtotime('+1 day'))) ?></div>
    <?php if ($m0): ?>
      <div class="cifra"><?= h(TipoCambio::texto($m0['compra'])) ?> <span class="ayuda">compra</span> · <?= h(TipoCambio::texto($m0['venta'])) ?> <span class="ayuda">venta</span></div>
      <div class="ayuda">Ya publicado</div>
    <?php else: ?>
      <div class="cifra">Aún no</div>
      <div class="ayuda">Se publica al cierre del día de hoy.</div>
    <?php endif; ?>
  </div>
  <div class="dato <?= $hayError ? 'naranja' : 'morado' ?>"><span class="redondo"><?= icono($hayError ? 'alerta' : 'nube') ?></span>
    <div class="etiqueta">Descarga automática (BCRP)</div>
    <div class="cifra"><?= $estado['ultima_descarga'] !== '' ? h(substr($estado['ultima_descarga'], 11, 5)) : '—' ?></div>
    <div class="ayuda"><?= $estado['ultima_descarga'] !== '' ? 'Última descarga correcta: ' . h(substr($estado['ultima_descarga'], 0, 10)) : 'Aún no hay descargas.' ?> · <?= (int) $estado['total'] ?> fechas guardadas</div>
    <?php if ($hayError): ?><div class="ayuda"><strong>Último error:</strong> <?= h($estado['error']) ?></div><?php endif; ?>
  </div>
</div>

<div class="acciones-tc">
  <button type="button" data-abrir="modal-manual">Registrar o corregir a mano</button>
  <form method="post" action="<?= h(Vista::url('/tipo-cambio/actualizar')) ?>" class="en-linea">
    <input type="hidden" name="_csrf" value="<?= h($csrf) ?>"><input type="hidden" name="mes" value="<?= h($mes) ?>">
    <button class="suave" type="submit">Actualizar ahora</button>
  </form>
  <button type="button" class="suave" data-abrir="modal-cargar">Cargar historial</button>
</div>

<h2>Historial · <?= h($nombreMes) ?></h2>
<form class="filtros" method="get" action="<?= h(Vista::url('/tipo-cambio')) ?>">
  <div><a class="boton suave" href="<?= h(Vista::url('/tipo-cambio?mes=' . $mesAnt)) ?>">&larr; <?= h($meses[substr($mesAnt, 5, 2)]) ?></a></div>
  <div><label for="mes">Mes</label><input id="mes" type="month" name="mes" value="<?= h($mes) ?>" min="2000-01" max="<?= h(date('Y-m', strtotime('+1 month'))) ?>"></div>
  <div><button type="submit">Ver</button></div>
  <div><a class="boton suave" href="<?= h(Vista::url('/tipo-cambio?mes=' . $mesSig)) ?>"><?= h($meses[substr($mesSig, 5, 2)]) ?> &rarr;</a></div>
  <div><label for="q">Buscar en la lista</label><input id="q" type="search" maxlength="30" placeholder="Fecha, valor, manual…" data-filtrar autocomplete="off"></div>
</form>
<div class="tabla-scroll">
<table>
  <tr><th>Fecha</th><th>Compra</th><th>Venta</th><th>Fuente</th><th>Cierre SBS</th><th>Actualizado</th><th>Detalle</th><th></th></tr>
  <?php foreach ($filas as $f): $esHoy = $f['fecha'] === $hoy; ?>
    <tr<?= $esHoy ? ' class="resaltada"' : '' ?>>
      <td class="mono"><strong><?= h($f['fecha']) ?></strong> <span class="ayuda"><?= h($dias[(int) date('N', strtotime($f['fecha']))]) ?><?= $esHoy ? ' · hoy' : '' ?></span></td>
      <td class="mono"><?= h(TipoCambio::texto($f['compra'])) ?></td>
      <td class="mono"><?= h(TipoCambio::texto($f['venta'])) ?></td>
      <td><?= $f['fuente'] === 'MANUAL' ? '<span class="badge espera">manual</span>' : '<span class="badge ok">SUNAT</span>' ?></td>
      <td class="mono"><?= h($f['cierre_sbs'] ? $f['cierre_sbs'] : '—') ?></td>
      <td class="mono"><?= h($f['actualizado']) ?></td>
      <td><?= $f['fuente'] === 'MANUAL' ? h($f['registrado_por']) . '<br><span class="ayuda">' . h($f['nota']) . '</span>' : '<span class="ayuda">BCRP</span>' ?></td>
      <td>
        <button type="button" class="suave chico" data-corregir="<?= h($f['fecha']) ?>" data-compra="<?= h(TipoCambio::texto($f['compra'])) ?>" data-venta="<?= h(TipoCambio::texto($f['venta'])) ?>">Corregir</button>
        <?php if ($f['fuente'] === 'MANUAL'): ?>
          <button type="button" class="suave chico" data-restaurar="<?= h($f['fecha']) ?>">Volver al automático</button>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$filas): ?><tr><td colspan="8" class="ayuda">No hay fechas guardadas en este mes. Use «Cargar historial» o «Actualizar ahora».</td></tr><?php endif; ?>
</table>
</div>
<p class="ayuda">Sábados, domingos y feriados tienen el mismo valor que el último día hábil, igual que en la SUNAT. Un valor manual nunca lo pisa la descarga automática.</p>

<h2>Cambios manuales recientes</h2>
<div class="tabla-scroll">
<table>
  <tr><th>Cuándo</th><th>Fecha</th><th>Antes (compra / venta)</th><th>Ahora (compra / venta)</th><th>Quién</th><th>Motivo</th></tr>
  <?php foreach ($cambios as $c): ?>
    <tr>
      <td class="mono"><?= h($c['creado']) ?></td>
      <td class="mono"><?= h($c['fecha']) ?></td>
      <td class="mono"><?= $c['compra_antes'] !== null ? h(TipoCambio::texto($c['compra_antes'])) . ' / ' . h(TipoCambio::texto($c['venta_antes'])) : '—' ?></td>
      <td class="mono"><strong><?= h(TipoCambio::texto($c['compra_nueva'])) ?> / <?= h(TipoCambio::texto($c['venta_nueva'])) ?></strong></td>
      <td><?= h($c['usuario']) ?></td>
      <td><?= h($c['motivo']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$cambios): ?><tr><td colspan="6" class="ayuda">Todavía no se registró ningún cambio manual.</td></tr><?php endif; ?>
</table>
</div>

<dialog class="modal ancho" id="modal-manual" aria-labelledby="modal-manual-titulo">
  <div class="modal-cab">
    <h2 id="modal-manual-titulo">Registrar o corregir a mano</h2>
    <button type="button" class="modal-x" data-cerrar aria-label="Cerrar">&times;</button>
  </div>
  <form method="post" action="<?= h(Vista::url('/tipo-cambio/manual')) ?>" id="form-manual">
    <input type="hidden" name="_csrf" value="<?= h($csrf) ?>"><input type="hidden" name="mes" value="<?= h($mes) ?>">
    <div class="form-plan">
      <div><label for="mf">Fecha para la que rige</label><input id="mf" type="date" name="fecha" value="<?= h($hoy) ?>" required min="2000-01-01"></div>
      <div><label for="mc">Compra (S/ por US$)</label><input id="mc" type="text" name="compra" required inputmode="decimal" maxlength="8" placeholder="3.473" autocomplete="off"></div>
      <div><label for="mv">Venta (S/ por US$)</label><input id="mv" type="text" name="venta" required inputmode="decimal" maxlength="8" placeholder="3.480" autocomplete="off"></div>
    </div>
    <label for="mm">Motivo (queda en la bitácora)</label>
    <input id="mm" type="text" name="motivo" required minlength="5" maxlength="300" placeholder="Ej. El BCRP aún no publica; copiado de la web de SUNAT" autocomplete="off">
    <label class="check"><input type="checkbox" name="salto" value="1"> Confirmo que el valor es correcto aunque difiera más de 3 % del día anterior</label>
    <label for="mp">Su contraseña, para confirmar</label>
    <input id="mp" type="password" name="clave_actual" required autocomplete="current-password" maxlength="128">
    <div class="ayuda">Copie los valores de la <strong>fecha</strong> que muestra la SUNAT (no del día anterior). Desde que lo guarda, todos los sistemas reciben este valor y no se vuelve a pisar solo.</div>
    <p><button type="submit">Guardar</button> <button type="button" class="suave" data-cerrar>Cancelar</button></p>
  </form>
</dialog>

<dialog class="modal" id="modal-restaurar" aria-labelledby="modal-restaurar-titulo">
  <div class="modal-cab">
    <h2 id="modal-restaurar-titulo">Volver al valor automático</h2>
    <button type="button" class="modal-x" data-cerrar aria-label="Cerrar">&times;</button>
  </div>
  <form method="post" action="<?= h(Vista::url('/tipo-cambio/restaurar')) ?>" id="form-restaurar">
    <input type="hidden" name="_csrf" value="<?= h($csrf) ?>"><input type="hidden" name="mes" value="<?= h($mes) ?>"><input type="hidden" name="fecha" value="">
    <p>Se descarta el valor manual del <strong id="restaurar-fecha"></strong> y se vuelve a bajar el del BCRP. Queda anotado en la bitácora.</p>
    <label for="rp">Su contraseña, para confirmar</label>
    <input id="rp" type="password" name="clave_actual" required autocomplete="current-password" maxlength="128">
    <p><button type="submit">Volver al automático</button> <button type="button" class="suave" data-cerrar>Cancelar</button></p>
  </form>
</dialog>

<dialog class="modal" id="modal-cargar" aria-labelledby="modal-cargar-titulo">
  <div class="modal-cab">
    <h2 id="modal-cargar-titulo">Cargar historial desde el BCRP</h2>
    <button type="button" class="modal-x" data-cerrar aria-label="Cerrar">&times;</button>
  </div>
  <form method="post" action="<?= h(Vista::url('/tipo-cambio/cargar')) ?>">
    <input type="hidden" name="_csrf" value="<?= h($csrf) ?>"><input type="hidden" name="mes" value="<?= h($mes) ?>">
    <div class="form-plan">
      <div><label for="cd">Desde</label><input id="cd" type="date" name="desde" required min="2000-01-01" max="<?= h($hoy) ?>" value="<?= h(date('Y-01-01')) ?>"></div>
      <div><label for="ch">Hasta</label><input id="ch" type="date" name="hasta" required min="2000-01-01" max="<?= h($hoy) ?>" value="<?= h($hoy) ?>"></div>
    </div>
    <div class="ayuda">Máximo 10 años por vez. Solo agrega o corrige fechas automáticas: los valores manuales se conservan. Puede tardar unos segundos.</div>
    <p><button type="submit">Cargar</button> <button type="button" class="suave" data-cerrar>Cancelar</button></p>
  </form>
</dialog>
