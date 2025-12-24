
</main><!-- .admin-main -->

<!-- Footer -->
<footer class="admin-footer text-center py-3 text-muted" style="margin-right: var(--sidebar-width); border-top: 1px solid #e2e8f0; background: white;">
    <small>© <?= date('Y') ?> کیان ورنا - تمامی حقوق محفوظ است</small>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle (Desktop)
    const sidebar = document.getElementById('adminSidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            const icon = this.querySelector('i');
            icon.classList.toggle('bi-chevron-right');
            icon.classList.toggle('bi-chevron-left');
            
            // Save state
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
        
        // Restore state
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
            toggleBtn.querySelector('i').classList.replace('bi-chevron-right', 'bi-chevron-left');
        }
    }
    
    // Sidebar Toggle (Mobile)
    const mobileToggle = document.getElementById('sidebarToggleMobile');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
    }
    
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }
    
    // Live Clock
    function updateClock() {
        const now = new Date();
        const time = now.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const clockEl = document.getElementById('live-clock');
        if (clockEl) clockEl.textContent = time;
    }
    updateClock();
    setInterval(updateClock, 1000);
    
    // Keep submenu open for current page
    const currentUrl = window.location.href;
    document.querySelectorAll('.submenu .nav-link').forEach(function(link) {
        if (currentUrl.includes(link.getAttribute('href'))) {
            link.classList.add('active');
            const submenu = link.closest('.submenu');
            if (submenu) {
                submenu.classList.add('show');
                const parentLink = submenu.previousElementSibling;
                if (parentLink) parentLink.setAttribute('aria-expanded', 'true');
            }
        }
    });
});
</script>
</body>
</html>
