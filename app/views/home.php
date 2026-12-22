<?php

/**
 * Public home page.
 *
 * @var array $featured, $popular, $topRated, $categories, $regions, $stats, $testimonials
 * @var string $search
 */
View::partial('layout.header');
$heroImage = travel_image('mountain Annapurna Himalayan range with Phewa Lake Nepal sunrise blue sky travel photography', 'landscape_16_9');
?>

<section class="hero">
    <div class="hero-bg" style="background-image:url('<?= e($heroImage) ?>')"></div>
    <div class="hero-overlay"></div>
    <div class="container hero-inner">
        <p class="hero-eyebrow">Explore Nepal</p>
        <h1>Discover • Explore • Travel</h1>
        <p class="hero-lead">Find the best destination for your journey</p>

        <form class="hero-search" action="<?= e(page_url('destinations')) ?>" method="get" role="search">
            <input type="hidden" name="page" value="destinations">
            <label class="sr-only" for="hero-q">Search destination...</label>
            <input id="hero-q" type="search" name="q" placeholder="Search destination..."
                value="<?= e($search) ?>" autocomplete="off">
            <button type="submit" aria-label="Search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </button>
        </form>
    </div>
</section>

<section class="stats-bar">
    <div class="container stats-grid">
        <div class="stat">
            <span class="stat-value"><?= (int) $stats['destinations'] ?></span>
            <span class="stat-label">Destinations</span>
        </div>
        <div class="stat">
            <span class="stat-value"><?= (int) $stats['regions'] ?></span>
            <span class="stat-label">Regions covered</span>
        </div>
        <div class="stat">
            <span class="stat-value"><?= (int) $stats['reviews'] ?></span>
            <span class="stat-label">Traveller reviews</span>
        </div>
        <div class="stat">
            <span class="stat-value"><?= (int) $stats['travellers'] ?></span>
            <span class="stat-label">Registered members</span>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="section-eyebrow">Browse by interest</p>
                <h2>What kind of trip are you planning?</h2>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e(page_url('destinations')) ?>">See all destinations</a>
        </div>

        <div class="category-grid">
            <?php
            $categoryMeta = [
                'trekking'   => ['label' => 'Trekking', 'icon' => '🥾', 'text' => 'Everest, Annapurna and Manaslu trails'],
                'cultural'   => ['label' => 'Culture &amp; Heritage', 'icon' => '🏛️', 'text' => 'Durbar squares, temples and old towns'],
                'wildlife'   => ['label' => 'Wildlife &amp; Safari', 'icon' => '🦏', 'text' => 'Chitwan and Bardia national parks'],
                'lake'       => ['label' => 'Lakes', 'icon' => '🛶', 'text' => 'Phewa, Rara and alpine lakes'],
                'adventure'  => ['label' => 'Adventure', 'icon' => '🪂', 'text' => 'Paragliding, rafting and biking'],
                'pilgrimage' => ['label' => 'Pilgrimage', 'icon' => '🕉️', 'text' => 'Lumbini, Janakpur and Pashupatinath'],
            ];
            foreach ($categoryMeta as $key => $meta):
                $count = 0;
                foreach ($categories as $cat) {
                    if ($cat['category'] === $key) {
                        $count = (int) $cat['total'];
                    }
                }
            ?>
                <a class="category-card" href="<?= e(page_url('destinations', ['category' => $key])) ?>">
                    <span class="category-icon" aria-hidden="true"><?= $meta['icon'] ?></span>
                    <span class="category-label"><?= $meta['label'] ?></span>
                    <span class="category-text"><?= $meta['text'] ?></span>
                    <span class="category-count"><?= $count ?> destination<?= $count === 1 ? '' : 's' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Popular Destinations</h2>
            </div>
            <a class="view-all" href="<?= e(page_url('destinations')) ?>">View All &rarr;</a>
        </div>

        <?php if ($featured === []): ?>
            <div class="empty-state">
                <p>No featured destinations yet. Run the seed SQL from the <code>database</code> folder to load the sample data.</p>
            </div>
        <?php else: ?>
            <div class="card-grid">
                <?php foreach ($featured as $destination): ?>
                    <?php View::partial('partials.destination-card', compact('destination')); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-home-actions">
    <div class="container feature-actions feature-actions-centered">
        <a class="btn btn-primary" href="<?= e(page_url('recommendations')) ?>">Get recommendations</a>
        <a class="btn btn-outline" href="<?= e(page_url('routes')) ?>">Plan a route</a>
    </div>
</section>

<?php if ($testimonials !== []): ?>
    <section class="section section-alt">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="section-eyebrow">Traveller stories</p>
                    <h2>What our travellers say</h2>
                </div>
            </div>
            <div class="testimonial-grid">
                <?php foreach ($testimonials as $review): ?>
                    <blockquote class="testimonial">
                        <span class="stars" aria-label="<?= (int) $review['rating'] ?> out of 5"><?= e(stars((float) $review['rating'])) ?></span>
                        <p>“<?= e(mb_substr($review['comment'], 0, 220)) ?><?= mb_strlen($review['comment']) > 220 ? '…' : '' ?>”</p>
                        <footer>
                            <strong><?= e($review['author_name']) ?></strong>
                            <a href="<?= e(page_url('destination', ['slug' => $review['destination_slug']])) ?>">on <?= e($review['destination_name']) ?></a>
                        </footer>
                    </blockquote>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="container">
    <div class="cta-band">
        <div class="cta-inner">
            <div class="cta-content">
                <div class="cta-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>
                    </svg>
                </div>
                <div class="cta-text">
                    <h2>Get Personalized Recommendations</h2>
                    <p>Tell us your interests, budget and duration, and we'll suggest the best destinations for you.</p>
                </div>
            </div>
            <div class="cta-actions">
                <a class="btn btn-primary" href="<?= e(page_url('recommendations')) ?>">Get Recommendation</a>
            </div>
        </div>
    </div>
</section>

<?php View::partial('layout.footer'); ?>