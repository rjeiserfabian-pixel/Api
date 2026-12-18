<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h(isset($titulo) ? $titulo : 'Operador') ?> · <?= $_vista === 'login' ? 'NEXOFACT' : 'Operador API SUNAT' ?></title>
<?php $raizApp = rtrim(str_replace('\\', '/', dirname(Vista::$base)), '/'); $accesoCarpeta = $raizApp . '/portal/assets/acceso'; ?>
<?php if ($_vista === 'login'): // pantalla de acceso: diseno propio, sin los estilos del panel ?>
<link rel="stylesheet" href="<?= h($accesoCarpeta . '/acceso.css') ?>">
</head>
<body class="acceso-nx">
<?= $contenido ?>
<script src="<?= h($accesoCarpeta . '/acceso.js') ?>" defer></script>
</body>
</html>
<?php return; endif; ?>
<link rel="stylesheet" href="<?= h($raizApp . '/portal/assets/portal.css') ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/portal.css') ?>">
<link rel="stylesheet" href="<?= h(Vista::url('/assets/operador.css')) ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/operador/assets/operador.css') ?>">
<link rel="stylesheet" href="<?= h($raizApp . '/portal/assets/panel.css') ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/panel.css') ?>">
</head>
<body class="modo-operador">
<?php if ($_menu):
    $menu = array('resumen' => array('/', 'Resumen', 'inicio'), 'empresas' => array('/empresas', 'Empresas', 'empresa'), 'solicitudes' => array('/solicitudes', 'Solicitudes de plan', 'solicitud', $nSolicitudes),
        'cobros' => array('/cobros', 'Cobros', 'cobro', $nCobros), 'contactos' => array('/contactos', 'Contactos del sitio', 'contacto', $nContactos), 'planes' => array('/planes', 'Planes', 'plan'), 'tipo_cambio' => array('/tipo-cambio', 'Tipo de cambio', 'grafico'),
        'ajustes' => array('/ajustes', 'Ajustes', 'ajustes'), 'usuarios' => array('/usuarios', 'Usuarios', 'usuarios'), 'actividad' => array('/actividad', 'Actividad', 'actividad'), 'cuenta' => array('/cuenta', 'Mi cuenta', 'cuenta'));
    $wc = array('activo' => 'ok', 'demorado' => 'espera', 'detenido' => 'mal', 'nunca' => 'mal');
    $wt = array('activo' => 'Worker activo', 'demorado' => 'Worker lento', 'detenido' => 'Worker DETENIDO', 'nunca' => 'Worker sin iniciar');
    $avisos = array();
    if ($wc[$worker['estado']] === 'mal') {
        $avisos[] = array('n' => 1, 'texto' => 'El worker no está corriendo', 'url' => '/');
    }
    foreach (array(array($nSolicitudes, 'solicitud(es) de plan por revisar', '/solicitudes'), array($nCobros, 'cobro(s) por vencer o en gracia', '/cobros'), array($nContactos, 'contacto(s) del sitio sin atender', '/contactos')) as $x) {
        if ($x[0] > 0) {
            $avisos[] = array('n' => (int) $x[0], 'texto' => (int) $x[0] . ' ' . $x[1], 'url' => $x[2]);
        }
    }
    $marco = array('menu' => $menu, 'nombre' => $operador['nombre'], 'rol' => 'Operador', 'detalle' => $operador['email'], 'cuenta' => '/cuenta', 'promo' => '/planes',
        'buscar' => array('/empresas', 'q', 'Buscar empresa por RUC o nombre'), 'avisos' => $avisos,
        'extra' => '<a class="badge ' . $wc[$worker['estado']] . ' estado-worker" href="' . h(Vista::url('/')) . '" title="Último latido: ' . h($worker['ultimo'] ? $worker['ultimo'] : 'nunca') . '">' . h($wt[$worker['estado']]) . '</a>');
    include __DIR__ . '/../../portal/views/_marco_inicio.php';
endif; ?>
      <?php if (!empty($flash)): ?><div class="aviso <?= h($flash['tipo']) ?>" role="alert"><?= h($flash['msg']) ?></div><?php endif; ?>
      <?php if (!empty($secreto)): ?>
        <div class="secreto" role="alert">
          <strong><?= h($secreto['etiqueta']) ?></strong> — cópiela ahora: <u>no se vuelve a mostrar</u>.
          <code id="secreto-valor"><?= h($secreto['valor']) ?></code>
          <button type="button" class="chico" data-copiar="#secreto-valor">Copiar</button>
        </div>
      <?php endif; ?>
      <?= $contenido ?>
<?php if ($_menu) { include __DIR__ . '/../../portal/views/_marco_fin.php'; } ?>
<script src="<?= h($raizApp . '/portal/assets/portal.js') ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/portal.js') ?>" defer></script>
<script src="<?= h(Vista::url('/assets/operador.js')) ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/operador/assets/operador.js') ?>" defer></script>
<script src="<?= h($raizApp . '/portal/assets/panel.js') ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/panel.js') ?>" defer></script>
</body>
</html>
