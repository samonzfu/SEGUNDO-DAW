// PawCare · JavaScript mínimo: confirmación de borrado y modo claro/oscuro
document.addEventListener('submit', function (e) {
  var m = e.target.getAttribute && e.target.getAttribute('data-confirm');
  if (m && !window.confirm(m)) e.preventDefault();
});
var btn = document.getElementById('tema-boton');
if (btn) btn.addEventListener('click', function () {
  var n = document.documentElement.dataset.tema === 'oscuro' ? 'claro' : 'oscuro';
  document.documentElement.dataset.tema = n;
  try { localStorage.setItem('pc-tema', n); } catch (e) {}
});
