<?php
/**
 * Reviews partial: rating summary, breakdown, add/edit form and the list.
 *
 * @var array $destination, $reviews, $breakdown, $myReview
 * @var int   $totalReviews
 */
$currentUser = View::shared('currentUser');
$detailUrl = page_url('destination', ['slug' => $destination['slug']]);
?>
<section class="reviews-block" id="reviews">
    <div class="reviews-head">
        <h2>Ratings &amp; reviews</h2>
        <span class="muted"><?= (int) $totalReviews ?> published review<?= (int) $totalReviews === 1 ? '' : 's' ?></span>
    </div>

    <div class="rating-summary">
        <div class="rating-score">
            <span class="rating-big"><?= number_format((float) $destination['rating_avg'], 1) ?></span>
            <span class="stars stars-lg"><?= e(stars((float) $destination['rating_avg'])) ?></span>
            <span class="muted">out of 5</span>
        </div>
        <div class="rating-bars">
            <?php for ($star = 5; $star >= 1; $star--): ?>
                <?php
                $count = (int) ($breakdown[$star] ?? 0);
                $percent = $totalReviews > 0 ? (int) round(($count / $totalReviews) * 100) : 0;
                ?>
                <div class="rating-bar-row">
                    <span class="rating-bar-label"><?= $star ?> ★</span>
                    <span class="rating-bar-track">
                        <span class="rating-bar-fill" style="width: <?= $percent ?>%"></span>
                    </span>
                    <span class="rating-bar-count"><?= $count ?></span>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <?php if ($currentUser === null): ?>
        <div class="notice notice-info">
            <a href="<?= e(page_url('login')) ?>">Sign in</a> to write a review, rate this destination and save it to your favourites.
        </div>
    <?php else: ?>
        <form class="review-form" action="<?= e(page_url('review-save')) ?>" method="post">
            <?= Csrf::field() ?>
            <input type="hidden" name="destination_id" value="<?= (int) $destination['id'] ?>">

            <h3><?= $myReview ? 'Edit your review' : 'Write a review' ?></h3>

            <div class="form-row">
                <div class="form-group">
                    <label for="rating">Your rating</label>
                    <select id="rating" name="rating" required>
                        <option value="">Select a rating…</option>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>" <?= (int) ($myReview['rating'] ?? 0) === $i ? 'selected' : '' ?>>
                                <?= $i ?> star<?= $i === 1 ? '' : 's' ?> — <?= e(str_repeat('★', $i)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="title">Title <span class="muted">(optional)</span></label>
                    <input id="title" type="text" name="title" maxlength="150"
                           value="<?= e($myReview['title'] ?? '') ?>" placeholder="Summarise your experience">
                </div>
            </div>

            <div class="form-group">
                <label for="comment">Your review</label>
                <textarea id="comment" name="comment" rows="5" required minlength="10" maxlength="2000"
                          placeholder="Share what you liked, tips for other travellers, best season, costs…"><?= e($myReview['comment'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><?= $myReview ? 'Update review' : 'Submit review' ?></button>
                <?php if ($myReview): ?>
                    <span class="muted">You can only have one review per destination — submitting again updates it.</span>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>

    <div class="review-list">
        <?php if ($reviews === []): ?>
            <div class="empty-state">
                <h3>No reviews yet</h3>
                <p>Be the first to share your experience of <?= e($destination['name']) ?>.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <article class="review-item">
                    <div class="review-avatar" aria-hidden="true"><?= e(strtoupper(mb_substr($review['author_name'], 0, 1))) ?></div>
                    <div class="review-body">
                        <header>
                            <div>
                                <strong><?= e($review['author_name']) ?></strong>
                                <span class="muted">@<?= e($review['author_username']) ?></span>
                            </div>
                            <time datetime="<?= e(date('c', strtotime($review['created_at']))) ?>">
                                <?= e(date('j M Y', strtotime($review['created_at']))) ?>
                            </time>
                        </header>
                        <span class="stars"><?= e(stars((float) $review['rating'])) ?> <?= (int) $review['rating'] ?>/5</span>
                        <?php if ($review['title'] !== ''): ?>
                            <h4><?= e($review['title']) ?></h4>
                        <?php endif; ?>
                        <p><?= nl2br(e($review['comment'])) ?></p>

                        <?php if ($currentUser !== null && (int) $currentUser['id'] === (int) $review['user_id']): ?>
                            <div class="review-actions">
                                <span class="chip chip-own">Your review</span>
                                <form action="<?= e(page_url('review-delete')) ?>" method="post" class="inline-form"
                                      data-confirm="Delete your review for <?= e($destination['name']) ?>?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e($detailUrl) ?>#reviews">
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
