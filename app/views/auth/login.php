<?php

/**
 * Login page (email OR username).
 *
 * @var array $errors, $old
 */
View::partial('layout.header');
?>

<div class="auth-page">
    <div class="auth-container">
        <div class="auth-brand">
            <a class="brand" href="<?= e(page_url('home')) ?>">
                <span class="brand-text" style="color:white; font-size:2.5rem;">Explore<span>Nepal</span></span>
            </a>
        </div>

        <div class="auth-card">
            <div class="auth-tabs">
                <a href="<?= e(page_url('login')) ?>" class="auth-tab is-active">Login</a>
                <a href="<?= e(page_url('register')) ?>" class="auth-tab">Register</a>
            </div>

            <form action="<?= e(page_url('login')) ?>" method="post" novalidate>
                <?= Csrf::field() ?>

                <div class="form-group <?= isset($errors['login']) ? 'has-error' : '' ?>">
                    <label for="login">
                        <svg style="width:16px; height:16px; margin-right:5px; vertical-align:middle;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Email or Username
                    </label>
                    <input id="login" type="text" name="login" required autofocus
                        value="<?= e($old['login'] ?? '') ?>" autocomplete="username"
                        placeholder="Enter your email or username">
                    <?php if (isset($errors['login'])): ?><span class="field-error"><?= e($errors['login']) ?></span><?php endif; ?>
                </div>

                <div class="form-group <?= isset($errors['password']) ? 'has-error' : '' ?>">
                    <label for="password">
                        <svg style="width:16px; height:16px; margin-right:5px; vertical-align:middle;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        Password
                    </label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                        placeholder="Enter your password">
                    <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                    <label class="checkbox-line" style="margin:0;">
                        <input type="checkbox" name="remember">
                        <span style="font-size:0.9rem; color:var(--ink-700);">Remember me</span>
                    </label>
                    <a href="#" style="font-size:0.9rem; color:var(--blue-600); font-weight:600;">Forgot password?</a>
                </div>

                <button class="btn btn-primary btn-block" type="submit">Login</button>

                <div class="social-auth">
                    <button type="button" class="btn-social">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.48 10.92v3.28h7.84c-.24 1.84-.908 3.152-1.928 4.176-1.02 1.024-2.424 1.808-4.812 1.808-3.704 0-6.848-2.984-6.848-6.688s3.144-6.688 6.848-6.688c2.112 0 3.752.84 4.856 1.896l2.328-2.328C18.472 1.544 15.896 0 12.48 0 6.136 0 1.056 5.08 1.056 11.424s5.08 11.424 11.424 11.424c3.416 0 6.016-1.128 7.944-3.136 2.016-2.016 2.656-4.848 2.656-7.16 0-.68-.048-1.32-.144-1.932H12.48z" />
                        </svg>
                        Continue with Google
                    </button>
                    <button type="button" class="btn-social">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                        </svg>
                        Continue with Facebook
                    </button>
                </div>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="<?= e(page_url('register')) ?>">Register</a>
            </div>
        </div>
    </div>
</div>

<?php View::partial('layout.footer'); ?>