</div><!-- /.ap-content -->
</main><!-- /.ap-main -->

<script>
// Sidebar toggle (mobile)
(function(){
    var toggle  = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('artistSidebar');
    var main    = document.getElementById('artistMain');
    if (!toggle || !sidebar) return;
    toggle.addEventListener('click', function(){
        sidebar.classList.toggle('open');
    });
    // Close sidebar when clicking outside on mobile
    main && main.addEventListener('click', function(){
        if (window.innerWidth <= 768 || window.matchMedia('(orientation: landscape) and (max-height: 520px)').matches) sidebar.classList.remove('open');
    });
})();

// Modal helpers
function apOpenModal(id) { var m = document.getElementById(id); if (m) m.classList.add('open'); }
function apCloseModal(id){ var m = document.getElementById(id); if (m) m.classList.remove('open'); }
document.addEventListener('click', function(e){
    if (e.target.classList.contains('ap-modal-overlay')) {
        e.target.classList.remove('open');
    }
});

// Auto-hide alerts
document.querySelectorAll('.ap-alert[data-auto-dismiss]').forEach(function(el){
    setTimeout(function(){ el.style.opacity='0'; el.style.transition='opacity 0.5s'; setTimeout(function(){ el.remove(); }, 500); }, 4000);
});
</script>
</body>
</html>
