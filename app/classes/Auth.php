<?php
/**
 * Auth - authentication state for the current request.
 */

declare(strict_types=1);

class Auth
{
    private const SESSION_KEY = 'user_id';

    private User $users;

    public function __construct(?User $users = null)
    {
        $this->users = $users ?? new User();
    }

    /** Is somebody signed in? */
    public function check(): bool
    {
        return isset($_SESSION[self::SESSION_KEY]);
    }

    /** Id of the signed-in user, or null. */
    public function id(): ?int
    {
        return isset($_SESSION[self::SESSION_KEY]) ? (int) $_SESSION[self::SESSION_KEY] : null;
    }

    /** The full user row of the signed-in user (cached per request). */
    public function user(): ?array
    {
        static $cached = null;
        static $cachedId = null;

        $id = $this->id();
        if ($id === null) {
            return null;
        }
        if ($cachedId === $id && $cached !== null) {
            return $cached;
        }
        $cached = $this->users->find($id);
        $cachedId = $id;
        return $cached;
    }

    public function isAdmin(): bool
    {
        $user = $this->user();
        return $user !== null && $this->users->isAdmin($user);
    }

    /** Sign a user in (regenerates the session id to prevent fixation). */
    public function login(array $user): void
    {
        Session::regenerate();
        $_SESSION[self::SESSION_KEY] = (int) $user['id'];
    }

    public function logout(): void
    {
        Session::destroy();
        // Restart a clean session so flash messages still work after logout.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /** Require a signed-in user or redirect to the login page. */
    public function requireLogin(): array
    {
        $user = $this->user();
        if ($user === null) {
            Flash::error('Please sign in to continue.');
            Flash::put('_intended', current_url());
            redirect(page_url('login'));
        }
        return $user;
    }

    /**
     * Require administrator rights - enforced on the server, not just by
     * hiding links in the UI.
     */
    public function requireAdmin(): array
    {
        $user = $this->requireLogin();
        if (!$this->users->isAdmin($user)) {
            http_response_code(403);
            Flash::error('You do not have permission to access the admin area.');
            redirect(page_url('home'));
        }
        return $user;
    }
}
