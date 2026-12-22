<?php

/**
 * Hybrid recommendation page.
 *
 * @var int|null $userId
 * @var array|null $preference
 * @var bool $hasProfile
 * @var array $recommendations, $favoriteIds, $similarUsers, $weights, $interests, $activities
 * @var int $total, $currentPage, $totalPages
 */
View::partial('layout.header');

$currentUser = View::shared('currentUser');

$buildPageUrl = static function (int $p) {
    return page_url('recommendations', ['p' => $p]);
};
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(page_url('home')) ?>">Home</a><span>/</span><span aria-current="page">Recommendations</span>
        </nav>
        <h1>Recommended Destinations</h1>
        <p>Based on your interests: <?= $interests === [] ? 'General' : e(implode(' + ', array_map('ucfirst', $interests))) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($currentUser === null): ?>
            <div class="notice notice-info notice-lg">
                <div>
                    <h3>You are browsing as a guest</h3>
                    <p>The list below shows the most popular destinations based on ratings and reviews. Sign in and save your preferences to see personalised content-based and collaborative results.</p>
                </div>
                <div class="notice-actions">
                    <a class="btn btn-primary" href="<?= e(page_url('login')) ?>">Sign in</a>
                    <a class="btn btn-outline" href="<?= e(page_url('register')) ?>">Register</a>
                </div>
            </div>
        <?php else: ?>
            <div class="results-head">
                <p class="results-count"><?= (int) $total ?> recommended destination<?= $total === 1 ? '' : 's' ?></p>
                <div class="results-sort">
                    <label for="sort-by">Sort by:</label>
                    <select id="sort-by" style="width:auto; padding:0.4rem 2rem 0.4rem 1rem;">
                        <option value="score">Highest Score</option>
                        <option value="rating">Top Rated</option>
                    </select>
                </div>
            </div>

            <div class="rec-grid">
                <?php foreach ($recommendations as $rec): ?>
                    <?php
                    $destination = $rec['destination'];
                    $detailUrl = page_url('destination', ['slug' => $destination['slug']]);
                    $score = (int) $rec['normalized'];
                    ?>
                    <article class="card rec-card">
                        <a class="card-media" href="<?= e($detailUrl) ?>">
                            <img src="<?= e($destination['image_url']) ?>" alt="<?= e($destination['name']) ?>, Nepal" loading="lazy">
                            <span class="score-badge <?= $score < 70 ? 'low' : '' ?>">
                                Score: <?= $score ?>%
                            </span>
                        </a>
                        <div class="card-body">
                            <h3 class="card-title"><a href="<?= e($detailUrl) ?>"><?= e($destination['name']) ?></a></h3>

                            <div class="card-location">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <span><?= e($destination['region']) ?></span>
                            </div>

                            <div class="card-rating">
                                <span class="stars"><?= e(stars((float) $destination['rating_avg'])) ?></span>
                                <span class="rating-val"><?= number_format((float) $destination['rating_avg'], 1) ?></span>
                                <span class="review-count">(<?= (int) $destination['rating_count'] ?> reviews)</span>
                            </div>

                            <div class="card-actions">
                                <a class="btn btn-primary btn-block" href="<?= e($detailUrl) ?>">View Details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (($totalPages ?? 1) > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($currentPage > 1): ?>
                        <a class="page-link" href="<?= e($buildPageUrl($currentPage - 1)) ?>">&larr; Previous</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a class="page-link <?= $i === $currentPage ? 'is-active' : '' ?>" href="<?= e($buildPageUrl($i)) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($currentPage < $totalPages): ?>
                        <a class="page-link" href="<?= e($buildPageUrl($currentPage + 1)) ?>">Next &rarr;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
</div>
</section>

<?php View::partial('layout.footer'); ?>