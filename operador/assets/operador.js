// Panel del operador. Sin scripts en linea: la politica de seguridad solo permite este archivo.
(function () {
  'use strict';
  // Registrar un pago: al elegir plan o periodo se propone el monto segun los precios del plan (editable).
  var f = document.getElementById('form-pago');
  if (!f) { return; }
  var plan = f.querySelector('[name=plan_id]');
  var per = f.querySelector('[name=periodo]');
  var monto = f.querySelector('[name=monto]');
  if (!plan || !per || !monto) { return; }
  var proponer = function () {
    var o = plan.options[plan.selectedIndex];
    var v = o ? o.getAttribute(per.value === 'anual' ? 'data-a' : 'data-m') : null;
    if (v) { monto.value = v; }
  };
  plan.addEventListener('change', proponer);
  per.addEventListener('change', proponer);
})();

// Tipo de cambio: "Corregir" y "Volver al automático" abren su ventana con los datos de la fila elegida.
(function () {
  'use strict';
  var manual = document.getElementById('modal-manual');
  var restaurar = document.getElementById('modal-restaurar');
  if (!manual && !restaurar) { return; }
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-corregir]');
    if (c && manual) {
      var f = document.getElementById('form-manual');
      f.querySelector('[name=fecha]').value = c.getAttribute('data-corregir');
      f.querySelector('[name=compra]').value = c.getAttribute('data-compra');
      f.querySelector('[name=venta]').value = c.getAttribute('data-venta');
      f.querySelector('[name=motivo]').value = '';
      f.querySelector('[name=salto]').checked = false;
      manual.showModal();
      f.querySelector('[name=compra]').focus();
      return;
    }
    var r = e.target.closest('[data-restaurar]');
    if (r && restaurar) {
      var g = document.getElementById('form-restaurar');
      g.querySelector('[name=fecha]').value = r.getAttribute('data-restaurar');
      document.getElementById('restaurar-fecha').textContent = r.getAttribute('data-restaurar');
      restaurar.showModal();
    }
  });
}());
