<form action="<?= esc($actionUrl) ?>" method="post" class="review-form">
    <?= csrf_field() ?>
    <h3>Keputusan Pemeriksaan</h3>
    <p class="review-hint">Catatan wajib diisi jika meminta revisi atau menolak.</p>

    <label for="keputusan">Keputusan</label>
    <select name="keputusan" id="keputusan" required>
        <option value="">Pilih keputusan</option>
        <option value="Setuju" <?= old('keputusan') === 'Setuju' ? 'selected' : '' ?>>Setujui</option>
        <option value="Revisi" <?= old('keputusan') === 'Revisi' ? 'selected' : '' ?>>Minta Revisi</option>
        <option value="Tolak" <?= old('keputusan') === 'Tolak' ? 'selected' : '' ?>>Tolak</option>
    </select>

    <label for="catatan">Catatan pemeriksaan</label>
    <textarea name="catatan" id="catatan" rows="4" maxlength="5000" placeholder="Tuliskan catatan untuk Pengaju"><?= esc(old('catatan')) ?></textarea>

    <div class="form-actions">
        <button type="submit" class="primary-button">Simpan Keputusan</button>
    </div>
</form>
