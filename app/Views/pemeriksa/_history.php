<div class="timeline-list">
    <?php if (empty($history)): ?>
        <p class="empty-state">Belum ada riwayat pada proses ini.</p>
    <?php else: ?>
        <?php foreach ($history as $item): ?>
            <div class="timeline-item">
                <span class="timeline-time"><?= esc(date('d M H:i', strtotime((string) $item['waktu']))) ?></span>
                <div>
                    <strong><?= esc($item['aksi']) ?></strong>
                    <p class="review-hint">
                        <?= esc($item['tahap_proses']) ?> · <?= esc($item['status']) ?>
                        <?php if (!empty($item['nama_pelaku'])): ?>
                            · <?= esc($item['nama_pelaku']) ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
