<?php
/**
 * RecommendationController - the hybrid recommendation page.
 *
 * All scoring happens inside the Recommendation class; this controller only
 * gathers the data the view needs.
 */

declare(strict_types=1);

class RecommendationController extends Controller
{
    private const PAGE_SIZE = 9;

    public function index(): void
    {
        $user = $this->auth->user();
        $userId = $user !== null ? (int) $user['id'] : null;

        $page = max(1, (int) get_param('p', 1));

        $preference = $userId !== null ? $this->preferences->forUser($userId) : null;
        $hasProfile = $userId !== null && $this->preferences->exists($userId);

        // Score every destination (a little more than one page so we can paginate).
        $all = $this->recommender->recommend($userId, 100);
        $total = count($all);
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $totalPages);
        $recommendations = array_slice($all, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);

        // Favourites for the heart state on the cards.
        $favoriteIds = $userId !== null ? $this->favorites->destinationIdsForUser($userId) : [];

        // "Similar travellers" is only meaningful with a signed-in user.
        $similarUsers = [];
        if ($userId !== null) {
            $similarUsers = array_map(
                function (array $row) {
                    $row['name'] = $this->users->find((int) $row['user_id'])['name'] ?? 'Traveller';
                    return $row;
                },
                $this->recommender->similarUsers($userId, 5)
            );
        }

        $weights = $this->recommender->weights();

        $this->view('recommendations', [
            'pageTitle'       => 'Your recommendations — ExploreNepal',
            'metaDescription' => 'Personalised destination recommendations for Nepal using hybrid content-based and collaborative filtering.',
            'userId'          => $userId,
            'preference'      => $preference,
            'hasProfile'      => $hasProfile,
            'recommendations' => $recommendations,
            'favoriteIds'     => $favoriteIds,
            'similarUsers'    => $similarUsers,
            'weights'         => $weights,
            'total'           => $total,
            'currentPage'     => $page,
            'totalPages'      => $totalPages,
            'interests'       => $preference ? $this->preferences->interestList($preference) : [],
            'activities'      => $preference ? $this->preferences->activityList($preference) : [],
        ]);
    }
}
