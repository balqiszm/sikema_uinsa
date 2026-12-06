<?php
$uri = current_url();
$params = $_GET;
$currentPage = $pager->getCurrentPageNumber();
$pageCount = $pager->getPageCount();
$totalItems = (int) ($pager->getTotal() ?? 0);
$pagerGroup = $pagerGroup ?? 'default';
$perPageParam = 'per_page_' . $pagerGroup;
$perPage = (int) ($pager->getPerPage() ?? ($params[$perPageParam] ?? $params['per_page'] ?? 10));
$from = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = $totalItems > 0 ? min($currentPage * $perPage, $totalItems) : 0;
$pagerParam = 'page_' . $pagerGroup;
$params[$pagerParam] = $currentPage;
$makeUrl = static function (int $page) use ($params, $uri, $pagerParam): string {
    $params[$pagerParam] = $page;
    return $uri . '?' . http_build_query($params);
};
?>
<?php if ($pager->hasPreviousPage() || $pager->hasNextPage() || $pager->getTotal() > 0): ?>
<div class="si-pagination-bar">
    <span>Menampilkan <?= $from ?>–<?= $to ?> dari <?= $pager->getTotal() ?> data</span>
    <label>Per halaman <select onchange="location.href=this.value">
        <?php foreach ([10,25,50,100] as $size): $sizeParams = $params; $sizeParams[$perPageParam] = $size; $sizeParams[$pagerParam] = 1; ?>
            <option value="<?= esc($uri . '?' . http_build_query($sizeParams)) ?>" <?= $size === $perPage ? 'selected' : '' ?>><?= $size ?> data</option>
        <?php endforeach; ?>
    </select></label>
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
</div>
<?php endif; ?>