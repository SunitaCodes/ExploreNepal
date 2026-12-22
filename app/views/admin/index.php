<?php

/**
 * Admin overview dashboard.
 *
 * @var array $counts, $recentReviews, $topDestinations, $recentUsers
 */
View::partial('layout.header');
$currentPage = 'admin';
?>

<div class="admin-layout">
    <?php View::partial('partials.admin-nav', ['currentPage' => 'admin']); ?>

    <main class="admin-main">
        <header class="admin-header">
            <h1>Dashboard</h1>
            <div class="admin-user">
                <span>Admin</span>
            </div>
        </header>

        <div class="admin-stats">
            <div class="admin-stat-card">
                <div class="admin-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </div>
                <div class="admin-stat-info">
                    <h3>Total Users</h3>
                    <span><?= (int) $counts['users'] ?></span>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                </div>
                <div class="admin-stat-info">
                    <h3>Destinations</h3>
                    <span><?= (int) $counts['destinations'] ?></span>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 11 12 14 22 4"></polyline>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                </div>
                <div class="admin-stat-info">
                    <h3>Routes</h3>
                    <span><?= (int) $counts['routes'] ?></span>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </div>
                <div class="admin-stat-info">
                    <h3>Reviews</h3>
                    <span><?= (int) $counts['reviews'] ?></span>
                </div>
            </div>
        </div>

        <section class="admin-panel">
            <h2>Recent Activities</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Activity</th>
                            <th>By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentReviews as $review): ?>
                            <tr>
                                <td><?= e(date('Y-m-d', strtotime($review['created_at']))) ?></td>
                                <td>New review added (<?= e($review['destination_name']) ?>)</td>
                                <td><?= e($review['author_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($recentUsers as $user): ?>
                            <tr>
                                <td><?= e(date('Y-m-d', strtotime($user['created_at']))) ?></td>
                                <td>User registered (<?= e($user['email']) ?>)</td>
                                <td>System</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php
// We don't want the standard footer on the admin dashboard if it's following the screenshot
// But the layout.header was already called. For a true "exact" match we'd need a separate layout.
// For now I'll just leave it or hide the header/footer with CSS if .admin-layout is present.
?>
<style>
    #siteHeader,
    .site-footer {
        display: none;
    }

    body {
        background: var(--grey-50);
    }
</style>

<?php View::partial('layout.footer'); ?>