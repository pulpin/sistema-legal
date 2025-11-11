<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="assets/js/script.js"></script>

<script>
// Script para manejar el cierre de sesión con confirmación
document.addEventListener('DOMContentLoaded', function() {
    // Confirmar cierre de sesión
    const logoutLinks = document.querySelectorAll('a[href="logout.php"]');
    logoutLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (!confirm('¿Estás seguro de que deseas cerrar sesión?')) {
                e.preventDefault();
            }
        });
    });
    
    // Manejar el navbar móvil
    const mobileNavbar = document.getElementById('mobileNavbar');
    if (mobileNavbar) {
        const navLinks = mobileNavbar.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                const bsCollapse = new bootstrap.Collapse(mobileNavbar);
                bsCollapse.hide();
            });
        });
    }
});
</script>
</body>
</html>