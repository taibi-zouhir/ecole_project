<?php
// includes/footer.php
?>
<footer id="main-footer" class="mt-auto">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
        <div>
            &copy; <?= date('Y') ?> <strong><?= sanitize(SCHOOL_NAME) ?></strong>. <?= __('app_name') ?>.
        </div>
        <div class="text-muted fs-7">
            <span><?= __('academic_year') ?>: <strong><?= sanitize(ACADEMIC_YEAR) ?></strong></span>
        </div>
    </div>
</footer>
</div> <!-- End flex wrapper -->

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JS -->
<script src="/assets/js/app.js"></script>
</body>
</html>
