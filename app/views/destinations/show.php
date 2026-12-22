<?php

/**
 * Destination detail page.
 *
 * @var array $destination, $reviews, $breakdown, $similar, $myReview
 * @var array $activities
 * @var bool  $isFavorite
 */
View::partial('layout.header');

$detailUrl = page_url('destination', ['slug' => $destination['slug']]);
$totalReviews = array_sum($breakdown);
$lat = $destination['latitude'] !== null ? (float) $destination['latitude'] : null;
$lng = $destination['longitude'] !== null ? (float) $destination['longitude'] : null;
?>

<div class="container" style="margin-top: 2rem;">
    <a href="<?= e(page_url('recommendations')) ?>" class="btn btn-ghost btn-sm" style="margin-bottom: 1rem;">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 4px;">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        Back to Recommendations
    </a>

    <div class="detail-layout">
        <div class="detail-main">
            <header class="detail-main-header">
                <h1><?= e($destination['name']) ?></h1>
                <div class="detail-location-row">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <span><?= e($destination['location']) ?></span>
                </div>
                <div class="detail-rating-summary">
                    <span class="stars"><?= e(stars((float) $destination['rating_avg'])) ?></span>
                    <span class="rating-val"><?= number_format((float) $destination['rating_avg'], 1) ?></span>
                    <span class="review-count">(<?= (int) $destination['rating_count'] ?> reviews)</span>
                </div>
            </header>

            <div class="detail-gallery">
                <div class="gallery-main">
                    <img src="<?= e($destination['image_url']) ?>" alt="<?= e($destination['name']) ?>">
                </div>
                <div class="gallery-thumbs">
                    <img src="<?= e($destination['image_url']) ?>" class="is-active">
                    <img src="https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=<?= urlencode($destination['name'] . ' scenic landscape travel photography') ?>&image_size=landscape_4_3">
                    <img src="https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=<?= urlencode($destination['name'] . ' culture people travel') ?>&image_size=landscape_4_3">
                    <img src="https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=<?= urlencode($destination['name'] . ' trekking mountain views') ?>&image_size=landscape_4_3">
                </div>
            </div>

            <div class="detail-info-grid">
                <div class="info-item">
                    <div class="info-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                    </div>
                    <div class="info-content">
                        <span class="info-label">Activities</span>
                        <span class="info-value"><?= e(implode(', ', array_slice($activities, 0, 3))) ?></span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div class="info-content">
                        <span class="info-label">Best Time</span>
                        <span class="info-value"><?= e($destination['best_season']) ?></span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="info-content">
                        <span class="info-label">Duration</span>
                        <span class="info-value"><?= e($destination['suggested_duration']) ?></span>
                    </div>
                </div>
            </div>

            <div class="detail-actions-row">
                <?php if (View::shared('currentUser') !== null): ?>
                    <form action="<?= e(page_url('favorite')) ?>" method="post" class="inline-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="destination_id" value="<?= (int) $destination['id'] ?>">
                        <input type="hidden" name="return" value="<?= e($detailUrl) ?>">
                        <button type="submit" class="btn btn-primary js-favorite <?= $isFavorite ? 'is-active' : '' ?>">
                            <?= $isFavorite ? 'Saved to Favorites' : 'Add to Favorites' ?>
                        </button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e(page_url('login')) ?>">Add to Favorites</a>
                <?php endif; ?>
                <a href="#write-review" class="btn btn-outline">Write a Review</a>
            </div>

            <article class="prose" style="margin-top: 2rem;">
                <h2 style="font-size: 1.5rem; margin-bottom: 1rem;">About <?= e($destination['name']) ?></h2>
                <?php foreach (preg_split('/\n+/', (string) $destination['description']) as $paragraph): ?>
                    <?php if (trim($paragraph) !== ''): ?>
                        <p><?= e(trim($paragraph)) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
            </article>

            <?php View::partial('partials.reviews', compact('destination', 'reviews', 'breakdown', 'myReview', 'totalReviews')); ?>
        </div>

        <aside class="detail-side">
            <div class="side-card">
                <h3>Location</h3>
                <?php if ($lat !== null && $lng !== null): ?>
                    <?php
                    $delta = 0.08;
                    $bbox = ($lng - $delta) . ',' . ($lat - $delta) . ',' . ($lng + $delta) . ',' . ($lat + $delta);
                    $osmUrl = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox)
                        . '&layer=mapnik&marker=' . rawurlencode($lat . ',' . $lng);
                    ?>
                    <div class="map-embed" style="height: 200px; margin-bottom: 1rem;">
                        <iframe title="Map of <?= e($destination['name']) ?>"
                            src="<?= e($osmUrl) ?>"
                            loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="height: 100%;"></iframe>
                    </div>
                    <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($destination['name'] . ', ' . $destination['location']) ?>" target="_blank" class="btn btn-primary btn-block">View on Map</a>
                <?php else: ?>
                    <p class="muted">Map not available.</p>
                <?php endif; ?>
            </div>

            <div class="side-card">
                <h3>Ratings & Reviews</h3>
                <div class="detail-rating-summary" style="margin-bottom: 1.5rem;">
                    <span class="stars stars-lg"><?= e(stars((float) $destination['rating_avg'])) ?></span>
                    <span class="rating-val" style="font-size: 1.5rem;"><?= number_format((float) $destination['rating_avg'], 1) ?></span>
                    <div class="muted" style="font-size: 0.9rem;"><?= (int) $destination['rating_count'] ?> reviews</div>
                </div>

                <div class="rating-bars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <?php
                        $count = $breakdown[$i] ?? 0;
                        $pct = $totalReviews > 0 ? ($count / $totalReviews) * 100 : 0;
                        ?>
                        <div class="rating-bar-row">
                            <span class="rating-bar-label"><?= $i ?>★</span>
                            <div class="rating-bar-track">
                                <span class="rating-bar-fill" style="width: <?= $pct ?>%"></span>
                            </div>
                            <span class="rating-bar-count"><?= round($pct) ?>%</span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php View::partial('layout.footer'); ?>