<?php

/**
 * Destination card partial.
 *
 * @var array $destination
 * @var array $favoriteIds  ids the current user has favourited (may be empty)
 * @var bool  $showFavorite whether to render the favourite button (default true)
 */
$showFavorite = $showFavorite ?? true;
$favoriteIds = $favoriteIds ?? [];
$isFav = in_array((int) $destination['id'], array_map('intval', $favoriteIds), true);
$detailUrl = page_url('destination', ['slug' => $destination['slug']]);
$imageUrl = $destination['image_url'];
if (str_contains($imageUrl, 'coresg-normal.trae.ai')) {
    $destinationName = strtolower($destination['name']);
    $prompt = str_contains($destinationName, 'pokhara') || str_contains($destinationName, 'lake')
        ? 'pokhara Nepal lake mountain'
        : (str_contains($destinationName, 'chitwan') || str_contains($destinationName, 'bardia')
            ? 'wildlife Nepal safari'
            : (str_contains($destinationName, 'temple') || str_contains($destinationName, 'lumbini') || str_contains($destinationName, 'bhaktapur')
                ? 'temple Nepal heritage'
                : 'mountain Nepal trekking'));
    $imageUrl = travel_image($prompt, 'landscape_4_3');
}
?>
<article class="card destination-card">
    <a class="card-media" href="<?= e($detailUrl) ?>">
        <img src="<?= e($imageUrl) ?>" alt="<?= e($destination['name']) ?>, Nepal" loading="lazy">
        <span class="badge badge-category"><?= e(ucfirst($destination['category'])) ?></span>
        <?php if (!empty($destination['featured'])): ?>
            <span class="badge badge-featured">Featured</span>
        <?php endif; ?>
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
            <a class="btn btn-primary btn-block" href="<?= e($detailUrl) ?>">Explore</a>
        </div>
    </div>
</article>