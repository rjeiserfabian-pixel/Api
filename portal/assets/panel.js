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

// Filtro en vivo: <input data-filtrar> oculta las filas de las tablas de la pagina que no contienen lo que se escribe
// (sin importar mayusculas ni tildes). Con Enter el formulario sigue haciendo la busqueda normal en el servidor.
(function () {
  'use strict';
  var campos = document.querySelectorAll('input[data-filtrar]');
  if (!campos.length) { return; }
  function limpio(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim(); }
  var estado = null;
  function marcador() {
    if (estado) { return estado; }
    var primera = document.querySelector('.contenido table');
    if (!primera) { return null; }
    estado = document.createElement('p');
    estado.className = 'filtro-estado';
    estado.hidden = true;
    estado.setAttribute('aria-live', 'polite');
    var caja = primera.closest('.tabla-scroll') || primera;
    caja.parentNode.insertBefore(estado, caja);
    return estado;
  }
  function filtrar(texto) {
    var q = limpio(texto), total = 0, visibles = 0;
    document.querySelectorAll('.contenido table tbody tr').forEach(function (tr) {
      if (tr.cells.length < 2 || tr.closest('[role=tabpanel][hidden]')) { return; } // fila de "sin datos" u otra pestaña
      if (!tr.hasAttribute('data-texto')) { tr.setAttribute('data-texto', limpio(tr.textContent)); }
      var ok = q === '' || tr.getAttribute('data-texto').indexOf(q) !== -1;
      tr.hidden = !ok;
      total++;
      if (ok) { visibles++; }
    });
    var m = marcador();
    if (!m || total === 0) { return; }
    if (q === '') { m.hidden = true; return; }
    m.hidden = false;
    m.innerHTML = visibles ? 'Mostrando <strong>' + visibles + '</strong> de ' + total + ' en esta página' : 'Ninguna coincidencia con «<strong></strong>» en esta página. Pulse Enter para buscar en todo el sistema.';
    if (!visibles) { m.querySelector('strong').textContent = texto.trim(); }
  }
  campos.forEach(function (c) {
    c.addEventListener('input', function () {
      campos.forEach(function (otro) { if (otro !== c) { otro.value = c.value; } });
      filtrar(c.value);
    });
  });
  var inicial = "";
  campos.forEach(function (c) { if (!inicial) { inicial = c.value; } });
  if (inicial) { filtrar(inicial); }
}());

// Ventanas emergentes: <button data-abrir="id"> abre el <dialog id="id">; se cierra con [data-cerrar], Escape o clic fuera.
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var abrir = e.target.closest('[data-abrir]');
    if (abrir) {
      var d = document.getElementById(abrir.getAttribute('data-abrir'));
      if (d && d.showModal) { d.showModal(); var c = d.querySelector('input:not([type=hidden])'); if (c) { c.focus(); } }
      return;
    }
    var cerrar = e.target.closest('[data-cerrar]');
    if (cerrar) { cerrar.closest('dialog').close(); }
  });
  document.querySelectorAll('dialog.modal').forEach(function (d) {
    var fuera = false;
    d.addEventListener('mousedown', function (e) { fuera = e.target === d; });
    d.addEventListener('click', function (e) { if (fuera && e.target === d) { d.close(); } });
  });
}());

// Pestañas: <div data-tabs> con botones [data-tab="id"]; recuerda la elegida al volver de guardar.
(function () {
  'use strict';
  var barra = document.querySelector('[data-tabs]');
  if (!barra) { return; }
  var botones = Array.prototype.slice.call(barra.querySelectorAll('[data-tab]'));
  var clave = 'pestana:' + location.pathname;
  function elegir(id) {
    botones.forEach(function (b) {
      var si = b.getAttribute('data-tab') === id;
      b.setAttribute('aria-selected', si ? 'true' : 'false');
      var p = document.getElementById(b.getAttribute('data-tab'));
      if (p) { p.hidden = !si; }
    });
    try { sessionStorage.setItem(clave, id); } catch (x) { /* sin almacenamiento */ }
  }
  botones.forEach(function (b) { b.addEventListener('click', function () { elegir(b.getAttribute('data-tab')); }); });
  var previa = null;
  try { previa = sessionStorage.getItem(clave); } catch (x) { /* sin almacenamiento */ }
  elegir(botones.some(function (b) { return b.getAttribute('data-tab') === previa; }) ? previa : botones[0].getAttribute('data-tab'));
}());

// Ventana que debe abrirse al cargar (ej. al llegar desde una solicitud de plan con el pago ya propuesto)
(function () {
  'use strict';
  var d = document.querySelector('dialog[data-abierto]');
  if (d && d.showModal) { d.showModal(); }
}());
