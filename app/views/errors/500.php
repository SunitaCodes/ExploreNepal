<?php
/**
 * 500 page.
 * @var string|null $detail
 */
View::partial('layout.header', ['pageTitle' => $pageTitle ?? 'Server error']);
?>
<section class="section error-page">
    <div class="container">
        <p class="error-code">500</p>
        <h1>Something went wrong</h1>
        <p>The server could not complete your request. Please try again, or check that Apache and MySQL are running in XAMPP.</p>
        <?php if (!empty($detail)): ?>
            <pre class="code-block"><?= e($detail) ?></pre>
        <?php endif; ?>
        <div class="error-actions">
            <a class="btn btn-primary" href="<?= e(page_url('home')) ?>">Back to home</a>
        </div>
    </div>
</section>
<?php View::partial('layout.footer'); ?>
