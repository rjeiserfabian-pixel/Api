<?php /** Cierre comun de las paginas. Variables de _cabecera.php */ ?>
</main>

<footer class="pie-grande">
  <div class="contenedor pie-columnas">
    <div>
      <a class="pie-marca" href="<?= $url('/') ?>"><img src="<?= $recurso('logo.svg') ?>" alt="" width="46" height="39"> <?= h($marca) ?></a>
      <p>API de facturación electrónica para SUNAT (Perú).</p>
      <a class="boton boton-primario" href="<?= $url('/contacto') ?>">Solicitar acceso <?= ico('arrow') ?></a>
    </div>
    <nav aria-label="Producto">
      <h2>Producto</h2>
      <a href="<?= $url('/caracteristicas') ?>">Características</a>
      <a href="<?= $url('/como-funciona') ?>">Cómo funciona</a>
      <a href="<?= $url('/planes') ?>">Planes</a>
      <a href="<?= $url('/preguntas') ?>">Preguntas frecuentes</a>
    </nav>
    <nav aria-label="Desarrolladores">
      <h2>Desarrolladores</h2>
      <a href="<?= $url('/documentacion') ?>">Documentación</a>
      <a href="<?= h($docsUrl) ?>">Referencia de la API</a>
      <a href="<?= h($docsUrl . 'openapi.json') ?>">OpenAPI (JSON)</a>
      <a href="<?= $url('/caracteristicas#seguridad') ?>">Seguridad</a>
    </nav>
    <nav aria-label="Clientes">
      <h2>Clientes</h2>
      <a href="<?= h($portalUrl) ?>">Ingresar al portal</a>
      <a href="<?= $url('/verificar') ?>">Verificar un documento</a>
      <a href="<?= $url('/contacto') ?>">Contacto</a>
    </nav>
  </div>
  <div class="contenedor pie-legal">
    <p>© <?= (int) date('Y') ?> <?= h($marca) ?>. Servicio independiente: no está afiliado ni respaldado por la SUNAT. “SUNAT” es una denominación de su titular y se menciona solo para indicar compatibilidad.</p>
    <a href="#contenido">Volver arriba ↑</a>
  </div>
</footer>

<script src="<?= $recurso('sitio.js') ?>" defer></script>
</body>
</html>
