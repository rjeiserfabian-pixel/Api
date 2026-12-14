/* Pantalla de acceso: boton para mostrar u ocultar la contrasena (sin JavaScript el boton no aparece). */
(function () {
  var botones = document.querySelectorAll('[data-ver]');
  Array.prototype.forEach.call(botones, function (b) {
    var campo = document.getElementById(b.getAttribute('data-ver'));
    if (!campo) { return; }
    b.hidden = false;
    b.addEventListener('click', function () {
      var ver = campo.type === 'password';
      campo.type = ver ? 'text' : 'password';
      b.setAttribute('aria-pressed', ver ? 'true' : 'false');
      b.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
      campo.focus();
    });
  });
})();
