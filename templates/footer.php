<?php // templates/footer.php ?>
    <!-- /Sidebar end -->

    <!-- Header + Content wrapper (main) dibuka di header.php -->
  </div> <!-- .min-h-screen flex -->
  <script>
    // Toggle sidebar on small screens (optional)
    const btn = document.getElementById('btnSidebar');
    if(btn){
      btn.addEventListener('click', () => {
        const sb = document.getElementById('sidebar');
        sb.classList.toggle('hidden');
      });
    }
  </script>
</body>
</html>
