<?php

/**
 * Route planner page.
 *
 * @var array|null $plan
 * @var array $form, $knownPlaces, $savedRoutes
 */
View::partial('layout.header');
$currentUser = View::shared('currentUser');

/** Render the ordered route summary from a plan (used twice: preview + saved list). */
$renderSteps = static function (array $plan): string {
    $html = '<ol class="route-steps">';
    foreach ($plan['ordered'] as $index => $stop) {
        $isFirst = $index === 0;
        $isLast = $index === count($plan['ordered']) - 1;
        $type = $isFirst ? 'Start' : ($isLast ? 'Destination' : 'Stop ' . $index);
        $class = $isFirst ? 'is-start' : ($isLast ? 'is-end' : '');
        $html .= '<li class="route-step ' . $class . '">'
            . '<span class="step-marker">' . ($isFirst ? 'A' : ($isLast ? 'B' : $index)) . '</span>'
            . '<span class="step-body"><strong>' . e($stop['name']) . '</strong>'
            . '<small>' . e($type) . ($stop['resolved'] ? '' : ' · coordinates unknown, distance not estimated') . '</small></span>'
            . '</li>';
    }
    return $html . '</ol>';
};
?>

<div class="container" style="margin-top: 2rem;">
    <div class="route-layout">
        <aside class="route-sidebar">
            <div class="route-form-panel">
                <h2 style="font-size: 1.25rem; margin-bottom: 1.5rem;">Plan Your Route</h2>
                <form action="<?= e(page_url('route-plan')) ?>" method="post" id="routeForm">
                    <?= Csrf::field() ?>
                    <div class="form-group">
                        <label for="start">From</label>
                        <div class="input-with-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <input id="start" type="text" name="start" list="places" required value="<?= e($form['start']) ?>" placeholder="e.g. Kathmandu">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="end">To</label>
                        <div class="input-with-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <input id="end" type="text" name="end" list="places" required value="<?= e($form['end']) ?>" placeholder="e.g. Pokhara">
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Find Shortest Route</button>
                </form>
            </div>

            <?php if ($plan !== null): ?>
                <div class="route-result-panel" style="margin-top: 1.5rem;">
                    <h3 style="font-size: 1.1rem; margin-bottom: 1rem;">Route Summary</h3>
                    <div class="route-summary-list">
                        <div class="summary-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"></path>
                            </svg>
                            <span>Distance: <strong><?= e(km((float) $plan['total_distance_km'])) ?></strong></span>
                        </div>
                        <div class="summary-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span>Estimated Time: <strong><?= e($plan['total_time']) ?></strong></span>
                        </div>
                        <div class="summary-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <span>Route: <strong><?= e($form['start']) ?> - <?= e($form['end']) ?></strong></span>
                        </div>
                    </div>

                    <h3 style="font-size: 1.1rem; margin-top: 1.5rem; margin-bottom: 1rem;">Route Steps</h3>
                    <div class="route-timeline">
                        <?php foreach ($plan['ordered'] as $index => $stop): ?>
                            <div class="timeline-item">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content">
                                    <strong><?= e($stop['name']) ?></strong>
                                    <span><?= $index === 0 ? '0 km' : ($index === count($plan['ordered']) - 1 ? e(km((float) $plan['total_distance_km'])) : '...') ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </aside>

        <main class="route-main">
            <div class="map-container" style="height: 600px; border-radius: var(--radius); overflow: hidden; border: 1px solid var(--grey-200); box-shadow: var(--shadow);">
                <?php
                $lat = 28.3949;
                $lng = 84.1240; // Default Nepal center
                if ($plan && isset($plan['ordered'][0]['latitude'])) {
                    $lat = $plan['ordered'][0]['latitude'];
                    $lng = $plan['ordered'][0]['longitude'];
                }
                $osmUrl = "https://www.openstreetmap.org/export/embed.html?bbox=" . ($lng - 2) . "," . ($lat - 2) . "," . ($lng + 2) . "," . ($lat + 2) . "&layer=mapnik";
                ?>
                <iframe src="<?= e($osmUrl) ?>" width="100%" height="100%" style="border:0;" loading="lazy"></iframe>
            </div>
        </main>
    </div>
</div>

<?php if ($currentUser !== null): ?>
    <section class="section section-alt">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="section-eyebrow">Your account</p>
                    <h2>Saved routes</h2>
                </div>
                <a class="btn btn-outline btn-sm" href="<?= e(page_url('dashboard')) ?>">Back to dashboard</a>
            </div>

            <?php if ($savedRoutes === []): ?>
                <div class="empty-state">
                    <h3>No saved routes yet</h3>
                    <p>Calculate a route above and save it to keep it here.</p>
                </div>
            <?php else: ?>
                <div class="saved-routes">
                    <?php foreach ($savedRoutes as $route): ?>
                        <article class="saved-route">
                            <header>
                                <div>
                                    <h3><?= e($route['name']) ?></h3>
                                    <p class="muted">
                                        <?= e($route['start_point']) ?> → <?= e($route['end_point']) ?>
                                        <?php $routeStops = list_to_array($route['stops']); ?>
                                        <?php if ($routeStops !== []): ?>
                                            · via <?= e(implode(', ', $routeStops)) ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <form action="<?= e(page_url('route-delete')) ?>" method="post" class="inline-form"
                                    data-confirm="Delete the route “<?= e($route['name']) ?>”?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="route_id" value="<?= (int) $route['id'] ?>">
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </header>
                            <div class="route-metrics route-metrics-sm">
                                <div class="metric">
                                    <span class="metric-value"><?= e(km((float) $route['distance_km'])) ?></span>
                                    <span class="metric-label">Distance</span>
                                </div>
                                <div class="metric">
                                    <span class="metric-value"><?= e($route['travel_time']) ?></span>
                                    <span class="metric-label">Travel time</span>
                                </div>
                                <div class="metric">
                                    <span class="metric-value">NPR <?= e(number_format((float) $route['estimated_cost'], 0)) ?></span>
                                    <span class="metric-label">Estimated cost</span>
                                </div>
                            </div>
                            <?php if ($route['notes'] !== ''): ?>
                                <p class="route-notes"><?= nl2br(e($route['notes'])) ?></p>
                            <?php endif; ?>
                            <p class="muted small">Saved on <?= e(date('j M Y', strtotime($route['created_at']))) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php View::partial('layout.footer'); ?>