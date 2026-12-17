<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h(isset($titulo) ? $titulo : 'Portal') ?> · <?= $_vista === 'login' ? 'NEXOFACT' : 'API SUNAT' ?></title>
<?php $accesoCarpeta = rtrim(str_replace('\\', '/', dirname(Vista::$base)), '/') . '/portal/assets/acceso'; ?>
<?php if ($_vista === 'login'): // pantalla de acceso: diseno propio, sin los estilos del panel ?>
<link rel="stylesheet" href="<?= h($accesoCarpeta . '/acceso.css') ?>">
</head>
<body class="acceso-nx">
<?= $contenido ?>
<script src="<?= h($accesoCarpeta . '/acceso.js') ?>" defer></script>
</body>
</html>
<?php return; endif; ?>
<link rel="stylesheet" href="<?= h(Vista::url('/assets/portal.css')) ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/portal.css') ?>">
<link rel="stylesheet" href="<?= h(Vista::url('/assets/panel.css')) ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/panel.css') ?>">
</head>
<body>
<?php if ($_menu):
    $menu = array('resumen' => array('/', 'Resumen', 'inicio'), 'documentos' => array('/documentos', 'Documentos', 'documento'), 'llaves' => array('/llaves', 'Llaves API', 'llave'),
        'webhooks' => array('/webhooks', 'Webhooks', 'webhook'), 'certificado' => array('/certificado', 'Certificado digital', 'certificado'), 'credenciales' => array('/credenciales', 'Credenciales SUNAT', 'credencial'),
        'pdf' => array('/pdf', 'Comprobantes PDF', 'pdf'), 'plan' => array('/plan', 'Mi plan', 'plan'));
    if ($usuario['rol'] === 'admin') {
        $menu['actividad'] = array('/actividad', 'Actividad', 'actividad');
    }
    $menu['cuenta'] = array('/cuenta', 'Mi cuenta', 'cuenta');
    $extra = '<span class="entorno ' . ($entorno === 'live' ? 'live' : 'test') . '">' . ($entorno === 'live' ? 'PRODUCCIÓN' : 'PRUEBAS') . '</span>'
        . '<form class="linea" method="post" action="' . h(Vista::url('/entorno')) . '"><input type="hidden" name="_csrf" value="' . h($csrf) . '">'
        . '<input type="hidden" name="entorno" value="' . ($entorno === 'live' ? 'test' : 'live') . '"><input type="hidden" name="volver" value="' . h(isset($rutaActual) ? $rutaActual : '/') . '">'
        . '<button class="suave chico" type="submit">Cambiar a ' . ($entorno === 'live' ? 'pruebas' : 'producción') . '</button></form>';
    $marco = array('menu' => $menu, 'nombre' => $usuario['nombre'], 'rol' => $usuario['rol'] === 'admin' ? 'Administrador' : ucfirst($usuario['rol']),
        'detalle' => $empresa['razon_social'] . ' · RUC ' . $empresa['ruc'], 'cuenta' => '/cuenta', 'promo' => '/plan', 'extra' => $extra,
        'buscar' => array('/documentos', 'buscar', 'Buscar comprobante, ej. F001-125'),
        'avisos' => !empty($avisoCuenta) ? array(array('n' => 1, 'texto' => $avisoCuenta['texto'], 'url' => '/plan')) : array());
    include __DIR__ . '/_marco_inicio.php';
    ?>
      <p class="empresa-actual"><?= icono('empresa') ?><strong><?= h($empresa['razon_social']) ?></strong> · RUC <?= h($empresa['ruc']) ?></p>
<?php endif; ?>
      <?php if (!empty($flash)): ?><div class="aviso <?= h($flash['tipo']) ?>" role="alert"><?= h($flash['msg']) ?></div><?php endif; ?>
      <?php if (!empty($secreto)): ?>
        <div class="secreto" role="alert">
          <strong><?= h($secreto['etiqueta']) ?></strong> — guárdelo ahora: <u>no se vuelve a mostrar</u>.
          <code id="secreto-valor"><?= h($secreto['valor']) ?></code>
          <button type="button" class="chico" data-copiar="#secreto-valor">Copiar</button>
        </div>
      <?php endif; ?>
      <?= $contenido ?>
<?php if ($_menu) { include __DIR__ . '/_marco_fin.php'; } ?>
<script src="<?= h(Vista::url('/assets/portal.js')) ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/portal.js') ?>" defer></script>
<script src="<?= h(Vista::url('/assets/panel.js')) ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/portal/assets/panel.js') ?>" defer></script>
</body>
</html>
