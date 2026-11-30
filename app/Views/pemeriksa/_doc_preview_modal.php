<div id="doc-preview-modal" class="doc-preview-modal" role="dialog" aria-modal="true" aria-labelledby="doc-preview-title">
    <div class="doc-preview-dialog">
        <div class="doc-preview-header">
            <h3 id="doc-preview-title">Pratinjau Dokumen</h3>
            <div class="doc-preview-actions">
                <a id="doc-preview-newtab" href="#" target="_blank" rel="noopener" class="table-action" style="text-decoration: none;">Buka di Tab Baru</a>
                <a id="doc-preview-download" href="#" class="table-action" style="text-decoration: none;">Unduh</a>
                <button type="button" id="doc-preview-close" class="secondary-button" style="padding: 6px 12px; font-size: 10px;">Tutup</button>
            </div>
        </div>
        <div id="doc-preview-body" class="doc-preview-body"></div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('doc-preview-modal');
    if (!modal) return;
    const titleEl = document.getElementById('doc-preview-title');
    const bodyEl = document.getElementById('doc-preview-body');
    const newTabEl = document.getElementById('doc-preview-newtab');
    const downloadEl = document.getElementById('doc-preview-download');
    const closeBtn = document.getElementById('doc-preview-close');

    function closeModal() {
        modal.classList.remove('open');
        bodyEl.innerHTML = '';
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.js-doc-preview');
        if (!trigger) return;
        e.preventDefault();

        const previewUrl = trigger.dataset.previewUrl || '';
        const downloadUrl = trigger.dataset.downloadUrl || previewUrl;
        const title = trigger.dataset.docTitle || 'Pratinjau Dokumen';
        const ext = (trigger.dataset.docExt || '').toLowerCase();

        titleEl.textContent = title;
        newTabEl.href = previewUrl;
        downloadEl.href = downloadUrl;
        bodyEl.innerHTML = '';

        if (ext === 'pdf' || ext === '') {
            const iframe = document.createElement('iframe');
            iframe.className = 'doc-preview-frame';
            iframe.src = previewUrl;
            iframe.title = title;
            bodyEl.appendChild(iframe);
        } else if (['jpg', 'jpeg', 'png'].includes(ext)) {
            const img = document.createElement('img');
            img.className = 'doc-preview-img';
            img.src = previewUrl;
            img.alt = title;
            bodyEl.appendChild(img);
        } else {
            const box = document.createElement('div');
            box.className = 'doc-preview-fallback';
            box.innerHTML =
                '<strong>Format file (' + ext.toUpperCase() + ') tidak dapat dipratinjau langsung</strong>' +
                '<p>Browser tidak mendukung pratinjau langsung untuk format berkas ini. Silakan unduh dokumen untuk membukanya.</p>' +
                '<a href="' + downloadUrl + '" class="primary-button" style="text-decoration: none;">Unduh Dokumen</a>';
            bodyEl.appendChild(box);
        }

        modal.classList.add('open');
    });

    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });
})();
</script>
