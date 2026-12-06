<?php if ($pager->hasPreviousPage() || $pager->hasNextPage()): ?>
<nav class="si-pagination" aria-label="Navigasi halaman">
    <ul>
        <?php if ($pager->hasPreviousPage()): ?>
            <li><a href="<?= $pager->getPreviousPage() ?>" aria-label="Sebelumnya">‹</a></li>
        <?php else: ?>
            <li class="disabled"><span aria-hidden="true">‹</span></li>
        <?php endif; ?>
        <?php foreach ($pager->links() as $link): ?>
            <li class="<?= $link['active'] ? 'active' : '' ?>">
                <?php if ($link['active']): ?><span><?= esc($link['title']) ?></span><?php else: ?><a href="<?= esc($link['uri']) ?>"><?= esc($link['title']) ?></a><?php endif; ?>
            </li>
        <?php endforeach; ?>
        <?php if ($pager->hasNextPage()): ?>
            <li><a href="<?= $pager->getNextPage() ?>" aria-label="Berikutnya">›</a></li>
        <?php else: ?>
            <li class="disabled"><span aria-hidden="true">›</span></li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>