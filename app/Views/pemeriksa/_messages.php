<?php if (session()->has('error')): ?>
    <div class="alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<?php if (session()->has('success')): ?>
    <div class="alert-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
