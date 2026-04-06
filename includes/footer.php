</main><!-- /.main-content -->

<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <a href="<?= SITE_URL ?>"><i class="fas fa-paw"></i> <?= SITE_NAME ?></a>
            <p>La red social para amantes de las mascotas.</p>
        </div>

        <div class="footer-links">
            <a href="<?= SITE_URL ?>/about.php">Sobre nosotros</a>
            <a href="<?= SITE_URL ?>/privacy.php">Privacidad</a>
            <a href="<?= SITE_URL ?>/terms.php">Terminos</a>
            <a href="<?= SITE_URL ?>/contact.php">Contacto</a>
        </div>

        <div class="footer-social">
            <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
            <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
        </div>

        <div class="footer-copy">
            <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>

<script src="<?= SITE_URL ?>/js/app.js"></script>
<script>
// Toggle menu movil
document.getElementById('navToggle')?.addEventListener('click', function() {
    document.getElementById('navMenu')?.classList.toggle('active');
});

// Toggle dropdown usuario
document.getElementById('userDropdownBtn')?.addEventListener('click', function(e) {
    e.stopPropagation();
    document.getElementById('userDropdownMenu')?.classList.toggle('show');
});

// Cerrar dropdown al hacer clic fuera
document.addEventListener('click', function() {
    document.getElementById('userDropdownMenu')?.classList.remove('show');
});

// Cerrar mensajes flash
document.querySelectorAll('.flash-close').forEach(function(btn) {
    btn.addEventListener('click', function() {
        this.parentElement.remove();
    });
});
</script>
</body>
</html>
