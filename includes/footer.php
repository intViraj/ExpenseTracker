<?php
/**
 * includes/footer.php
 * ------------------------------------------------------------------
 * Closes the page wrapper and loads scripts.
 * ------------------------------------------------------------------
 */
$root = getBasePath();
?>
    </div><!-- end .main-content -->
</div><!-- end .wrapper -->

<!-- ===== Footer Bar ===== -->
<footer class="footer-bar text-center text-muted small py-2 border-top bg-white">
    &copy; <?= date('Y') ?> Personal Expense Tracker &mdash; Built with PHP &amp; MySQL
</footer>

<!-- Bootstrap 5 JS Bundle (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<!-- Custom JS -->
<script src="<?= $root ?>assets/js/script.js"></script>

<?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
