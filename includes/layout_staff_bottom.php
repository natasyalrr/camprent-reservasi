</div><!-- /.lg:pl-72 -->
<script>
(function () {
  var sb = document.getElementById('staff-sidebar'), ov = document.getElementById('staff-overlay'), bt = document.getElementById('staff-menu-btn');
  if (!sb || !bt) return;
  function set(open) {
    sb.classList.toggle('-translate-x-full', !open);
    ov.classList.toggle('hidden', !open);
    bt.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  bt.addEventListener('click', function () { set(sb.classList.contains('-translate-x-full')); });
  ov.addEventListener('click', function () { set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
})();
</script>
</body>
</html>
