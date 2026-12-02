</div>
<script>
    (function () {
        const menuToggle = document.getElementById('menu-toggle');
        const sidebarClose = document.getElementById('sidebar-close');
        const backdrop = document.getElementById('sidebar-backdrop');

        function setMenuOpen(open) {
            document.body.classList.toggle('sidebar-open', open);
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        menuToggle.addEventListener('click', function () {
            setMenuOpen(!document.body.classList.contains('sidebar-open'));
        });
        sidebarClose.addEventListener('click', function () { setMenuOpen(false); });
        backdrop.addEventListener('click', function () { setMenuOpen(false); });
    }());
</script>
