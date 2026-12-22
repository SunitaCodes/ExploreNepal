<?php
/**
 * RouteController - route planning page and saved routes.
 *
 * Planning uses the offline estimator in the Route class (haversine distance
 * with a road factor). No external routing API is called, so the result is
 * always presented as an estimate.
 */

declare(strict_types=1);

class RouteController extends Controller
{
    public function index(): void
    {
        $this->render(null, [
            'start' => (string) get_param('start', ''),
            'end'   => (string) get_param('end', ''),
            'stops' => [],
        ]);
        return;
    }

    /** POST: calculate an ordered route from the submitted form. */
    public function plan(): void
    {
        Csrf::validateOrFail('routes');

        $start = (string) post_param('start');
        $end   = (string) post_param('end');
        $stops = $this->cleanStops($_POST['stops'] ?? []);

        $validator = (new Validator($_POST))
            ->required('start', 'Starting point')
            ->required('end', 'Destination')
            ->max('start', 150, 'Starting point')
            ->max('end', 150, 'Destination');

        if ($validator->fails()) {
            Flash::error($validator->firstError());
            $this->render(null, ['start' => $start, 'end' => $end, 'stops' => $stops]);
            return;
        }

        $plan = Route::plan($start, $end, $stops);
        $this->render($plan, ['start' => $start, 'end' => $end, 'stops' => $stops]);
    }

    /** POST: save a planned route for the signed-in user. */
    public function save(): void
    {
        $user = $this->auth->requireLogin();
        Csrf::validateOrFail('routes');

        $name  = (string) post_param('name');
        $start = (string) post_param('start');
        $end   = (string) post_param('end');
        $notes = (string) post_param('notes');
        $stops = $this->cleanStops($_POST['stops'] ?? []);

        $validator = (new Validator($_POST))
            ->required('name', 'Route name')->max('name', 150, 'Route name')
            ->required('start', 'Starting point')
            ->required('end', 'Destination')
            ->max('notes', 1000, 'Notes');

        if ($validator->fails()) {
            Flash::error($validator->firstError());
            $this->redirectTo(page_url('routes'));
        }

        // Recompute server-side so the stored numbers always match the input.
        $plan = Route::plan($start, $end, $stops);

        $this->routes->save(
            (int) $user['id'],
            $name,
            $start,
            $end,
            $stops,
            (float) $plan['total_distance_km'],
            (string) $plan['total_time'],
            (float) $plan['estimated_cost'],
            $notes
        );

        Flash::success('Route "' . $name . '" has been saved to your account.');
        $this->redirectTo(page_url('routes'));
    }

    /** POST: delete one of the signed-in user's saved routes. */
    public function delete(): void
    {
        $user = $this->auth->requireLogin();
        Csrf::validateOrFail('routes');

        $routeId = (int) post_param('route_id', 0);
        $route = $routeId > 0 ? $this->routes->find($routeId) : null;

        if ($route === null || (int) $route['user_id'] !== (int) $user['id']) {
            Flash::error('You can only delete your own saved routes.');
            $this->redirectTo(page_url('routes'));
        }

        $this->routes->deleteRoute($routeId);
        Flash::info('Route deleted.');
        $this->redirectTo(page_url('routes'));
    }

    /** Normalise the submitted stops array (trim, drop blanks, cap at 6). */
    private function cleanStops(mixed $stops): array
    {
        if (!is_array($stops)) {
            return [];
        }
        $clean = [];
        foreach ($stops as $stop) {
            $stop = trim((string) $stop);
            if ($stop !== '') {
                $clean[] = mb_substr($stop, 0, 150);
            }
        }
        return array_slice($clean, 0, 6);
    }

    /** Shared renderer for index / plan. */
    private function render(?array $plan, array $form): void
    {
        $user = $this->auth->user();

        $this->view('routes', [
            'pageTitle'       => 'Route planner — ExploreNepal',
            'metaDescription' => 'Plan an ordered travel route in Nepal with estimated distance, travel time and cost.',
            'plan'            => $plan,
            'form'            => $form,
            'knownPlaces'     => Route::knownPlaces(),
            'savedRoutes'     => $user !== null ? $this->routes->forUser((int) $user['id']) : [],
        ]);
    }
}
