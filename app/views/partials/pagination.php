<?php
/**
 * Pagination partial.
 *
 * @var int    $currentPage
 * @var int    $totalPages
 * @var string $pageName      front-controller page, e.g. "admin-users"
 * @var array  $queryParams   extra query string parameters to preserve
 */
$queryParams = $queryParams ?? [];
$link = static function (int $page) use ($pageName, $queryParams): string {
    return page_url($pageName, array_merge($queryParams, ['p' => $page]));
};
?>
<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Pagination">
        <?php if ($currentPage > 1): ?>
            <a class="page-link" href="<?= e($link($currentPage - 1)) ?>">&larr; Previous</a>
        <?php endif; ?>

        <?php
        $start = max(1, $currentPage - 2);
        $end = min($totalPages, $start + 4);
        $start = max(1, $end - 4);
        if ($start > 1): ?>
            <a class="page-link" href="<?= e($link(1)) ?>">1</a>
            <?php if ($start > 2): ?><span class="page-gap">…</span><?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start; $i <= $end; $i++): ?>
            <a class="page-link <?= $i === $currentPage ? 'is-active' : '' ?>" href="<?= e($link($i)) ?>"
               <?= $i === $currentPage ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>

        <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages - 1): ?><span class="page-gap">…</span><?php endif; ?>
            <a class="page-link" href="<?= e($link($totalPages)) ?>"><?= (int) $totalPages ?></a>
        <?php endif; ?>

        <?php if ($currentPage < $totalPages): ?>
            <a class="page-link" href="<?= e($link($currentPage + 1)) ?>">Next &rarr;</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
