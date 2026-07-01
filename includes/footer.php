<!-- Footer -->
<footer class="footer">
    <div class="footer-content">
        <p>&copy; 2026 <strong>TabunganKu</strong> - Sistem Tabungan Pribadi</p>
        <p class="footer-credit">Dibangun dengan <i class="fas fa-heart" style="color: #ff6b6b;"></i> oleh Reza Afriza</p>
    </div>
</footer>

<script>
    // Mobile menu toggle (hanya untuk UI, tanpa JS logika)
    document.addEventListener('DOMContentLoaded', function() {
        const toggle = document.getElementById('navToggle');
        const menu = document.querySelector('.nav-menu');
        
        if (toggle && menu) {
            toggle.addEventListener('click', function() {
                menu.classList.toggle('show');
            });
        }
    });
</script>

</body>
</html>