<?php
/**
 * DestinationController - listing, detail page and favourite toggling.
 */

declare(strict_types=1);

class DestinationController extends Controller
{
    private const PER_PAGE = 9;

    /** Destination listing with search, filters, sorting and pagination. */
    public function index(): void
    {
        $filters = [
            'q'          => trim((string) get_param('q', '')),
            'category'   => (string) get_param('category', ''),
            'region'     => (string) get_param('region', ''),
            'budget'     => (string) get_param('budget', ''),
            'difficulty' => (string) get_param('difficulty', ''),
            'sort'       => (string) get_param('sort', 'popular'),
        ];

        $currentPage = max(1, (int) get_param('p', 1));
        $total = $this->destinations->countFiltered($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PER_PAGE;

        $results = $this->destinations->paginate($filters, self::PER_PAGE, $offset);

        // Which of these has the signed-in user favourited?
        $favoriteIds = [];
        if ($this->auth->check()) {
            $favoriteIds = $this->favorites->destinationIdsForUser((int) $this->auth->id());
        }

        $this->view('destinations.index', [
            'pageTitle'       => 'Destinations in Nepal',
            'metaDescription' => 'Browse trekking, cultural, wildlife, lake and pilgrimage destinations across Nepal.',
            'filters'         => $filters,
            'results'         => $results,
            'favoriteIds'     => $favoriteIds,
            'total'           => $total,
            'currentPage'     => $currentPage,
            'totalPages'      => $totalPages,
            'categories'      => $this->destinations->categories(),
            'regions'         => $this->destinations->regions(),
        ]);
    }

    /** Destination detail page. */
    public function show(): void
    {
        $slug = trim((string) get_param('slug', ''));
        $id   = (int) get_param('id', 0);

        $destination = $slug !== ''
            ? $this->destinations->findBySlug($slug)
            : ($id > 0 ? $this->destinations->find($id) : null);

        if ($destination === null) {
            $this->notFound('That destination does not exist.');
            return;
        }

        $destinationId = (int) $destination['id'];

        // Track the view (once per session per destination for guests).
        $this->recordView($destinationId);

        $user = $this->auth->user();
        $isFavorite = $user !== null && $this->favorites->exists((int) $user['id'], $destinationId);
        $myReview = $user !== null
            ? $this->reviews->forUserAndDestination((int) $user['id'], $destinationId)
            : null;

        $this->view('destinations.show', [
            'pageTitle'       => $destination['name'] . ' — ExploreNepal',
            'metaDescription' => mb_substr($destination['short_description'], 0, 155),
            'destination'     => $destination,
            'activities'      => list_to_array($destination['activities']),
            'reviews'         => $this->reviews->forDestination($destinationId),
            'breakdown'       => $this->reviews->ratingBreakdown($destinationId),
            'isFavorite'      => $isFavorite,
            'myReview'        => $myReview,
            'similar'         => $this->similarDestinations($destination),
        ]);
    }

    /** Increment the view counter and log an interaction for signed-in users. */
    private function recordView(int $destinationId): void
    {
        $this->destinations->incrementView($destinationId);

        $userId = $this->auth->id();
        if ($userId !== null) {
            // Only one "view" interaction per user per destination per session.
            $key = '_viewed_' . $destinationId;
            if (empty($_SESSION[$key])) {
                $_SESSION[$key] = true;
                $this->interactions->log((int) $userId, $destinationId, 'view');
            }
        }
    }

    /** Destinations in the same category or region, excluding the current one. */
    private function similarDestinations(array $destination, int $limit = 3): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM destinations
             WHERE id <> ? AND (category = ? OR region = ?)
             ORDER BY (category = ?) DESC, rating_avg DESC
             LIMIT ?',
            [
                (int) $destination['id'],
                $destination['category'],
                $destination['region'],
                $destination['category'],
                $limit,
            ]
        );
    }

    /** POST: add/remove a favourite (signed-in users only). */
    public function toggleFavorite(): void
    {
        $user = $this->auth->requireLogin();
        Csrf::validateOrFail('destinations');

        $destinationId = (int) post_param('destination_id', 0);
        $destination = $destinationId > 0 ? $this->destinations->find($destinationId) : null;
        if ($destination === null) {
            Flash::error('That destination could not be found.');
            $this->redirectTo(page_url('destinations'));
        }

        $nowFavorite = $this->favorites->toggle((int) $user['id'], $destinationId);

        if ($nowFavorite) {
            $this->interactions->log((int) $user['id'], $destinationId, 'favorite');
            Flash::success($destination['name'] . ' was added to your favourites.');
        } else {
            Flash::info($destination['name'] . ' was removed from your favourites.');
        }

        $return = (string) post_param('return', '');
        $this->redirectTo($return !== '' ? $return : page_url('destination', ['slug' => $destination['slug']]));
    }
}
