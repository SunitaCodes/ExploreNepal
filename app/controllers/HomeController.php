<?php

/**
 * HomeController - public landing page and the About page.
 */

declare(strict_types=1);

class HomeController extends Controller
{
    public function index(): void
    {
        $search = trim((string) get_param('q', ''));

        // A direct search from the hero section jumps to the listing page.
        if (is_post()) {
            Csrf::validateOrFail('home');
            $this->redirectTo(page_url('destinations', ['q' => post_param('q')]));
        }

        $this->view('home', [
            'pageTitle'       => 'ExploreNepal — Discover Nepal, the land of Himalayas',
            'metaDescription' => 'Discover Nepal: trekking, culture, wildlife, lakes and pilgrimage destinations with personalised travel recommendations.',
            'search'          => $search,
            'featured'        => $this->destinations->featured(6),
            'popular'         => $this->destinations->popular(6),
            'topRated'        => $this->destinations->topRated(3),
            'categories'      => $this->destinations->categories(),
            'regions'         => $this->destinations->regions(),
            'stats'           => $this->stats(),
            'testimonials'    => $this->reviews->latest(3),
        ]);
    }

    public function about(): void
    {
        $this->view('about', [
            'pageTitle'       => 'About ExploreNepal',
            'metaDescription' => 'About ExploreNepal — a Nepal tourism guide and hybrid recommendation project.',
            'stats'           => $this->stats(),
        ]);
    }

    /** Small counters shown on the home/about pages. */
    private function stats(): array
    {
        return [
            'destinations' => $this->destinations->count(),
            'reviews'      => $this->reviews->countAll(),
            'regions'      => count($this->destinations->regions()),
            'travellers'   => (new User($this->db))->count(),
        ];
    }
}
