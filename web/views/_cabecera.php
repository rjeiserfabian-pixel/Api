<?php
/**
 * Inicio comun de todas las paginas del sitio: <head>, cabecera y menu.
 * Espera: $marca, $base, $appUrl. La vista define $titulo, $descripcion, $activo (ruta del menu) y opcionalmente $sinIndexar.
 */
require_once __DIR__ . '/_iconos.php';
$portalUrl = $appUrl . '/portal/';
$docsUrl = $appUrl . '/docs/';
$url = function ($ruta) use ($base) {
    return h($base . $ruta);
};
$recurso = function ($archivo) use ($base) {
    return h($base . '/assets/' . $archivo . '?v=' . @filemtime(dirname(__DIR__) . '/assets/' . $archivo));
};
$menu = array('/' => 'Inicio', '/caracteristicas' => 'Características', '/como-funciona' => 'Cómo funciona', '/documentacion' => 'Documentación',
    '/planes' => 'Planes', '/preguntas' => 'Preguntas', '/contacto' => 'Contacto');
$marcaPropia = $marca === 'NexoFact';
$logo = function () use ($url, $recurso, $marca, $marcaPropia) {
    return '<a class="logo" href="' . $url('/') . '" aria-label="' . h($marca) . ' — inicio"><img src="' . $recurso('logo.svg') . '" alt="" width="50" height="42">'
        . '<span class="logo-texto"><span class="logo-nombre">' . ($marcaPropia ? 'NEXO<em>FACT</em>' : h($marca)) . '</span>'
        . '<span class="logo-lema">Electronic Invoicing API</span></span></a>';
};
$enlaces = function () use ($menu, $activo, $url) {
    $s = '';
    foreach ($menu as $ruta => $nombre) {
        $aqui = $ruta === $activo;
        $s .= '<a href="' . $url($ruta) . '"' . ($aqui ? ' class="activo" aria-current="page"' : '') . '>' . ($ruta === '/' ? ico('inicio') : '') . h($nombre) . '</a>';
    }
    return $s;
};
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?></title>
<meta name="description" content="<?= h($descripcion) ?>">
<?php if (!empty($sinIndexar)): ?><meta name="robots" content="noindex, nofollow">
<?php endif; ?><meta name="theme-color" content="#0b5cff">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= h($titulo) ?>">
<meta property="og:description" content="<?= h($descripcion) ?>">
<meta property="og:locale" content="es_PE">
<link rel="icon" type="image/svg+xml" href="<?= $recurso('logo.svg') ?>">
<link rel="stylesheet" href="<?= $recurso('sitio.css') ?>">
</head>
<body class="pagina-<?= h($activo === '/' ? 'inicio' : trim($activo, '/')) ?>">
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="cabecera">
  <div class="contenedor cabecera-fila">
    <?= $logo() ?>
    <nav class="menu" aria-label="Principal"><?= $enlaces() ?></nav>
    <div class="cabecera-acciones">
      <a class="enlace-ingresar" href="<?= h($portalUrl) ?>">Ingresar</a>
      <a class="boton boton-primario boton-acceso" href="<?= $url('/contacto') ?>"><?= ico('usuario') ?> Solicitar acceso <?= ico('arrow') ?></a>
      <details class="menu-movil">
        <summary aria-label="Abrir el menú"><?= ico('menu') ?></summary>
        <nav aria-label="Principal (móvil)"><?= $enlaces() ?><a href="<?= $url('/verificar') ?>">Verificar documento</a><a href="<?= h($portalUrl) ?>">Ingresar</a></nav>
      </details>
    </div>
  </div>
</header>

<main id="contenido">
