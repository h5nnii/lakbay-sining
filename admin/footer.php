</main><!-- /.admin-main -->

<!-- Sidebar Overlay for Mobile -->
<div id="sidebarOverlay" style="display:none;position:fixed;top:0;right:0;bottom:0;left:0;background:rgba(61,43,31,0.55);z-index:1150;" onclick="closeSidebar()"></div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<!-- Core App Script -->
<script>
(function(){
    'use strict';

    /* ---- Sidebar Toggle ---- */
    const sidebar   = document.getElementById('adminSidebar');
    const overlay   = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('sidebarToggle');

    function openSidebar(){
        if(!sidebar) return;
        sidebar.classList.add('open');
        if(overlay) overlay.style.display = 'block';
    }
    window.closeSidebar = function(){
        if(!sidebar) return;
        sidebar.classList.remove('open');
        if(overlay) overlay.style.display = 'none';
    };
    if(toggleBtn) toggleBtn.addEventListener('click', openSidebar);

    /* ---- Logout confirmation ---- */
    window.confirmLogout = function(e){
        e.preventDefault();
        showLogoutModal();
        return false;
    };

    function showLogoutModal(){
        const existing = document.getElementById('logoutModal');
        if(existing){ existing.classList.add('open'); return; }

        const modalOverlay = document.createElement('div');
        modalOverlay.id = 'logoutModal';
        modalOverlay.className = 'modal-overlay';
        modalOverlay.innerHTML = `
            <div class="modal" style="max-width:360px;">
                <div class="modal-header">
                    <h3 class="modal-title"><i class="fas fa-right-from-bracket"></i> Log Out</h3>
                    <button class="modal-close" onclick="document.getElementById('logoutModal').classList.remove('open')">&times;</button>
                </div>
                <div class="modal-body" style="text-align:center;padding:2rem 1.5rem;">
                    <div style="font-size:2.5rem;margin-bottom:1rem;opacity:0.6;color:var(--wood-dark);">
                        <i class="fas fa-right-from-bracket"></i>
                    </div>
                    <p style="color:var(--wood-medium);font-size:0.95rem;margin:0;">
                        Are you sure you want to log out of the<br>
                        <strong style="color:var(--wood-dark);">SAN JUAN Admin Portal</strong>?
                    </p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" onclick="document.getElementById('logoutModal').classList.remove('open')">Cancel</button>
                    <a href="<?php echo BASE_URL; ?>manage/logout.php" class="btn btn-danger btn-sm">Yes, Log Out</a>
                </div>
            </div>`;
        document.body.appendChild(modalOverlay);
        modalOverlay.classList.add('open');
    }

    /* ---- Alert auto-dismiss ---- */
    document.querySelectorAll('.alert').forEach(function(el){
        setTimeout(function(){ el.style.transition='opacity 0.5s'; el.style.opacity='0'; setTimeout(function(){ el.remove(); },500); }, 5000);
    });

    /* ---- Tab System ---- */
    window.switchTab = function(tabId, btn){
        const container = btn ? btn.closest('[data-tabs]') : document;
        if(!container){ return; }

        container.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        container.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));

        const panel = document.getElementById(tabId);
        if(panel) panel.classList.add('active');
        if(btn)   btn.classList.add('active');
    };

    /* ---- Modal Helpers ---- */
    window.openModal = function(id){
        const m = document.getElementById(id);
        if(m) m.classList.add('open');
    };
    window.closeModal = function(id){
        const m = document.getElementById(id);
        if(m) m.classList.remove('open');
    };

    // Close modal on overlay click
    document.addEventListener('click', function(e){
        if(e.target.classList.contains('modal-overlay')){
            e.target.classList.remove('open');
        }
    });

    /* ---- Form CSRF ---- */
    document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(function(form){
        if(!form.querySelector('[name="_csrf"]')){
            const token = document.cookie.match(/(^|;)\s*csrf_token=([^;]+)/);
            if(token){
                const inp = document.createElement('input');
                inp.type  = 'hidden';
                inp.name  = '_csrf';
                inp.value = token[2];
                form.appendChild(inp);
            }
        }
    });

    /* ---- Animate page elements on load ---- */
    document.querySelectorAll('.stat-card,.panel,.card').forEach(function(el,i){
        el.style.opacity = '0';
        el.style.transform = 'translateY(16px)';
        setTimeout(function(){
            el.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            el.style.opacity    = '1';
            el.style.transform  = 'translateY(0)';
        }, 60 + i * 60);
    });

})();
</script>
</body>
</html>
