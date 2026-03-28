  </div><!-- /main-content -->
</div><!-- /layout -->

<script>
function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  sidebar.classList.toggle('active');
  overlay.classList.toggle('active');
}

// Close sidebar when clicking on a link on mobile
if (window.innerWidth <= 768) {
  document.querySelectorAll('.nav-item').forEach(item => {
    item.addEventListener('click', () => {
      toggleSidebar();
    });
  });
}
</script>
