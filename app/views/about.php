<?php
/**
 * About page.
 *
 * @var array $stats
 */
View::partial('layout.header');
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(page_url('home')) ?>">Home</a><span>/</span><span aria-current="page">About</span>
        </nav>
        <h1>About ExploreNepal</h1>
        <p>A Nepal tourism guide with a working hybrid recommendation engine — built as a sixth-semester academic project.</p>
    </div>
</section>

<section class="section about-services" aria-labelledby="about-services-title">
    <div class="container">
        <div class="about-services-heading">
            <p class="section-eyebrow">Experience Nepal</p>
            <h2 id="about-services-title">Discover more of ExploreNepal</h2>
            <p>Thoughtful travel ideas that help you see Nepal by mountain trail, heritage, nature and a plan made for you.</p>
        </div>

        <div class="about-service-grid">
            <article class="about-service-card">
                <div class="about-service-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M2.5 19.5 9 7l2.5 5 2-3 8 10.5h-19Z"/><path d="m8.8 7.4 2.2 4.6 2-3"/></svg>
                </div>
                <h3>Trekking</h3>
                <p>Explore Himalayan trails, villages and unforgettable mountain views.</p>
            </article>

            <article class="about-service-card">
                <div class="about-service-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M4 20h16M6 20V9l6-5 6 5v11M9 20v-6h6v6M4 9h16"/></svg>
                </div>
                <h3>Culture</h3>
                <p>Discover living traditions, sacred places and historic towns.</p>
            </article>

            <article class="about-service-card">
                <div class="about-service-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 21c-4.5-3-7-6.7-7-11a7 7 0 0 1 14 0c0 4.3-2.5 8-7 11Z"/><path d="M12 10v11"/><path d="M12 15c-3 0-5-2-5-5 3 0 5 2 5 5Zm0 0c3 0 5-2 5-5-3 0-5 2-5 5Z"/></svg>
                </div>
                <h3>Nature</h3>
                <p>Find serene lakes, national parks and landscapes rich in wildlife.</p>
            </article>

            <article class="about-service-card">
                <div class="about-service-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M7 3h10v18l-5-3-5 3V3Z"/><path d="m9 8 2 2 4-4"/></svg>
                </div>
                <h3>Travel Planning</h3>
                <p>Build routes and personalised trips around the experiences you love.</p>
            </article>
        </div>
    </div>
</section>

<section class="section">
    <div class="container about-grid">
        <div class="prose">
            <h2>What this project is</h2>
            <ul>
                <li><strong>What it is:</strong> ExploreNepal is a simple, database-driven travel website focused on Nepal.</li>
                <li><strong>What it offers:</strong> Destination search, travel guides, reviews, route planning and personalised recommendations.</li>
                <li><strong>Our goal:</strong> Help travellers discover Nepal and plan memorable, well-informed trips.</li>
            </ul>

        </div>

        <aside class="about-side">
            <div class="side-card">
                <h3>Try it out</h3>
                <p class="muted small">Sign in with a demo account to see favourites, reviews, saved routes and personalised recommendations.</p>
                <a class="btn btn-primary btn-block" href="<?= e(page_url('login')) ?>">Sign in</a>
                <a class="btn btn-outline btn-block" href="<?= e(page_url('recommendations')) ?>">View recommendations</a>
            </div>
        </aside>
    </div>
</section>

<?php View::partial('layout.footer'); ?>
