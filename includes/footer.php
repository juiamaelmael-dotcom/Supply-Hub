<?php $hideSidebar = $hideSidebar ?? false; $user = $user ?? currentUser(); ?>
<?php if (!$hideSidebar && $user): ?>
    </div><!-- /.app-content -->
  </main><!-- /.app-main -->
</div><!-- /.app-shell -->
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= basePath() ?>/assets/js/app.js"></script>
</body>
</html>
