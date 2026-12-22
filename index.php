<?php
/**
 * ===========================================================================
 *  ExploreNepal - single entry point
 * ===========================================================================
 *
 *  Open the site at:  http://localhost/explorenepal/
 *  (this resolves to index.php through the web server's directory index)
 *
 *  All links in the application are built with the helpers url() / page_url()
 *  so they keep working from the /explorenepal/ base path.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

$router = new Router();

// --- Public pages ----------------------------------------------------------
$router->get('home',          HomeController::class, 'index');
$router->get('about',         HomeController::class, 'about');

// --- Destinations ----------------------------------------------------------
$router->get('destinations',  DestinationController::class, 'index');
$router->get('destination',   DestinationController::class, 'show');
$router->post('favorite',     DestinationController::class, 'toggleFavorite');

// --- Recommendations -------------------------------------------------------
$router->get('recommendations', RecommendationController::class, 'index');

// --- Route planner ---------------------------------------------------------
$router->get('routes',        RouteController::class, 'index');
$router->post('route-plan',   RouteController::class, 'plan');
$router->post('route-save',   RouteController::class, 'save');
$router->post('route-delete', RouteController::class, 'delete');

// --- Authentication --------------------------------------------------------
$router->get('register',      AuthController::class, 'register');
$router->post('register',     AuthController::class, 'register');
$router->get('login',         AuthController::class, 'login');
$router->post('login',        AuthController::class, 'login');
$router->get('logout',        AuthController::class, 'logout');
$router->post('logout',       AuthController::class, 'logout');

// --- Signed-in user dashboard ---------------------------------------------
$router->get('dashboard',     DashboardController::class, 'index');
$router->post('preferences',  DashboardController::class, 'savePreferences');

// --- Reviews ---------------------------------------------------------------
$router->post('review-save',   ReviewController::class, 'save');
$router->post('review-delete', ReviewController::class, 'delete');

// --- Admin (server-side permission checks in AdminController::guard()) ------
$router->get('admin',                     AdminController::class, 'index');
$router->get('admin-users',               AdminController::class, 'users');
$router->get('admin-user-role',           AdminController::class, 'userRole');
$router->get('admin-user-status',         AdminController::class, 'userStatus');
$router->get('admin-user-delete',         AdminController::class, 'userDelete');
$router->get('admin-destinations',        AdminController::class, 'destinations');
$router->get('admin-destination-edit',    AdminController::class, 'destinationEdit');
$router->get('admin-destination-save',    AdminController::class, 'destinationSave');
$router->get('admin-destination-delete',  AdminController::class, 'destinationDelete');
$router->get('admin-reviews',             AdminController::class, 'reviews');
$router->get('admin-review-status',       AdminController::class, 'reviewStatus');
$router->get('admin-review-delete',       AdminController::class, 'reviewDelete');
$router->get('admin-routes',              AdminController::class, 'routes');
$router->get('admin-route-delete',        AdminController::class, 'routeDelete');

$router->dispatch();
