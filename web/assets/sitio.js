// Sitio publico. Sin scripts en linea: la politica de seguridad solo permite este archivo.
(function () {
  'use strict';

  // Copiar un ejemplo de codigo: <button data-copiar="#idDelBloque">
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-copiar]') : null;
    if (!b) { return; }
    var el = document.querySelector(b.getAttribute('data-copiar'));
    if (!el) { return; }
    var texto = el.textContent;
    var listo = function () { var t = b.textContent; b.textContent = 'Copiado'; setTimeout(function () { b.textContent = t; }, 1500); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(texto).then(listo, function () {});
    }
  });

  // Pestanas: <div data-pestanas> con enlaces role="tab" hacia secciones .panel. Sin JavaScript se ven todas las secciones.
  Array.prototype.forEach.call(document.querySelectorAll('[data-pestanas]'), function (grupo) {
    var local = grupo.getAttribute('data-pestanas') === 'local'; // pestanas internas: no cambian la direccion
    var tabs = Array.prototype.slice.call(grupo.querySelectorAll('[role=tab]')).filter(function (t) { return t.closest('[data-pestanas]') === grupo; });
    var paneles = tabs.map(function (t) { return document.getElementById(t.getAttribute('href').slice(1)); });
    var elegir = function (i) {
      tabs.forEach(function (t, k) {
        t.setAttribute('aria-selected', k === i ? 'true' : 'false');
        paneles[k].hidden = k !== i;
      });
      var lista = tabs[i].closest('.pestanas-verticales');
      if (lista) {
        var propio = tabs[i].closest('details');
        Array.prototype.forEach.call(lista.querySelectorAll('details'), function (d) { d.open = d === propio; });
        var arriba = tabs[i].getBoundingClientRect().top - lista.getBoundingClientRect().top;
        if (arriba < 0 || arriba + tabs[i].offsetHeight > lista.clientHeight) { lista.scrollTop += arriba - lista.clientHeight / 3; }
      }
      var caja = grupo.querySelector('.doc-contenido');
      // en la documentacion, al cambiar de tema se vuelve al comienzo del texto
      if (caja && caja.getBoundingClientRect().top < 0) { caja.scrollIntoView(); }
    };
    var segunDireccion = function () {
      var i = local ? 0 : tabs.map(function (t) { return t.getAttribute('href'); }).indexOf(window.location.hash);
      elegir(i < 0 ? 0 : i);
    };
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function (e) {
        e.preventDefault();
        elegir(i);
        if (!local && window.history.replaceState) { window.history.replaceState(null, '', t.getAttribute('href')); }
      });
    });
    grupo.classList.add('con-pestanas');
    if (!local) { window.addEventListener('hashchange', segunDireccion); }
    segunDireccion();
  });

  // Buscador de la documentacion: filtra la lista de operaciones
  var buscar = document.getElementById('doc-buscar');
  if (buscar) {
    var sinTildes = function (t) { return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    var enlaces = Array.prototype.slice.call(document.querySelectorAll('.pestanas-verticales [data-buscar]'));
    buscar.hidden = false;
    buscar.addEventListener('input', function () {
      var q = sinTildes(buscar.value.trim());
      enlaces.forEach(function (a) { a.hidden = q !== '' && sinTildes(a.getAttribute('data-buscar')).indexOf(q) === -1; });
      // abre los grupos con resultados y oculta los que quedaron vacios
      var actual = document.querySelector('.pestanas-verticales [aria-selected="true"]');
      Array.prototype.forEach.call(document.querySelectorAll('.doc-grupo'), function (g) {
        var hay = g.querySelector('[data-buscar]:not([hidden])') !== null;
        g.hidden = !hay;
        g.open = q !== '' ? hay : g.contains(actual);
      });
    });
  }

  // Formulario de contacto: se envia sin recargar la pagina. Si algo falla, se envia de la forma normal.
  var form = document.getElementById('form-contacto');
  var estado = document.getElementById('contacto-estado');
  if (form && window.fetch && window.FormData) {
    var mostrar = function (clase, html) {
      estado.textContent = '';
      var d = document.createElement('div');
      d.className = 'aviso ' + clase;
      d.innerHTML = html; // solo textos fijos de este archivo (nunca datos del usuario)
      estado.appendChild(d);
      d.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var boton = form.querySelector('button[type=submit]');
      var textoBoton = boton.textContent;
      boton.disabled = true;
      boton.textContent = 'Enviando…';
      var sinErrores = function () {
        var m = form.querySelectorAll('.campo-error'); for (var i = 0; i < m.length; i++) { m[i].parentNode.removeChild(m[i]); }
        var inv = form.querySelectorAll('[aria-invalid]'); for (var j = 0; j < inv.length; j++) { inv[j].removeAttribute('aria-invalid'); }
      };
      sinErrores();
      fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { return { status: r.status, json: j }; }); })
        .then(function (r) {
          boton.disabled = false;
          boton.textContent = textoBoton;
          if (r.json && r.json.ok) {
            form.reset();
            mostrar('aviso-ok', '<strong>¡Gracias!</strong> Recibimos su solicitud. Le responderemos al correo que nos indicó.');
            return;
          }
          var errs = (r.json && r.json.errores) || {};
          var hay = false;
          Object.keys(errs).forEach(function (campo) {
            var input = document.getElementById(campo);
            if (input) {
              hay = true;
              input.setAttribute('aria-invalid', 'true');
              var p = document.createElement('p');
              p.className = 'campo-error';
              p.id = 'err-' + campo;
              p.textContent = errs[campo];
              input.parentNode.appendChild(p);
            }
          });
          mostrar('aviso-error', errs.general ? '' : '<strong>Revise el formulario.</strong> Hay datos por corregir.');
          if (errs.general) { estado.firstChild.textContent = errs.general; }
          if (!hay && !errs.general) { estado.firstChild.textContent = 'No se pudo enviar. Intente de nuevo.'; }
        })
        .catch(function () { form.submit(); });
    });
  }

  // Las tarjetas aparecen suavemente al desplazarse (nada queda oculto si no hay JavaScript o se pide menos movimiento)
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var vistas = new IntersectionObserver(function (lista) {
      lista.forEach(function (x) {
        if (!x.isIntersecting) { return; }
        x.target.classList.remove('por-aparecer');
        x.target.classList.add('aparecio');
        vistas.unobserve(x.target);
      });
    }, { rootMargin: '0px 0px -40px 0px' });
    Array.prototype.forEach.call(document.querySelectorAll('main .bloque .tarjeta, main .bloque .muestra, main .bloque .ventana, main .llamada'), function (el) {
      if (el.getBoundingClientRect().top < window.innerHeight || el.closest('.panel') || el.querySelector('.panel')) { return; }
      el.classList.add('por-aparecer');
      vistas.observe(el);
    });
  }
})();
