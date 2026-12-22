<?php

/**
 * Destination listing page with search, filters, sorting and pagination.
 *
 * @var array $filters, $results, $favoriteIds, $categories, $regions
 * @var int   $total, $currentPage, $totalPages
 */
View::partial('layout.header');

/** Build a URL preserving the current filters, overriding a few keys. */
$buildUrl = static function (array $overrides = []) use ($filters) {
    $params = array_filter([
        'q'          => $filters['q'],
        'category'   => $filters['category'],
        'region'     => $filters['region'],
        'budget'     => $filters['budget'],
        'difficulty' => $filters['difficulty'],
        'sort'       => $filters['sort'],
    ], static fn($v) => $v !== '' && $v !== null);
    return page_url('destinations', array_merge($params, $overrides));
};

$activeFilters = array_filter([
    $filters['q'] !== '' ? 'search: "' . $filters['q'] . '"' : '',
    $filters['category'] !== '' ? ucfirst($filters['category']) : '',
    $filters['region'] !== '' ? $filters['region'] : '',
    $filters['budget'] !== '' ? budget_label($filters['budget']) : '',
    $filters['difficulty'] !== '' ? difficulty_label($filters['difficulty']) : '',
]);
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(page_url('home')) ?>">Home</a><span>/</span><span aria-current="page">Destinations</span>
        </nav>
        <h1>Destinations in Nepal</h1>
        <p>Search and filter <?= (int) $total ?> destinations by category, region, budget and difficulty.</p>
    </div>
</section>

<section class="section">
    <div class="container layout-sidebar">
        <aside class="filters-panel" aria-label="Destination filters">
            <h2 class="panel-title">Filter destinations</h2>
            <form action="<?= e(page_url('destinations')) ?>" method="get" class="filter-form">
                <input type="hidden" name="page" value="destinations">

                <div class="form-group">
                    <label for="filter-q">Search</label>
                    <input id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>"
                        placeholder="e.g. Pokhara, trekking, lake">
                </div>

                <div class="form-group">
                    <label for="filter-category">Category</label>
                    <select id="filter-category" name="category">
                        <option value="">All categories</option>
                        <?php foreach (Destination::CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>>
                                <?= e(ucfirst($cat)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter-region">Region</label>
                    <select id="filter-region" name="region">
                        <option value="">All regions</option>
                        <?php foreach (Destination::REGIONS as $region): ?>
                            <option value="<?= e($region) ?>" <?= $filters['region'] === $region ? 'selected' : '' ?>>
                                <?= e($region) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter-budget">Budget</label>
                    <select id="filter-budget" name="budget">
                        <option value="">Any budget</option>
                        <?php foreach (Destination::BUDGETS as $budget): ?>
                            <option value="<?= e($budget) ?>" <?= $filters['budget'] === $budget ? 'selected' : '' ?>>
                                <?= e(budget_label($budget)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter-difficulty">Difficulty</label>
                    <select id="filter-difficulty" name="difficulty">
                        <option value="">Any difficulty</option>
                        <?php foreach (Destination::DIFFICULTIES as $difficulty): ?>
                            <option value="<?= e($difficulty) ?>" <?= $filters['difficulty'] === $difficulty ? 'selected' : '' ?>>
                                <?= e(difficulty_label($difficulty)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter-sort">Sort by</label>
                    <select id="filter-sort" name="sort">
                        <?php
                        $sortOptions = [
                            'popular'    => 'Most popular',
                            'rating'     => 'Highest rated',
                            'reviews'    => 'Most reviewed',
                            'name'       => 'Name (A–Z)',
                            'newest'     => 'Newest first',
                            'price_low'  => 'Budget: low to high',
                            'price_high' => 'Budget: high to low',
                        ];
                        foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-block">Apply filters</button>
                    <a class="btn btn-ghost btn-block" href="<?= e(page_url('destinations')) ?>">Reset</a>
                </div>
            </form>
        </aside>

        <div class="results-area">
            <div class="results-head">
                <p class="results-count">
                    Showing <strong><?= count($results) ?></strong> of <strong><?= (int) $total ?></strong> destinations
                </p>
                <?php if ($activeFilters !== []): ?>
                    <div class="active-filters">
                        <?php foreach ($activeFilters as $label): ?>
                            <span class="chip"><?= e($label) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($results === []): ?>
                <div class="empty-state">
                    <h3>No destinations matched your filters</h3>
                    <p>Try removing a filter or searching for a broader term such as “trekking” or “lake”.</p>
                    <a class="btn btn-primary" href="<?= e(page_url('destinations')) ?>">Clear all filters</a>
                </div>
            <?php else: ?>
                <div class="card-grid card-grid-3">
                    <?php foreach ($results as $destination): ?>
                        <?php View::partial('partials.destination-card', compact('destination', 'favoriteIds')); ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Pagination">
                        <?php if ($currentPage > 1): ?>
                            <a class="page-link" href="<?= e($buildUrl(['p' => $currentPage - 1])) ?>">&larr; Previous</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a class="page-link <?= $i === $currentPage ? 'is-active' : '' ?>"
                                href="<?= e($buildUrl(['p' => $i])) ?>"
                                <?= $i === $currentPage ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <a class="page-link" href="<?= e($buildUrl(['p' => $currentPage + 1])) ?>">Next &rarr;</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php View::partial('layout.footer'); ?>