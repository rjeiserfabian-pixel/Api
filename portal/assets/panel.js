/* Menu lateral, pantalla completa y cierre de los desplegables del panel */
(function () {
  'use strict';
  var cuerpo = document.body;
  var estrecho = window.matchMedia('(max-width: 900px)');
  document.querySelectorAll('[data-menu]').forEach(function (b) {
    b.addEventListener('click', function () {
      cuerpo.classList.toggle(estrecho.matches ? 'menu-abierto' : 'menu-oculto');
    });
  });
  var pantalla = document.querySelector('[data-pantalla]');
  if (pantalla && document.fullscreenEnabled) {
    pantalla.hidden = false;
    pantalla.addEventListener('click', function () {
      if (document.fullscreenElement) { document.exitFullscreen(); } else { document.documentElement.requestFullscreen(); }
    });
  }
  function cerrar(salvo) {
    document.querySelectorAll('details.desplegable[open]').forEach(function (d) {
      if (!salvo || !d.contains(salvo)) { d.open = false; }
    });
  }
  document.addEventListener('click', function (e) { cerrar(e.target); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { cerrar(null); cuerpo.classList.remove('menu-abierto'); }
  });
}());
