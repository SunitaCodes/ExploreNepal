<?php

/**
 * Signed-in user dashboard: preferences, recommendations, favourites, reviews, routes.
 *
 * @var array $user, $preference, $interests, $activities, $favorites, $myReviews, $savedRoutes, $recommendations, $counts
 */
View::partial('layout.header');
$currentUser = View::shared('currentUser');

$interestOptions = array_merge(Destination::CATEGORIES, Destination::REGIONS);
$activityOptions = [
    'Trekking',
    'Hiking',
    'Boating',
    'Paragliding',
    'Jungle Safari',
    'Canoeing',
    'Bird Watching',
    'Sightseeing',
    'Temples',
    'Pilgrimage',
    'Meditation',
    'Photography',
    'Cycling',
    'Mountain Biking',
    'Zip-lining',
    'Homestay',
    'Cultural Tours',
    'Hot Springs',
    'Camping',
    'Food Tours',
    'Shopping',
];
?>

<section class="section">
    <div class="container dashboard-grid">
        <aside class="dashboard-sidebar">
            <a href="<?= e(page_url('dashboard')) ?>" class="sidebar-link is-active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>
            <a href="<?= e(page_url('destinations')) ?>" class="sidebar-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
                Destinations
            </a>
            <a href="<?= e(page_url('recommendations')) ?>" class="sidebar-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>
                </svg>
                Recommendations
            </a>
            <a href="<?= e(page_url('routes')) ?>" class="sidebar-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 11 12 14 22 4"></polyline>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                </svg>
                Plan Route
            </a>
            <a href="#reviews" class="sidebar-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                Reviews
            </a>
            <a href="#favorites" class="sidebar-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                Favorites
            </a>
            <form action="<?= e(page_url('logout')) ?>" method="post">
                <?= Csrf::field() ?>
                <button type="submit" class="sidebar-link" style="width:100%; border:0; background:none; cursor:pointer;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    Logout
                </button>
            </form>
        </aside>

        <main class="dashboard-main">
            <header class="dashboard-header">
                <h1>Welcome to ExploreNepal!</h1>
                <p class="muted">Your journey to the Himalayas starts here.</p>
            </header>

            <div class="preference-card">
                <h2>Set Your Travel Preferences</h2>
                <form action="<?= e(page_url('preferences')) ?>" method="post">
                    <?= Csrf::field() ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="interest">Interest</label>
                            <select id="interest" name="interests[]">
                                <?php foreach ($interestOptions as $option): ?>
                                    <option value="<?= e($option) ?>" <?= in_array($option, $interests, true) ? 'selected' : '' ?>>
                                        <?= e(ucfirst($option)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="budget">Budget</label>
                            <select id="budget" name="budget">
                                <?php foreach (Destination::BUDGETS as $budget): ?>
                                    <option value="<?= e($budget) ?>" <?= ($preference['budget'] ?? 'medium') === $budget ? 'selected' : '' ?>>
                                        <?= e(ucfirst($budget)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="duration">Duration</label>
                            <select id="duration" name="duration">
                                <option value="3" <?= ($preference['duration'] ?? 5) <= 3 ? 'selected' : '' ?>>3 Days</option>
                                <option value="7" <?= ($preference['duration'] ?? 5) > 3 && ($preference['duration'] ?? 5) <= 7 ? 'selected' : '' ?>>7 Days</option>
                                <option value="14" <?= ($preference['duration'] ?? 5) > 7 ? 'selected' : '' ?>>14 Days</option>
                            </select>
                        </div>
                        <div class="form-group" style="display:flex; align-items:flex-end;">
                            <button class="btn btn-primary btn-block" type="submit">Get Recommendations</button>
                        </div>
                    </div>
                </form>
            </div>

            <section class="section">
                <div class="section-head">
                    <h2>Recommended For You</h2>
                    <a class="view-all" href="<?= e(page_url('recommendations')) ?>">View All &rarr;</a>
                </div>
                <div class="card-grid card-grid-3">
                    <?php foreach (array_slice($recommendations, 0, 3) as $rec): ?>
                        <?php $destination = $rec['destination']; ?>
                        <?php View::partial('partials.destination-card', ['destination' => $destination, 'showFavorite' => false]); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>

        <aside class="dashboard-aside">
            <div class="quote-card">
                <p>"Collect moments, not things."</p>
            </div>
            <div class="aside-image" style="border-radius:var(--radius); overflow:hidden; box-shadow:var(--shadow);">
                <img src="<?= e(travel_image('Trekker in Nepal looking at mountains', 'portrait_4_3')) ?>" alt="Trekker">
            </div>
        </aside>
    </div>
</section>

<?php View::partial('layout.footer'); ?>