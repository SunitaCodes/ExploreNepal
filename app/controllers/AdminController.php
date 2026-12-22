<?php
/**
 * AdminController - protected administration area.
 *
 * Every public method starts with guard(), which verifies on the server that
 * the visitor is signed in AND has the "admin" role. Hiding the links in the
 * navigation is not enough - the permission check lives here.
 */

declare(strict_types=1);

class AdminController extends Controller
{
    private const PER_PAGE = 15;

    /** Ensure the current visitor is an administrator. */
    private function guard(): array
    {
        return $this->auth->requireAdmin();
    }

    /** Admin overview with counters and recent activity. */
    public function index(): void
    {
        $this->guard();

        $this->view('admin.index', [
            'pageTitle'       => 'Admin dashboard — ExploreNepal',
            'metaDescription' => 'ExploreNepal administration dashboard.',
            'counts'          => [
                'users'        => $this->users->count(),
                'destinations' => $this->destinations->count(),
                'reviews'      => $this->reviews->countAll(),
                'routes'       => $this->routes->countAll(),
                'interactions' => $this->interactions->countAll(),
            ],
            'recentReviews'   => $this->reviews->latest(5),
            'topDestinations' => $this->destinations->popular(5),
            'recentUsers'     => $this->users->paginate('', 5, 0),
        ]);
    }

    // -----------------------------------------------------------------------
    // Users
    // -----------------------------------------------------------------------

    public function users(): void
    {
        $this->guard();
        $search = trim((string) get_param('q', ''));
        $page = max(1, (int) get_param('p', 1));
        $total = $this->users->countSearch($search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);

        $this->view('admin.users', [
            'pageTitle'   => 'Manage users — ExploreNepal',
            'search'      => $search,
            'users'       => $this->users->paginate($search, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'currentUserId' => (int) $this->auth->id(),
        ]);
    }

    /** POST: change a user's role. */
    public function userRole(): void
    {
        $admin = $this->guard();
        $this->requirePost('admin-users');
        Csrf::validateOrFail('admin-users');

        $id = (int) post_param('id', 0);
        $role = (string) post_param('role', 'user');

        if ($id === (int) $admin['id']) {
            Flash::error('You cannot change your own role.');
            $this->redirectTo(page_url('admin-users'));
        }

        if ($this->users->find($id) === null) {
            Flash::error('User not found.');
            $this->redirectTo(page_url('admin-users'));
        }

        $this->users->updateRole($id, $role);
        Flash::success('User role updated.');
        $this->redirectTo(page_url('admin-users'));
    }

    /** POST: activate / suspend a user. */
    public function userStatus(): void
    {
        $admin = $this->guard();
        $this->requirePost('admin-users');
        Csrf::validateOrFail('admin-users');

        $id = (int) post_param('id', 0);
        $status = (string) post_param('status', 'active');

        if ($id === (int) $admin['id']) {
            Flash::error('You cannot change your own account status.');
            $this->redirectTo(page_url('admin-users'));
        }

        if ($this->users->find($id) === null) {
            Flash::error('User not found.');
            $this->redirectTo(page_url('admin-users'));
        }

        $this->users->updateStatus($id, $status);
        Flash::success('User status updated.');
        $this->redirectTo(page_url('admin-users'));
    }

    /** POST: delete a user (and, via cascading foreign keys, their data). */
    public function userDelete(): void
    {
        $admin = $this->guard();
        $this->requirePost('admin-users');
        Csrf::validateOrFail('admin-users');

        $id = (int) post_param('id', 0);
        if ($id === (int) $admin['id']) {
            Flash::error('You cannot delete your own account.');
            $this->redirectTo(page_url('admin-users'));
        }
        if ($this->users->find($id) === null) {
            Flash::error('User not found.');
            $this->redirectTo(page_url('admin-users'));
        }

        $this->users->deleteUser($id);
        Flash::info('User deleted.');
        $this->redirectTo(page_url('admin-users'));
    }

    // -----------------------------------------------------------------------
    // Destinations
    // -----------------------------------------------------------------------

    public function destinations(): void
    {
        $this->guard();
        $search = trim((string) get_param('q', ''));
        $page = max(1, (int) get_param('p', 1));
        $filters = ['q' => $search];
        $total = $this->destinations->countFiltered($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);

        $this->view('admin.destinations', [
            'pageTitle'   => 'Manage destinations — ExploreNepal',
            'search'      => $search,
            'destinations'=> $this->destinations->paginate($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
        ]);
    }

    /** GET: show the create/edit form. */
    public function destinationEdit(): void
    {
        $this->guard();
        $id = (int) get_param('id', 0);
        $destination = $id > 0 ? $this->destinations->find($id) : null;

        if ($id > 0 && $destination === null) {
            Flash::error('Destination not found.');
            $this->redirectTo(page_url('admin-destinations'));
        }

        $this->view('admin.destination-form', [
            'pageTitle'   => ($destination ? 'Edit ' . $destination['name'] : 'Add a destination') . ' — ExploreNepal',
            'destination' => $destination,
            'errors'      => [],
            'old'         => [],
        ]);
    }

    /** POST: create or update a destination. */
    public function destinationSave(): void
    {
        $this->guard();
        $this->requirePost('admin-destinations');
        Csrf::validateOrFail('admin-destinations');

        $id = (int) post_param('id', 0);
        $existing = $id > 0 ? $this->destinations->find($id) : null;
        if ($id > 0 && $existing === null) {
            Flash::error('Destination not found.');
            $this->redirectTo(page_url('admin-destinations'));
        }

        $validator = (new Validator($_POST))
            ->required('name', 'Name')->max('name', 150, 'Name')
            ->required('category', 'Category')->in('category', Destination::CATEGORIES, 'Category')
            ->required('region', 'Region')->in('region', Destination::REGIONS, 'Region')
            ->required('short_description', 'Short description')->max('short_description', 300, 'Short description')
            ->required('description', 'Description')->min('description', 30, 'Description')
            ->required('location', 'Location')->max('location', 180, 'Location')
            ->required('activities', 'Activities')->max('activities', 400, 'Activities')
            ->required('best_season', 'Best season')->max('best_season', 120, 'Best season')
            ->required('suggested_duration', 'Suggested duration')->max('suggested_duration', 80, 'Suggested duration')
            ->required('duration_days', 'Duration in days')->between('duration_days', 1, 60, 'Duration in days')
            ->in('budget_level', Destination::BUDGETS, 'Budget level')
            ->in('difficulty', Destination::DIFFICULTIES, 'Difficulty')
            ->required('image_url', 'Image URL')->max('image_url', 500, 'Image URL');

        if ($validator->fails()) {
            Flash::error($validator->firstError());
            $this->view('admin.destination-form', [
                'pageTitle'   => ($existing ? 'Edit ' . $existing['name'] : 'Add a destination') . ' — ExploreNepal',
                'destination' => $existing,
                'errors'      => $validator->errors(),
                'old'         => $_POST,
            ]);
            return;
        }

        $name = (string) post_param('name');
        $data = [
            'name'               => $name,
            'slug'               => $this->destinations->uniqueSlug($name, $existing ? $id : null),
            'category'           => (string) post_param('category'),
            'region'             => (string) post_param('region'),
            'short_description'  => (string) post_param('short_description'),
            'description'        => (string) post_param('description'),
            'location'           => (string) post_param('location'),
            'latitude'           => post_param('latitude'),
            'longitude'          => post_param('longitude'),
            'activities'         => (string) post_param('activities'),
            'best_season'        => (string) post_param('best_season'),
            'suggested_duration' => (string) post_param('suggested_duration'),
            'duration_days'      => (int) post_param('duration_days', 1),
            'budget_level'       => (string) post_param('budget_level', 'medium'),
            'difficulty'         => (string) post_param('difficulty', 'easy'),
            'image_url'          => (string) post_param('image_url'),
            'featured'           => post_param('featured', '') === '1' ? 1 : 0,
        ];

        $savedId = $this->destinations->save($data, $existing ? $id : null);

        Flash::success($existing ? 'Destination updated.' : 'Destination created.');
        $this->redirectTo(page_url('destination', ['id' => $savedId]));
    }

    /** POST: delete a destination and its dependent rows. */
    public function destinationDelete(): void
    {
        $this->guard();
        $this->requirePost('admin-destinations');
        Csrf::validateOrFail('admin-destinations');

        $id = (int) post_param('id', 0);
        if ($id > 0 && $this->destinations->find($id) !== null) {
            $this->destinations->deleteDestination($id);
            Flash::info('Destination deleted.');
        } else {
            Flash::error('Destination not found.');
        }
        $this->redirectTo(page_url('admin-destinations'));
    }

    // -----------------------------------------------------------------------
    // Reviews (moderation)
    // -----------------------------------------------------------------------

    public function reviews(): void
    {
        $this->guard();
        $filters = [
            'status' => (string) get_param('status', ''),
            'q'      => trim((string) get_param('q', '')),
        ];
        $page = max(1, (int) get_param('p', 1));
        $total = $this->reviews->countFiltered($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);

        $this->view('admin.reviews', [
            'pageTitle'   => 'Moderate reviews — ExploreNepal',
            'filters'     => $filters,
            'reviews'     => $this->reviews->paginate($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
        ]);
    }

    /** POST: publish / hide / mark pending. */
    public function reviewStatus(): void
    {
        $this->guard();
        $this->requirePost('admin-reviews');
        Csrf::validateOrFail('admin-reviews');

        $id = (int) post_param('id', 0);
        $status = (string) post_param('status', 'published');

        if ($this->reviews->find($id) === null) {
            Flash::error('Review not found.');
            $this->redirectTo(page_url('admin-reviews'));
        }

        $this->reviews->setStatus($id, $status);
        Flash::success('Review status updated.');
        $this->redirectTo(page_url('admin-reviews'));
    }

    /** POST: permanently delete a review. */
    public function reviewDelete(): void
    {
        $this->guard();
        $this->requirePost('admin-reviews');
        Csrf::validateOrFail('admin-reviews');

        $id = (int) post_param('id', 0);
        if ($this->reviews->find($id) === null) {
            Flash::error('Review not found.');
            $this->redirectTo(page_url('admin-reviews'));
        }

        $this->reviews->deleteReview($id);
        Flash::info('Review deleted.');
        $this->redirectTo(page_url('admin-reviews'));
    }

    // -----------------------------------------------------------------------
    // Routes
    // -----------------------------------------------------------------------

    public function routes(): void
    {
        $this->guard();
        $page = max(1, (int) get_param('p', 1));
        $total = $this->routes->countAll();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);

        $this->view('admin.routes', [
            'pageTitle'   => 'Saved routes — ExploreNepal',
            'routes'      => $this->routes->paginate(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
        ]);
    }

    /** POST: delete any saved route. */
    public function routeDelete(): void
    {
        $this->guard();
        $this->requirePost('admin-routes');
        Csrf::validateOrFail('admin-routes');

        $id = (int) post_param('id', 0);
        if ($id > 0 && $this->routes->find($id) !== null) {
            $this->routes->deleteRoute($id);
            Flash::info('Route deleted.');
        } else {
            Flash::error('Route not found.');
        }
        $this->redirectTo(page_url('admin-routes'));
    }

    /** Abort non-POST requests to state-changing admin actions. */
    private function requirePost(string $fallbackPage): void
    {
        if (!is_post()) {
            Flash::error('That action must be submitted from the admin interface.');
            $this->redirectTo(page_url($fallbackPage));
        }
    }
}
