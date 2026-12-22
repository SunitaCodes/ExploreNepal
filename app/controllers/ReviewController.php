<?php
/**
 * ReviewController - create, update and delete a user's own review.
 *
 * A user may only edit or delete their own review; the ownership check is done
 * on the server for every request.
 */

declare(strict_types=1);

class ReviewController extends Controller
{
    /** POST: create or update the signed-in user's review for a destination. */
    public function save(): void
    {
        $user = $this->auth->requireLogin();
        Csrf::validateOrFail('destinations');

        $destinationId = (int) post_param('destination_id', 0);
        $destination = $destinationId > 0 ? $this->destinations->find($destinationId) : null;
        if ($destination === null) {
            Flash::error('That destination could not be found.');
            $this->redirectTo(page_url('destinations'));
        }

        $returnUrl = page_url('destination', ['slug' => $destination['slug']]);

        $rating  = (int) post_param('rating', 0);
        $title   = (string) post_param('title');
        $comment = (string) post_param('comment');

        $validator = (new Validator($_POST))
            ->required('rating', 'Rating')
            ->between('rating', 1, 5, 'Rating')
            ->required('comment', 'Review')
            ->min('comment', 10, 'Review')
            ->max('comment', 2000, 'Review')
            ->max('title', 150, 'Title');

        if ($validator->fails()) {
            Flash::error($validator->firstError());
            $this->redirectTo($returnUrl . '#reviews');
        }

        $existing = $this->reviews->forUserAndDestination((int) $user['id'], $destinationId);

        if ($existing !== null) {
            $this->reviews->update((int) $existing['id'], $rating, $title, $comment);
            $this->interactions->log((int) $user['id'], $destinationId, 'rating');
            Flash::success('Your review has been updated. Thank you!');
        } else {
            $this->reviews->create((int) $user['id'], $destinationId, $rating, $title, $comment);
            $this->interactions->log((int) $user['id'], $destinationId, 'review');
            $this->interactions->log((int) $user['id'], $destinationId, 'rating');
            Flash::success('Thanks for reviewing ' . $destination['name'] . '!');
        }

        $this->redirectTo($returnUrl . '#reviews');
    }

    /** POST: delete the signed-in user's own review. */
    public function delete(): void
    {
        $user = $this->auth->requireLogin();
        Csrf::validateOrFail('dashboard');

        $reviewId = (int) post_param('review_id', 0);
        $review = $reviewId > 0 ? $this->reviews->find($reviewId) : null;

        if ($review === null || (int) $review['user_id'] !== (int) $user['id']) {
            Flash::error('You can only delete your own reviews.');
            $this->redirectTo(page_url('dashboard'));
        }

        $this->reviews->deleteReview($reviewId);
        Flash::info('Your review has been deleted.');

        $return = (string) post_param('return', '');
        $this->redirectTo($return !== '' ? $return : page_url('dashboard'));
    }
}
