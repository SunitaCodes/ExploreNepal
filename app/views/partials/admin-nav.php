<?php

/**
 * Admin section navigation sidebar.
 * @var string $currentPage
 */
$navItems = [
    'admin'              => ['label' => 'Dashboard', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>'],
    'admin-users'        => ['label' => 'Users', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>'],
    'admin-destinations' => ['label' => 'Destinations', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>'],
    'admin-routes'       => ['label' => 'Routes', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>'],
    'admin-reviews'      => ['label' => 'Reviews', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>'],
];
?>
<aside class="admin-sidebar">
    <a href="<?= e(page_url('home')) ?>" class="admin-brand">Explore<span>Nepal</span></a>

    <nav class="admin-nav" aria-label="Admin sections">
        <?php foreach ($navItems as $page => $item): ?>
            <a href="<?= e(page_url($page)) ?>" class="admin-nav-link <?= $currentPage === $page ? 'is-active' : '' ?>">
                <?= $item['icon'] ?>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

        <a href="<?= e(page_url('home')) ?>" class="admin-nav-link" style="margin-top:auto;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Back to site</span>
        </a>
    </nav>
</aside>