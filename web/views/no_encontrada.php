<?php
/** Pagina 404. */
$activo = '';
$titulo = 'No encontrado · ' . $marca;
$descripcion = 'Página no encontrada.';
$sinIndexar = true;
include __DIR__ . '/_cabecera.php';
$sobre = 'Error 404';
$encabezado = 'Página no encontrada';
$bajada = 'La dirección que abrió no existe.';
include __DIR__ . '/_titulo.php';
include __DIR__ . '/_pie.php';
