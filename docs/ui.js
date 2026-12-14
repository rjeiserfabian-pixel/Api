// Visor de la especificacion OpenAPI. "Try it out" desactivado: la documentacion es de solo lectura.
window.addEventListener('load', function () {
  window.ui = SwaggerUIBundle({
    url: 'openapi.json',
    dom_id: '#swagger-ui',
    deepLinking: true,
    docExpansion: 'list',
    defaultModelsExpandDepth: 0,
    supportedSubmitMethods: [],
    tagsSorter: 'alpha'
  });
});

// "Volver al sitio": si el sitio publico esta en otro dominio (ver deploy/), se usa la pagina de la que se vino.
(function () {
  var a = document.getElementById('volver');
  var r = document.referrer;
  if (!a || !r) { return; }
  var u = new URL(r);
  if (u.pathname.indexOf('/documentacion') !== -1) { a.href = r; } else if (u.origin !== window.location.origin) { a.href = u.origin + '/documentacion'; }
})();
