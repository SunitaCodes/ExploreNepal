<?php
/**
 * Controller - base class for all page controllers.
 */

declare(strict_types=1);

abstract class Controller
{
    protected Auth $auth;
    protected User $users;
    protected Destination $destinations;
    protected Review $reviews;
    protected Favorite $favorites;
    protected Preference $preferences;
    protected Route $routes;
    protected Interaction $interactions;
    protected Recommendation $recommender;
    protected Database $db;

    public function __construct()
    {
        $this->db           = Database::getInstance();
        $this->users        = new User($this->db);
        $this->destinations = new Destination($this->db);
        $this->reviews      = new Review($this->db);
        $this->favorites    = new Favorite($this->db);
        $this->preferences  = new Preference($this->db);
        $this->routes       = new Route($this->db);
        $this->interactions = new Interaction($this->db);
        $this->auth         = new Auth($this->users);
        $this->recommender  = new Recommendation($this->db);
    }

    /** Render a page inside the layout. */
    protected function view(string $template, array $data = []): void
    {
        // Values every layout needs.
        $data += [
            'currentUser'  => $this->auth->user(),
            'isAdmin'      => $this->auth->isAdmin(),
            'currentPage'  => (string) ($_GET['page'] ?? 'home'),
            'flashMessages'=> Flash::pullAll(),
            'pageTitle'    => $data['pageTitle'] ?? app_config('app.name'),
            'metaDescription' => $data['metaDescription'] ?? 'Explore the best destinations, routes and travel recommendations in Nepal.',
        ];
        View::display($template, $data);
    }

    /** Redirect helper. */
    protected function redirectTo(string $target): void
    {
        redirect($target);
    }

    /** 404 for a missing record. */
    protected function notFound(string $message = 'The page you are looking for could not be found.'): void
    {
        http_response_code(404);
        $this->view('errors.404', ['pageTitle' => 'Not found', 'message' => $message]);
        exit;
    }
}
