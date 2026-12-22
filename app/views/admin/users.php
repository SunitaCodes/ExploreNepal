<?php
/**
 * Admin: manage users.
 *
 * @var array $users
 * @var string $search
 * @var int $total, $currentPage, $totalPages, $currentUserId
 */
View::partial('layout.header');
?>

<section class="page-hero admin-hero">
    <div class="container">
        <h1>Manage users</h1>
        <p><?= (int) $total ?> registered account<?= (int) $total === 1 ? '' : 's' ?>.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php View::partial('partials.admin-nav', ['currentPage' => 'admin-users']); ?>

        <form class="admin-toolbar" action="<?= e(page_url('admin-users')) ?>" method="get">
            <input type="hidden" name="page" value="admin-users">
            <label class="sr-only" for="user-search">Search users</label>
            <input id="user-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by name, email or username">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-ghost" href="<?= e(page_url('admin-users')) ?>">Clear</a>
            <?php endif; ?>
        </form>

        <?php if ($users === []): ?>
            <div class="empty-state">
                <h3>No users found</h3>
                <p>Try a different search term.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-admin">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th class="cell-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php $isSelf = (int) $user['id'] === (int) $currentUserId; ?>
                            <tr>
                                <td><?= (int) $user['id'] ?></td>
                                <td>
                                    <?= e($user['name']) ?>
                                    <?php if ($isSelf): ?><span class="chip chip-mini">You</span><?php endif; ?>
                                </td>
                                <td><?= e($user['email']) ?></td>
                                <td>@<?= e($user['username']) ?></td>
                                <td><span class="chip chip-mini <?= $user['role'] === 'admin' ? 'chip-admin' : '' ?>"><?= e(ucfirst($user['role'])) ?></span></td>
                                <td><span class="chip chip-mini <?= $user['status'] === 'active' ? 'chip-ok' : 'chip-warn' ?>"><?= e(ucfirst($user['status'])) ?></span></td>
                                <td><?= e(date('j M Y', strtotime($user['created_at']))) ?></td>
                                <td class="cell-actions">
                                    <?php if (!$isSelf): ?>
                                        <form action="<?= e(page_url('admin-user-role')) ?>" method="post" class="inline-form">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                            <input type="hidden" name="role" value="<?= $user['role'] === 'admin' ? 'user' : 'admin' ?>">
                                            <button class="btn btn-ghost btn-sm" type="submit">
                                                <?= $user['role'] === 'admin' ? 'Demote' : 'Make admin' ?>
                                            </button>
                                        </form>

                                        <form action="<?= e(page_url('admin-user-status')) ?>" method="post" class="inline-form">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $user['status'] === 'active' ? 'suspended' : 'active' ?>">
                                            <button class="btn btn-ghost btn-sm" type="submit">
                                                <?= $user['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                            </button>
                                        </form>

                                        <form action="<?= e(page_url('admin-user-delete')) ?>" method="post" class="inline-form"
                                              data-confirm="Delete <?= e($user['name']) ?> and all their data?">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted small">Cannot modify your own account here</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php View::partial('partials.pagination', [
                'currentPage' => $currentPage,
                'totalPages'  => $totalPages,
                'pageName'    => 'admin-users',
                'queryParams' => ['q' => $search],
            ]); ?>
        <?php endif; ?>
    </div>
</section>

<?php View::partial('layout.footer'); ?>
