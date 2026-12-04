<?php
/**
 * Reusable searchable dropdown combobox.
 *
 * Expected variables:
 * - string $name
 * - string $id
 * - string|int|null $selectedValue
 * - string $placeholder
 * - string $searchPlaceholder
 * - string $emptyText
 * - array<int, array{value: string|int, label: string, search?: string}> $options
 */
$selectedStr   = (string) ($selectedValue ?? '');
$selectedLabel = $placeholder;
foreach ($options as $opt) {
    if ((string) $opt['value'] === $selectedStr && $selectedStr !== '') {
        $selectedLabel = $opt['label'];
        break;
    }
}
?>
<div class="searchable-select" data-placeholder="<?= esc($placeholder) ?>">
    <input type="hidden" name="<?= esc($name) ?>" id="<?= esc($id) ?>" value="<?= esc($selectedStr) ?>">
    <button type="button" class="searchable-select-trigger form-input" aria-haspopup="listbox" aria-expanded="false">
        <span class="searchable-select-label"><?= esc($selectedLabel) ?></span>
        <span class="searchable-select-caret" aria-hidden="true">▾</span>
    </button>
    <div class="searchable-select-menu" role="listbox" hidden>
        <div class="searchable-select-search-wrap">
            <input type="search" class="searchable-select-search form-input" placeholder="<?= esc($searchPlaceholder) ?>" autocomplete="off">
        </div>
        <div class="searchable-select-list">
            <button type="button"
                    class="searchable-select-option is-placeholder <?= $selectedStr === '' ? 'is-selected' : '' ?>"
                    data-value=""
                    data-label="<?= esc($placeholder) ?>"
                    data-search="">
                <?= esc($placeholder) ?>
            </button>
            <?php foreach ($options as $opt): ?>
                <?php
                $valStr     = (string) $opt['value'];
                $isSelected = $valStr === $selectedStr && $selectedStr !== '';
                $searchStr  = strtolower((string) ($opt['search'] ?? $opt['label']));
                ?>
                <button type="button"
                        class="searchable-select-option <?= $isSelected ? 'is-selected' : '' ?>"
                        data-value="<?= esc($valStr) ?>"
                        data-label="<?= esc($opt['label']) ?>"
                        data-search="<?= esc($searchStr) ?>">
                    <?= esc($opt['label']) ?>
                </button>
            <?php endforeach; ?>
            <div class="searchable-select-empty" hidden><?= esc($emptyText ?? 'Tidak ada data yang cocok.') ?></div>
        </div>
    </div>
</div>

<?php if (!defined('SIKEMA_SEARCHABLE_SELECT_SCRIPT')): ?>
<?php define('SIKEMA_SEARCHABLE_SELECT_SCRIPT', true); ?>
<script>
(function () {
    if (window.__sikemaSearchableSelectInit) return;
    window.__sikemaSearchableSelectInit = true;

    function closeAll(except) {
        document.querySelectorAll('.searchable-select.is-open').forEach(function (box) {
            if (box === except) return;
            box.classList.remove('is-open');
            var menu = box.querySelector('.searchable-select-menu');
            var trig = box.querySelector('.searchable-select-trigger');
            if (menu) menu.hidden = true;
            if (trig) trig.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.searchable-select-trigger');
        if (trigger) {
            var box = trigger.closest('.searchable-select');
            var menu = box.querySelector('.searchable-select-menu');
            var isOpen = box.classList.contains('is-open');
            closeAll(box);
            if (!isOpen) {
                box.classList.add('is-open');
                menu.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                var search = box.querySelector('.searchable-select-search');
                if (search) {
                    search.value = '';
                    filterOptions(box, '');
                    search.focus();
                }
            } else {
                box.classList.remove('is-open');
                menu.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            }
            return;
        }

        var option = e.target.closest('.searchable-select-option');
        if (option) {
            var box = option.closest('.searchable-select');
            var hiddenInput = box.querySelector('input[type="hidden"]');
            var labelEl = box.querySelector('.searchable-select-label');
            var val = option.getAttribute('data-value') || '';
            var lbl = option.getAttribute('data-label') || option.textContent.trim();

            if (hiddenInput) {
                hiddenInput.value = val;
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (labelEl) {
                labelEl.textContent = lbl;
            }
            box.querySelectorAll('.searchable-select-option').forEach(function (opt) {
                opt.classList.toggle('is-selected', opt === option);
            });
            closeAll();
            return;
        }

        if (!e.target.closest('.searchable-select')) {
            closeAll();
        }
    });

    function filterOptions(box, query) {
        var q = String(query || '').trim().toLowerCase();
        var visibleCount = 0;
        box.querySelectorAll('.searchable-select-option').forEach(function (opt) {
            if (opt.classList.contains('is-placeholder')) {
                opt.hidden = q !== '';
                return;
            }
            var hay = (opt.getAttribute('data-search') || opt.textContent || '').toLowerCase();
            var match = q === '' || hay.indexOf(q) !== -1;
            opt.hidden = !match;
            if (match) visibleCount++;
        });
        var emptyEl = box.querySelector('.searchable-select-empty');
        if (emptyEl) {
            emptyEl.hidden = visibleCount > 0;
        }
    }

    document.addEventListener('input', function (e) {
        if (!e.target.classList.contains('searchable-select-search')) return;
        var box = e.target.closest('.searchable-select');
        if (box) filterOptions(box, e.target.value);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAll();
    });
})();
</script>
<?php endif; ?>
