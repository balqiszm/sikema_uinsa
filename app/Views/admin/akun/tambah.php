
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Tambah Akun
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="account-table-card">
    <div class="table-heading">
        <div>
            <h2>Tambah Akun</h2>
            <p>Masukkan informasi akun pengguna baru.</p>
        </div>
    </div>

    <?php if (session()->has('errors')): ?>
        <div class="alert alert-danger">
            <?php foreach (session('errors') as $error): ?>
                <p><?= esc($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('admin/akun/simpan') ?>"
          method="post"
          class="account-form">

        <?= csrf_field() ?>

        <label>Nama Lengkap</label>
        <input type="text" name="nama"
               value="<?= old('nama') ?>" required>

        <label>Username / Email</label>
        <input type="email" name="username_email"
               value="<?= old('username_email') ?>" required>

        <label>Password</label>
        <input type="password" name="password"
               minlength="8" required>

        <label>Peran</label>
        <select name="id_role" required>
            <option value="">Pilih Peran</option>
            <?php foreach ($role as $item): ?>
                <option value="<?= $item['id_role'] ?>">
                    <?= esc($item['nama_role']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Organisasi</label>
        <select name="id_organisasi">
            <option value="">Tidak ada organisasi</option>
            <?php foreach ($organisasi as $item): ?>
                <option value="<?= $item['id_organisasi'] ?>">
                    <?= esc($item['nama_organisasi']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Nomor WhatsApp</label>
        <input type="text" name="no_whatsapp"
               value="<?= old('no_whatsapp') ?>">

        <label>Status Akun</label>
        <select name="status_akun" required>
            <option value="Aktif">Aktif</option>
            <option value="Nonaktif">Nonaktif</option>
            <option value="Diblokir">Diblokir</option>
        </select>

        <div class="form-actions">
            <a href="<?= base_url('admin/akun') ?>"
               class="table-action">
                Batal
            </a>

            <button type="submit" class="primary-button">
                Simpan Akun
            </button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
