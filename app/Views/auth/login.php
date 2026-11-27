<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SI-KEMA</title>
</head>
<body>

    <h1>SI-KEMA UINSA</h1>
    <p>Sistem Informasi Pengelolaan Kegiatan Mahasiswa</p>

    <h2>Login</h2>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger">
            <?= session()->getFlashdata('error') ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success">
            <?= session()->getFlashdata('success') ?>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('login/proses') ?>" method="post">
        <?= csrf_field() ?>

        <!-- Input username/email -->
        <input
            type="text"
            name="username_email"
            placeholder="Username atau Email"
            value="<?= old('username_email') ?>"
            required
        >

        <!-- Input password -->
        <input
            type="password"
            name="password"
            placeholder="Password"
            required
        >

        <button type="submit">Login</button>
    </form>

</body>
</html>