<script>
// Drop-down menus ("Browse papers", the account menu). A mouse hovers them open (CSS); a tap, or a click on a
// plain button, toggles them; Escape or a click anywhere else closes them.
document.querySelectorAll('.menu').forEach(function (menu) {
  var btn = menu.querySelector('.menu-btn');
  if (!btn) return;
  function set(open) { menu.classList.toggle('is-open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
  btn.addEventListener('click', function (e) {
    // "Browse papers" is a link: a mouse click goes to its landing page. A button, or a tap, opens the menu instead.
    if (btn.tagName === 'BUTTON' || window.matchMedia('(hover: none)').matches) { e.preventDefault(); set(!menu.classList.contains('is-open')); }
  });
  document.addEventListener('pointerdown', function (e) { if (!menu.contains(e.target)) set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
});
</script>
