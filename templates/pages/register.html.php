<div class="auth-container">
    <div class="auth-box">
        <h2><?php echo htmlspecialchars(t('auth.register.title')); ?></h2>
        <p class="auth-subtitle"><?php echo htmlspecialchars(t('auth.register.subtitle')); ?></p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- OAuth Registration -->
        <div class="oauth-buttons">
            <a href="<?php echo htmlspecialchars($github_auth_url ?? url('auth/github/login.php')); ?>" class="btn btn-github">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
                </svg>
                <?php echo htmlspecialchars(t('auth.login.github') ?? '使用 GitHub 注册'); ?>
            </a>
            <a href="<?php echo htmlspecialchars($google_auth_url ?? url('auth/google/login.php')); ?>" class="btn btn-google">
                <svg width="20" height="20" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                <?php echo htmlspecialchars(t('auth.login.google') ?? '使用 Google 注册'); ?>
            </a>
        </div>

        <div class="divider">
            <span><?php echo htmlspecialchars(t('auth.login.or') ?? '或'); ?></span>
        </div>

        <!-- Email Registration Form -->
        <form method="POST" action="<?php echo htmlspecialchars(url('register.php')); ?>">
            <div class="form-group">
                <label for="name"><?php echo htmlspecialchars(t('auth.register.name') ?? '姓名'); ?></label>
                <input type="text" id="name" name="name" placeholder="<?php echo htmlspecialchars(t('auth.register.name_placeholder') ?? '请输入您的姓名'); ?>" required>
            </div>

            <div class="form-group">
                <label for="email"><?php echo htmlspecialchars(t('auth.register.email') ?? '邮箱'); ?></label>
                <input type="email" id="email" name="email" placeholder="<?php echo htmlspecialchars(t('auth.register.email_placeholder') ?? '请输入您的邮箱'); ?>" required>
            </div>

            <div class="form-group">
                <label for="password"><?php echo htmlspecialchars(t('auth.register.password') ?? '密码'); ?></label>
                <input type="password" id="password" name="password" placeholder="<?php echo htmlspecialchars(t('auth.register.password_placeholder') ?? '请输入密码（至少8位）'); ?>" required minlength="8">
            </div>

            <div class="form-group">
                <label for="confirm_password"><?php echo htmlspecialchars(t('auth.register.confirm_password') ?? '确认密码'); ?></label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="<?php echo htmlspecialchars(t('auth.register.confirm_password_placeholder') ?? '请再次输入密码'); ?>" required minlength="8">
            </div>

            <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars(t('auth.register.submit') ?? '注册'); ?></button>
        </form>

        <p class="auth-footer">
            <?php echo htmlspecialchars(t('auth.register.have_account') ?? '已有账户？'); ?>
            <a href="<?php echo htmlspecialchars(url('login.php')); ?>"><?php echo htmlspecialchars(t('auth.register.login') ?? '立即登录'); ?></a>
        </p>
    </div>
</div>
