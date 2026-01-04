<?php
// admin/partials/footer.php
?>
<footer class="admin-footer">
    <span>© <?= date('Y') ?> TRUYỆN R&E · Admin Panel</span>
</footer>

</div> <!-- .admin-main -->
</div> <!-- .admin-layout -->

<!-- JS admin (ABSOLUTE để không sai khi ở /admin/manga/...) -->
<script src="<?= asset_url('assets/js/admin.js') ?>"></script>
<script>
(function() {
    const btn = document.getElementById('btn-sidebar-toggle');
    const sidebar = document.querySelector('.admin-sidebar');
    if (!btn || !sidebar) return;

    btn.addEventListener('click', function () {
        sidebar.classList.toggle('is-collapsed');
        document.body.classList.toggle('admin-sidebar-open');
    });
})();
</script>
</body>
</html>
