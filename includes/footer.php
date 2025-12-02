<footer class="text-center mt-5 py-4 bg-light">
  <div class="container">
    <small>© 2025 Mindanao Institute. All rights reserved.</small>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
<script>
// Make main dashboard react to sidebar slide/expand by toggling a body class
document.addEventListener('DOMContentLoaded', function () {
  const sidebar = document.getElementById('mainSidebar');
  if (!sidebar) return;

  // Hover handlers (desktop)
  sidebar.addEventListener('mouseenter', () => document.body.classList.add('sidebar-expanded'));
  sidebar.addEventListener('mouseleave', () => document.body.classList.remove('sidebar-expanded'));

  // For touch / toggle devices, also toggle on focus/click — allow idempotent toggles
  let touchTimer = null;
  sidebar.addEventListener('touchstart', () => {
    // Quickly toggle the expanded state on touch devices
    document.body.classList.toggle('sidebar-expanded');
    // Clear any previous timer, then auto-collapse after 5s to avoid stuck state
    if (touchTimer) clearTimeout(touchTimer);
    touchTimer = setTimeout(() => document.body.classList.remove('sidebar-expanded'), 5000);
  });
});
</script>
</body>
</html>