<?php
/**
 * AuthController - registration, login and logout.
 */

declare(strict_types=1);

class AuthController extends Controller
{
    /** GET shows the form, POST processes it. */
    public function register(): void
    {
        if ($this->auth->check()) {
            $this->redirectTo(page_url('dashboard'));
        }

        if (is_post()) {
            Csrf::validateOrFail('register');

            $name     = (string) post_param('name');
            $email    = strtolower((string) post_param('email'));
            $username = strtolower((string) post_param('username'));
            $password = (string) ($_POST['password'] ?? '');
            $confirm  = (string) ($_POST['password_confirm'] ?? '');

            $validator = (new Validator($_POST))
                ->required('name', 'Full name')->max('name', 120, 'Full name')
                ->required('email', 'Email')->email('email')
                ->required('username', 'Username')
                ->regex('username', '/^[a-zA-Z0-9_]{3,30}$/', 'Username must be 3-30 characters (letters, numbers or underscore).')
                ->required('password', 'Password')->min('password', 8, 'Password')->strongPassword('password')
                ->required('password_confirm', 'Password confirmation')->matches('password_confirm', 'password', 'Passwords');

            if ($validator->fails()) {
                Flash::error($validator->firstError());
                Flash::rememberInput($_POST);
                $this->view('auth.register', [
                    'pageTitle' => 'Create your account',
                    'errors'    => $validator->errors(),
                    'old'       => $_POST,
                ]);
                return;
            }

            try {
                $userId = $this->users->create($name, $email, $username, $password);
            } catch (InvalidArgumentException $e) {
                Flash::error($e->getMessage());
                Flash::rememberInput($_POST);
                $this->view('auth.register', [
                    'pageTitle' => 'Create your account',
                    'errors'    => ['email' => $e->getMessage()],
                    'old'       => $_POST,
                ]);
                return;
            }

            // Save an empty preference row so the dashboard works immediately.
            $this->preferences->save($userId, [], 'medium', 5, []);

            $user = $this->users->find($userId);
            $this->auth->login($user);

            Flash::success('Welcome to ExploreNepal, ' . $name . '! Your account has been created.');
            $this->redirectTo(page_url('dashboard'));
        }

        $this->view('auth.register', [
            'pageTitle' => 'Create your account',
            'errors'    => [],
            'old'       => Flash::oldInput(),
        ]);
    }

    public function login(): void
    {
        if ($this->auth->check()) {
            $this->redirectTo(page_url('dashboard'));
        }

        if (is_post()) {
            Csrf::validateOrFail('login');

            $login    = (string) post_param('login');
            $password = (string) ($_POST['password'] ?? '');

            $validator = new Validator($_POST);
            $validator->required('login', 'Email or username')->required('password', 'Password');

            if ($validator->fails()) {
                Flash::error($validator->firstError());
                $this->view('auth.login', [
                    'pageTitle' => 'Sign in',
                    'errors'    => $validator->errors(),
                    'old'       => $_POST,
                ]);
                return;
            }

            $user = $this->users->attempt($login, $password);
            if ($user === null) {
                // Deliberately vague message so we do not reveal which part failed.
                Flash::error('Those credentials do not match our records.');
                $this->view('auth.login', [
                    'pageTitle' => 'Sign in',
                    'errors'    => ['login' => 'Invalid email/username or password.'],
                    'old'       => ['login' => $login],
                ]);
                return;
            }

            $this->auth->login($user);
            Flash::success('Welcome back, ' . $user['name'] . '!');

            if ($this->users->isAdmin($user)) {
                $this->redirectTo(page_url('admin'));
            }
            $this->redirectTo(page_url('dashboard'));
        }

        $this->view('auth.login', [
            'pageTitle' => 'Sign in',
            'errors'    => [],
            'old'       => [],
        ]);
    }

    public function logout(): void
    {
        if (is_post()) {
            Csrf::validateOrFail('home');
        }
        $this->auth->logout();
        Flash::info('You have been signed out.');
        $this->redirectTo(page_url('home'));
    }
}
