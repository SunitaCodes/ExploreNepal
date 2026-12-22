<?php
/**
 * Admin: saved routes.
 *
 * @var array $routes
 * @var int $total, $currentPage, $totalPages
 */
View::partial('layout.header');
?>

<section class="page-hero admin-hero">
    <div class="container">
        <h1>Saved routes</h1>
        <p><?= (int) $total ?> route<?= (int) $total === 1 ? '' : 's' ?> saved by members.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php View::partial('partials.admin-nav', ['currentPage' => 'admin-routes']); ?>

        <?php if ($routes === []): ?>
            <div class="empty-state">
                <h3>No saved routes yet</h3>
                <p>Routes saved by members from the route planner will appear here.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-admin">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Owner</th>
                            <th>Start → End</th>
                            <th>Stops</th>
                            <th>Distance</th>
                            <th>Time</th>
                            <th class="cell-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($routes as $route): ?>
                            <?php $stops = list_to_array($route['stops']); ?>
                            <tr>
                                <td><?= (int) $route['id'] ?></td>
                                <td><strong><?= e($route['name']) ?></strong></td>
                                <td><?= e($route['owner_name'] ?? 'Guest plan') ?></td>
                                <td><?= e($route['start_point']) ?> → <?= e($route['end_point']) ?></td>
                                <td><?= $stops === [] ? '—' : e(implode(', ', $stops)) ?></td>
                                <td><?= e(km((float) $route['distance_km'])) ?></td>
                                <td><?= e($route['travel_time']) ?></td>
                                <td class="cell-actions">
                                    <form action="<?= e(page_url('admin-route-delete')) ?>" method="post" class="inline-form"
                                          data-confirm="Delete the route “<?= e($route['name']) ?>”?">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $route['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php View::partial('partials.pagination', [
                'currentPage' => $currentPage,
                'totalPages'  => $totalPages,
                'pageName'    => 'admin-routes',
                'queryParams' => [],
            ]); ?>
        <?php endif; ?>
    </div>
</section>

<?php View::partial('layout.footer'); ?>
