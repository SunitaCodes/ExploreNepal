<?php

/**
 * Registration page: name, email, username, password, password confirmation.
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
                <a href="<?= e(page_url('login')) ?>" class="auth-tab">Login</a>
                <a href="<?= e(page_url('register')) ?>" class="auth-tab is-active">Register</a>
            </div>

            <form action="<?= e(page_url('register')) ?>" method="post" novalidate>
                <?= Csrf::field() ?>

                <div class="form-group <?= isset($errors['name']) ? 'has-error' : '' ?>">
                    <label for="name">Full Name</label>
                    <input id="name" type="text" name="name" required autofocus
                        value="<?= e($old['name'] ?? '') ?>" placeholder="Enter your full name">
                    <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
                </div>

                <div class="form-group <?= isset($errors['email']) ? 'has-error' : '' ?>">
                    <label for="email">Email Address</label>
                    <input id="email" type="email" name="email" required
                        value="<?= e($old['email'] ?? '') ?>" placeholder="Enter your email">
                    <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
                </div>

                <div class="form-group <?= isset($errors['username']) ? 'has-error' : '' ?>">
                    <label for="username">Username</label>
                    <input id="username" type="text" name="username" required
                        value="<?= e($old['username'] ?? '') ?>" placeholder="Choose a username">
                    <?php if (isset($errors['username'])): ?><span class="field-error"><?= e($errors['username']) ?></span><?php endif; ?>
                </div>

                <div class="form-group <?= isset($errors['password']) ? 'has-error' : '' ?>">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required
                        placeholder="Create a password">
                    <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
                </div>

                <div class="form-group <?= isset($errors['password_confirm']) ? 'has-error' : '' ?>">
                    <label for="password_confirm">Confirm Password</label>
                    <input id="password_confirm" type="password" name="password_confirm" required
                        placeholder="Confirm your password">
                    <?php if (isset($errors['password_confirm'])): ?><span class="field-error"><?= e($errors['password_confirm']) ?></span><?php endif; ?>
                </div>

                <button class="btn btn-primary btn-block" type="submit">Create Account</button>

                <div class="social-auth">
                    <button type="button" class="btn-social">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.48 10.92v3.28h7.84c-.24 1.84-.908 3.152-1.928 4.176-1.02 1.024-2.424 1.808-4.812 1.808-3.704 0-6.848-2.984-6.848-6.688s3.144-6.688 6.848-6.688c2.112 0 3.752.84 4.856 1.896l2.328-2.328C18.472 1.544 15.896 0 12.48 0 6.136 0 1.056 5.08 1.056 11.424s5.08 11.424 11.424 11.424c3.416 0 6.016-1.128 7.944-3.136 2.016-2.016 2.656-4.848 2.656-7.16 0-.68-.048-1.32-.144-1.932H12.48z" />
                        </svg>
                        Sign up with Google
                    </button>
                </div>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="<?= e(page_url('login')) ?>">Login</a>
            </div>
        </div>
    </div>
</div>

<?php View::partial('layout.footer'); ?>