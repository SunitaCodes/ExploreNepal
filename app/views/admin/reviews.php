<?php
/**
 * Admin: moderate reviews.
 *
 * @var array $reviews, $filters
 * @var int $total, $currentPage, $totalPages
 */
View::partial('layout.header');
?>

<section class="page-hero admin-hero">
    <div class="container">
        <h1>Moderate reviews</h1>
        <p><?= (int) $total ?> review<?= (int) $total === 1 ? '' : 's' ?> matching the current filter.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php View::partial('partials.admin-nav', ['currentPage' => 'admin-reviews']); ?>

        <form class="admin-toolbar" action="<?= e(page_url('admin-reviews')) ?>" method="get">
            <input type="hidden" name="page" value="admin-reviews">
            <label class="sr-only" for="review-search">Search reviews</label>
            <input id="review-search" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search review text, author or destination">
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach (['published', 'pending', 'hidden'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-ghost" href="<?= e(page_url('admin-reviews')) ?>">Reset</a>
        </form>

        <?php if ($reviews === []): ?>
            <div class="empty-state">
                <h3>No reviews found</h3>
                <p>Adjust the filters to see other reviews.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-admin">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Destination</th>
                            <th>Author</th>
                            <th>Rating</th>
                            <th>Review</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="cell-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td><?= (int) $review['id'] ?></td>
                                <td><strong><?= e($review['destination_name']) ?></strong></td>
                                <td><?= e($review['author_name']) ?></td>
                                <td><span class="stars"><?= e(stars((float) $review['rating'])) ?></span> <?= (int) $review['rating'] ?></td>
                                <td class="cell-text">
                                    <?php if ($review['title'] !== ''): ?><strong><?= e($review['title']) ?></strong><br><?php endif; ?>
                                    <?= e(mb_substr($review['comment'], 0, 140)) ?><?= mb_strlen($review['comment']) > 140 ? '…' : '' ?>
                                </td>
                                <td>
                                    <span class="chip chip-mini <?= $review['status'] === 'published' ? 'chip-ok' : ($review['status'] === 'pending' ? 'chip-warn' : '') ?>">
                                        <?= e(ucfirst($review['status'])) ?>
                                    </span>
                                </td>
                                <td><?= e(date('j M Y', strtotime($review['created_at']))) ?></td>
                                <td class="cell-actions">
                                    <?php foreach (['published' => 'Publish', 'hidden' => 'Hide', 'pending' => 'Pending'] as $status => $label): ?>
                                        <?php if ($review['status'] !== $status): ?>
                                            <form action="<?= e(page_url('admin-review-status')) ?>" method="post" class="inline-form">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                                <input type="hidden" name="status" value="<?= e($status) ?>">
                                                <button class="btn btn-ghost btn-sm" type="submit"><?= e($label) ?></button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endforeach; ?>

                                    <form action="<?= e(page_url('admin-review-delete')) ?>" method="post" class="inline-form"
                                          data-confirm="Permanently delete this review by <?= e($review['author_name']) ?>?">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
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
                'pageName'    => 'admin-reviews',
                'queryParams' => ['q' => $filters['q'], 'status' => $filters['status']],
            ]); ?>
        <?php endif; ?>
    </div>
</section>

<?php View::partial('layout.footer'); ?>
