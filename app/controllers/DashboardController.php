<?php
/**
 * DashboardController - the signed-in user's home, preferences and activity.
 */

declare(strict_types=1);

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->auth->requireLogin();
        $userId = (int) $user['id'];

        $preference = $this->preferences->forUser($userId);

        $this->view('dashboard', [
            'pageTitle'       => 'My dashboard — ExploreNepal',
            'metaDescription' => 'Your ExploreNepal dashboard: preferences, favourites, reviews and recommendations.',
            'user'            => $user,
            'preference'      => $preference,
            'interests'       => $this->preferences->interestList($preference),
            'activities'      => $this->preferences->activityList($preference),
            'favorites'       => $this->favorites->forUser($userId),
            'myReviews'       => $this->reviews->forUser($userId),
            'savedRoutes'     => $this->routes->forUser($userId),
            'recommendations' => $this->recommender->recommend($userId, 3),
            'counts'          => [
                'favorites' => $this->favorites->countForUser($userId),
                'reviews'   => count($this->reviews->forUser($userId)),
                'routes'    => $this->routes->countForUser($userId),
            ],
        ]);
    }

    /** POST: save the preference form used by the recommender. */
    public function savePreferences(): void
    {
        $user = $this->auth->requireLogin();
        Csrf::validateOrFail('dashboard');

        $interests  = $this->cleanList($_POST['interests'] ?? []);
        $activities = $this->cleanList($_POST['activities'] ?? []);
        $budget     = (string) post_param('budget', 'medium');
        $duration   = (int) post_param('duration', 5);

        $validator = new Validator($_POST);
        $validator->in('budget', Destination::BUDGETS, 'Budget')
                  ->between('duration', 1, 60, 'Trip duration');

        if ($validator->fails()) {
            Flash::error($validator->firstError());
            $this->redirectTo(page_url('dashboard') . '#preferences');
        }

        $this->preferences->save((int) $user['id'], $interests, $budget, $duration, $activities);

        Flash::success('Your travel preferences have been saved and your recommendations were updated.');
        $this->redirectTo(page_url('dashboard') . '#preferences');
    }

    /** Trim/validate a checkbox list against a whitelist. */
    private function cleanList(mixed $values, ?array $allowed = null): array
    {
        if (!is_array($values)) {
            return [];
        }
        $clean = [];
        foreach ($values as $value) {
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            if ($allowed !== null && !in_array($value, $allowed, true)) {
                continue;
            }
            $clean[] = mb_substr($value, 0, 60);
        }
        return array_values(array_unique($clean));
    }
}
