</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <span class="brand-text">Explore<span>Nepal</span></span>
            <p>Discover the Himalayas, cultural heritage, wildlife and adventure of Nepal — with personalised recommendations built on a hybrid content-based and collaborative filtering engine.</p>
        </div>

        <div class="footer-col">
            <h4>Explore</h4>
            <ul>
                <li><a href="<?= e(page_url('destinations')) ?>">All destinations</a></li>
                <li><a href="<?= e(page_url('recommendations')) ?>">Recommendations</a></li>
                <li><a href="<?= e(page_url('routes')) ?>">Route planner</a></li>
                <li><a href="<?= e(page_url('about')) ?>">About the project</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Account</h4>
            <ul>
                <li><a href="<?= e(page_url('register')) ?>">Create an account</a></li>
                <li><a href="<?= e(page_url('login')) ?>">Sign in</a></li>
                <li><a href="<?= e(page_url('dashboard')) ?>">My dashboard</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Popular regions</h4>
            <ul>
                <li><a href="<?= e(page_url('destinations', ['region' => 'Gandaki'])) ?>">Gandaki</a></li>
                <li><a href="<?= e(page_url('destinations', ['region' => 'Bagmati'])) ?>">Bagmati</a></li>
                <li><a href="<?= e(page_url('destinations', ['region' => 'Lumbini'])) ?>">Lumbini</a></li>
                <li><a href="<?= e(page_url('destinations', ['region' => 'Province 1'])) ?>">Province 1</a></li>
            </ul>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> ExploreNepal.</p>
    </div>
</footer>

<button type="button" class="back-to-top" id="backToTop" aria-label="Back to top">&uarr;</button>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
