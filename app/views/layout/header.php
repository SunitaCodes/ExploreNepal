<?php

/**
 * Shared page header / navigation.
 *
 * @var string  $pageTitle
 * @var string  $metaDescription
 * @var array   $currentUser
 * @var bool    $isAdmin
 * @var string  $currentPage
 * @var array   $flashMessages
 */
$pageTitle       = $pageTitle ?? app_config('app.name', 'ExploreNepal');
$metaDescription = $metaDescription ?? 'Explore Nepal - discover destinations, plan routes and get personalised travel recommendations.';
$currentUser     = $currentUser ?? null;
$isAdmin         = $isAdmin ?? false;
$currentPage     = $currentPage ?? '';
$flashMessages   = $flashMessages ?? [];

$navItems = [
    'home'            => ['label' => 'Home', 'page' => 'home'],
    'destinations'    => ['label' => 'Destinations', 'page' => 'destinations'],
    'recommendations' => ['label' => 'Recommendations', 'page' => 'recommendations'],
    'routes'          => ['label' => 'Routes', 'page' => 'routes'],
    'about'           => ['label' => 'About', 'page' => 'about'],
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>

<body>
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header" id="siteHeader">
        <div class="container nav-container">
            <a class="brand" href="<?= e(page_url('home')) ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 20h18L14 7l-3 5-2-3-6 11z" />
                        <circle cx="18" cy="5" r="2" />
                    </svg>
                </span>
                <span class="brand-text">Explore<span>Nepal</span></span>
            </a>

            <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" data-nav-toggle>
                <span></span><span></span><span></span>
            </button>

            <nav class="main-nav" id="mainNav" aria-label="Main navigation">
                <ul>
                    <?php foreach ($navItems as $key => $item): ?>
                        <li>
                            <a href="<?= e(page_url($item['page'])) ?>"
                                class="<?= $currentPage === $key ? 'is-active' : '' ?>">
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <?php if ($currentUser !== null): ?>
                        <li class="<?= in_array($currentPage, ['dashboard', 'preferences'], true) ? '' : '' ?>">
                            <a href="<?= e(page_url('dashboard')) ?>" class="<?= $currentPage === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>
                        </li>
                        <?php if ($isAdmin): ?>
                            <li>
                                <a href="<?= e(page_url('admin')) ?>" class="<?= str_starts_with($currentPage, 'admin') ? 'is-active' : '' ?>">Admin</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-user">
                            <span class="nav-user-name">Hi, <?= e($currentUser['name']) ?></span>
                        </li>
                        <li>
                            <form action="<?= e(page_url('logout')) ?>" method="post" class="inline-form">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a href="<?= e(page_url('login')) ?>" class="<?= $currentPage === 'login' ? 'is-active' : '' ?>">Login</a></li>
                        <li><a class="btn btn-primary btn-sm nav-cta" href="<?= e(page_url('register')) ?>">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <?php if (!empty($flashMessages)): ?>
        <div class="flash-stack container" role="status" aria-live="polite">
            <?php foreach ($flashMessages as $flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="flash-close" aria-label="Dismiss">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <main id="main">