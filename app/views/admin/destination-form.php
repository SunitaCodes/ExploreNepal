<?php
/**
 * Admin: create / edit a destination.
 *
 * @var array|null $destination
 * @var array $errors, $old
 */
View::partial('layout.header');

$isEdit = $destination !== null;
$values = static function (string $field, string $default = '') use ($destination, $old) {
    if (array_key_exists($field, $old)) {
        return $old[$field];
    }
    if ($destination !== null && array_key_exists($field, $destination) && $destination[$field] !== null) {
        return $destination[$field];
    }
    return $default;
};
?>

<section class="page-hero admin-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(page_url('admin-destinations')) ?>">Destinations</a><span>/</span>
            <span aria-current="page"><?= $isEdit ? 'Edit' : 'Add' ?></span>
        </nav>
        <h1><?= $isEdit ? 'Edit ' . e($destination['name']) : 'Add a destination' ?></h1>
        <p>All fields are validated on the server before being saved.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php View::partial('partials.admin-nav', ['currentPage' => 'admin-destinations']); ?>

        <form class="admin-form" action="<?= e(page_url('admin-destination-save')) ?>" method="post">
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= (int) $destination['id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group <?= isset($errors['name']) ? 'has-error' : '' ?>">
                    <label for="name">Name</label>
                    <input id="name" type="text" name="name" required maxlength="150" value="<?= e($values('name')) ?>">
                    <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="location">Location</label>
                    <input id="location" type="text" name="location" required maxlength="180" value="<?= e($values('location')) ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group <?= isset($errors['category']) ? 'has-error' : '' ?>">
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <?php foreach (Destination::CATEGORIES as $category): ?>
                            <option value="<?= e($category) ?>" <?= $values('category') === $category ? 'selected' : '' ?>><?= e(ucfirst($category)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group <?= isset($errors['region']) ? 'has-error' : '' ?>">
                    <label for="region">Region</label>
                    <select id="region" name="region" required>
                        <?php foreach (Destination::REGIONS as $region): ?>
                            <option value="<?= e($region) ?>" <?= $values('region') === $region ? 'selected' : '' ?>><?= e($region) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group <?= isset($errors['short_description']) ? 'has-error' : '' ?>">
                <label for="short_description">Short description <span class="muted">(shown on cards, max 300)</span></label>
                <input id="short_description" type="text" name="short_description" required maxlength="300" value="<?= e($values('short_description')) ?>">
                <?php if (isset($errors['short_description'])): ?><span class="field-error"><?= e($errors['short_description']) ?></span><?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['description']) ? 'has-error' : '' ?>">
                <label for="description">Full description</label>
                <textarea id="description" name="description" rows="7" required><?= e($values('description')) ?></textarea>
                <?php if (isset($errors['description'])): ?><span class="field-error"><?= e($errors['description']) ?></span><?php endif; ?>
            </div>

            <div class="form-row">
                <div class="form-group <?= isset($errors['activities']) ? 'has-error' : '' ?>">
                    <label for="activities">Activities <span class="muted">(comma-separated)</span></label>
                    <input id="activities" type="text" name="activities" required maxlength="400"
                           value="<?= e($values('activities')) ?>" placeholder="Trekking, Boating, Sightseeing">
                </div>
                <div class="form-group">
                    <label for="best_season">Best season</label>
                    <input id="best_season" type="text" name="best_season" required maxlength="120"
                           value="<?= e($values('best_season', 'October to March')) ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="suggested_duration">Suggested duration <span class="muted">(text)</span></label>
                    <input id="suggested_duration" type="text" name="suggested_duration" required maxlength="80"
                           value="<?= e($values('suggested_duration', '2-3 days')) ?>">
                </div>
                <div class="form-group <?= isset($errors['duration_days']) ? 'has-error' : '' ?>">
                    <label for="duration_days">Duration in days <span class="muted">(number)</span></label>
                    <input id="duration_days" type="number" name="duration_days" min="1" max="60" required
                           value="<?= e((string) $values('duration_days', '3')) ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="budget_level">Budget level</label>
                    <select id="budget_level" name="budget_level">
                        <?php foreach (Destination::BUDGETS as $budget): ?>
                            <option value="<?= e($budget) ?>" <?= $values('budget_level', 'medium') === $budget ? 'selected' : '' ?>><?= e(budget_label($budget)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="difficulty">Difficulty</label>
                    <select id="difficulty" name="difficulty">
                        <?php foreach (Destination::DIFFICULTIES as $difficulty): ?>
                            <option value="<?= e($difficulty) ?>" <?= $values('difficulty', 'easy') === $difficulty ? 'selected' : '' ?>><?= e(difficulty_label($difficulty)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="latitude">Latitude <span class="muted">(optional)</span></label>
                    <input id="latitude" type="text" name="latitude" value="<?= e((string) $values('latitude')) ?>" placeholder="27.7172">
                </div>
                <div class="form-group">
                    <label for="longitude">Longitude <span class="muted">(optional)</span></label>
                    <input id="longitude" type="text" name="longitude" value="<?= e((string) $values('longitude')) ?>" placeholder="85.3240">
                </div>
            </div>

            <div class="form-group <?= isset($errors['image_url']) ? 'has-error' : '' ?>">
                <label for="image_url">Image URL</label>
                <input id="image_url" type="text" name="image_url" required maxlength="500" value="<?= e($values('image_url')) ?>">
                <?php if (isset($errors['image_url'])): ?><span class="field-error"><?= e($errors['image_url']) ?></span><?php endif; ?>
            </div>

            <label class="checkbox-line">
                <input type="checkbox" name="featured" value="1" <?= (int) $values('featured', '0') === 1 ? 'checked' : '' ?>>
                <span>Show on the home page as a featured destination</span>
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create destination' ?></button>
                <a class="btn btn-ghost" href="<?= e(page_url('admin-destinations')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php View::partial('layout.footer'); ?>
