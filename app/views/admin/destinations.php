<?php
/**
 * Admin: manage destinations.
 *
 * @var array $destinations
 * @var string $search
 * @var int $total, $currentPage, $totalPages
 */
View::partial('layout.header');
?>

<section class="page-hero admin-hero">
    <div class="container">
        <h1>Manage destinations</h1>
        <p><?= (int) $total ?> destination<?= (int) $total === 1 ? '' : 's' ?> in the catalogue.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php View::partial('partials.admin-nav', ['currentPage' => 'admin-destinations']); ?>

        <div class="admin-toolbar admin-toolbar-split">
            <form action="<?= e(page_url('admin-destinations')) ?>" method="get" class="admin-toolbar-form">
                <input type="hidden" name="page" value="admin-destinations">
                <label class="sr-only" for="dest-search">Search destinations</label>
                <input id="dest-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search destinations">
                <button class="btn btn-primary" type="submit">Search</button>
                <?php if ($search !== ''): ?>
                    <a class="btn btn-ghost" href="<?= e(page_url('admin-destinations')) ?>">Clear</a>
                <?php endif; ?>
            </form>
            <a class="btn btn-primary" href="<?= e(page_url('admin-destination-edit')) ?>">+ Add destination</a>
        </div>

        <?php if ($destinations === []): ?>
            <div class="empty-state">
                <h3>No destinations found</h3>
                <p>Try a different search term or add a new destination.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-admin">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Region</th>
                            <th>Budget</th>
                            <th>Difficulty</th>
                            <th>Rating</th>
                            <th class="cell-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($destinations as $destination): ?>
                            <tr>
                                <td><img class="table-thumb" src="<?= e($destination['image_url']) ?>" alt="" loading="lazy"></td>
                                <td>
                                    <strong><?= e($destination['name']) ?></strong>
                                    <?php if (!empty($destination['featured'])): ?><span class="chip chip-mini">Featured</span><?php endif; ?>
                                    <br><small class="muted">/<?= e($destination['slug']) ?></small>
                                </td>
                                <td><?= e(ucfirst($destination['category'])) ?></td>
                                <td><?= e($destination['region']) ?></td>
                                <td><?= e(ucfirst($destination['budget_level'])) ?></td>
                                <td><?= e(ucfirst($destination['difficulty'])) ?></td>
                                <td>
                                    <span class="stars"><?= e(stars((float) $destination['rating_avg'])) ?></span>
                                    <small><?= number_format((float) $destination['rating_avg'], 1) ?> (<?= (int) $destination['rating_count'] ?>)</small>
                                </td>
                                <td class="cell-actions">
                                    <a class="btn btn-outline btn-sm" href="<?= e(page_url('destination', ['slug' => $destination['slug']])) ?>">View</a>
                                    <a class="btn btn-primary btn-sm" href="<?= e(page_url('admin-destination-edit', ['id' => $destination['id']])) ?>">Edit</a>
                                    <form action="<?= e(page_url('admin-destination-delete')) ?>" method="post" class="inline-form"
                                          data-confirm="Delete “<?= e($destination['name']) ?>” and all of its reviews and favourites?">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $destination['id'] ?>">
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
                'pageName'    => 'admin-destinations',
                'queryParams' => ['q' => $search],
            ]); ?>
        <?php endif; ?>
    </div>
</section>

<?php View::partial('layout.footer'); ?>
