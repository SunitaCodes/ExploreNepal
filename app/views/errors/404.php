<?php
/**
 * 404 page.
 * @var string|null $message
 */
View::partial('layout.header', ['pageTitle' => $pageTitle ?? 'Page not found']);
?>
<section class="section error-page">
    <div class="container">
        <p class="error-code">404</p>
        <h1>Page not found</h1>
        <p><?= e($message ?? 'The page you are looking for does not exist or may have been moved.') ?></p>
        <div class="error-actions">
            <a class="btn btn-primary" href="<?= e(page_url('home')) ?>">Back to home</a>
            <a class="btn btn-outline" href="<?= e(page_url('destinations')) ?>">Browse destinations</a>
        </div>
    </div>
</section>
<?php View::partial('layout.footer'); ?>
