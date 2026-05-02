<div class="auth-container">
    <div class="auth-box">
        <h2><?php echo htmlspecialchars(t('auth.login.title')); ?></h2>
        <p class="auth-subtitle"><?php echo htmlspecialchars(t('auth.login.subtitle')); ?></p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- OAuth Login -->
        <div class="oauth-buttons">
            <a href="<?php echo htmlspecialchars($github_auth_url ?? url('auth/github/login.php')); ?>" class="btn btn-github">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
                </svg>
                <?php echo htmlspecialchars(t('auth.login.github')); ?>
            </a>
            <a href="<?php echo htmlspecialchars($google_auth_url ?? url('auth/google/login.php')); ?>" class="btn btn-google">
                <svg width="20" height="20" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                <?php echo htmlspecialchars(t('auth.login.google')); ?>
            </a>
            <a href="<?php echo htmlspecialchars($lark_auth_url ?? url('auth/lark/login.php')); ?>" class="btn btn-lark" style="background-color: #00D6B9; color: white;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                </svg>
                <?php echo htmlspecialchars(t('auth.login.lark') ?? '使用 飞书 登录'); ?>
            </a>
        </div>

        <div class="divider">
            <span><?php echo htmlspecialchars(t('auth.login.or')); ?></span>
        </div>

        <!-- Email Login Form -->
        <form method="POST" class="auth-form" id="loginForm">
            <div class="form-group">
                <label for="email"><?php echo htmlspecialchars(t('auth.login.email_label')); ?></label>
                <input type="email" id="email" name="email" required
                       placeholder="<?php echo htmlspecialchars(t('auth.login.email_placeholder')); ?>">
            </div>

            <!-- Password Input (shown when user has password or chooses password mode) -->
            <div class="form-group" id="passwordGroup" style="display: none;">
                <label for="password"><?php echo htmlspecialchars(t('auth.login.password_label')); ?></label>
                <input type="password" id="password" name="password"
                       placeholder="<?php echo htmlspecialchars(t('auth.login.password_placeholder')); ?>">
                <a href="#" id="switchToCodeLink" class="switch-link">
                    <?php echo t('auth.login.use_code_login') ?? '使用验证码登录'; ?>
                </a>
            </div>

            <!-- Verification Code Input (shown when user has no password or chooses code mode) -->
            <div class="form-group" id="codeGroup" style="display: none;">
                <label for="verificationCode"><?php echo t('auth.login.code_label') ?? '验证码'; ?></label>
                <div class="code-input-group">
                    <input type="text" id="verificationCode" name="verificationCode"
                           maxlength="6" placeholder="<?php echo t('auth.login.code_placeholder') ?? '请输入6位验证码'; ?>"
                           pattern="\d{6}" style="flex: 1;">
                    <button type="button" id="sendCodeBtn" class="btn-send-code">
                        <?php echo t('auth.login.send_code') ?? '发送验证码'; ?>
                    </button>
                </div>
                <div id="codeTimer" style="display: none;">
                    <?php echo t('auth.login.code_sent') ?? '验证码已发送'; ?>，<span id="countdown">60</span><?php echo t('auth.login.seconds_resend') ?? '秒后可重新发送'; ?>
                </div>
                <a href="#" id="switchToPasswordLink" class="switch-link" style="display: none;">
                    <?php echo t('auth.login.use_password_login') ?? '使用密码登录'; ?>
                </a>
            </div>

            <div class="form-options" id="formOptions" style="display: none;">
                <label class="checkbox">
                    <input type="checkbox" name="remember">
                    <?php echo htmlspecialchars(t('auth.login.remember_me')); ?>
                </label>
                <a href="<?php echo url('forgot-password.php'); ?>" class="forgot-link" id="forgotPasswordLink">
                    <?php echo htmlspecialchars(t('auth.login.forgot_password')); ?>
                </a>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="submitBtn" style="display: none;">
                <?php echo htmlspecialchars(t('auth.login.submit')); ?>
            </button>
        </form>

        <!-- Loading Overlay -->
        <div id="loadingOverlay" style="display: none;">
            <div class="loading-spinner"></div>
            <p id="loadingText"><?php echo t('auth.login.loading') ?? '加载中...'; ?></p>
        </div>

        <!-- Alert Messages -->
        <div id="alertContainer"></div>

        <div class="auth-footer">
            <p><?php echo htmlspecialchars(t('auth.login.no_account')); ?>
                <a href="<?php echo url('register.php'); ?>"><?php echo htmlspecialchars(t('auth.login.register_link')); ?></a>
            </p>
        </div>
    </div>
</div>

<style>
.auth-container {
    min-height: calc(100vh - 400px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
}

.auth-box {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    padding: 40px;
    max-width: 450px;
    width: 100%;
}

.auth-box h2 {
    text-align: center;
    margin-bottom: 10px;
    color: #333;
}

.auth-subtitle {
    text-align: center;
    color: #666;
    margin-bottom: 30px;
}

.oauth-buttons {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 30px;
}

.btn-github, .btn-google, .btn-lark {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s;
}

.btn-github {
    background-color: #333;
    color: white;
}

.btn-github:hover {
    background-color: #24292e;
    transform: translateY(-2px);
}

.btn-google {
    background-color: white;
    color: #333;
    border: 1px solid #ddd;
}

.btn-google:hover {
    background-color: #f8f9fa;
    transform: translateY(-2px);
}

.btn-lark {
    background-color: #00D6B9;
    color: white;
    transition: all 0.3s;
}

.btn-lark:hover {
    background-color: #00c5b0;
    transform: translateY(-2px);
}

.divider {
    display: flex;
    align-items: center;
    text-align: center;
    margin: 30px 0;
}

.divider::before,
.divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #ddd;
}

.divider span {
    padding: 0 15px;
    color: #999;
    font-size: 0.9rem;
}

.auth-form .form-group {
    margin-bottom: 20px;
}

.auth-form label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}

.auth-form input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.auth-form input:focus {
    outline: none;
    border-color: var(--primary-color);
}

.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.checkbox input {
    margin-right: 8px;
}

.forgot-link {
    color: var(--primary-color);
    text-decoration: none;
}

.forgot-link:hover {
    text-decoration: underline;
}

.btn-block {
    width: 100%;
}

.auth-footer {
    text-align: center;
    margin-top: 20px;
    color: #666;
}

.auth-footer a {
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 600;
}

.auth-footer a:hover {
    text-decoration: underline;
}

/* Verification Code Input Styles */
.code-input-group {
    display: flex;
    gap: 10px;
    align-items: center;
}

#verificationCode {
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

#verificationCode:focus {
    outline: none;
    border-color: var(--primary-color);
}

.btn-send-code {
    padding: 12px 20px;
    background-color: #00D6B9;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.95rem;
    white-space: nowrap;
    transition: background-color 0.3s;
}

.btn-send-code:hover:not(:disabled) {
    background-color: #00c5b0;
}

.btn-send-code:disabled {
    background-color: #ccc;
    cursor: not-allowed;
    opacity: 0.6;
}

#codeTimer {
    font-size: 0.85rem;
    color: #666;
    margin-top: 8px;
}

.switch-link {
    display: block;
    margin-top: 10px;
    font-size: 0.9rem;
    color: var(--primary-color);
    text-decoration: none;
    cursor: pointer;
}

.switch-link:hover {
    text-decoration: underline;
}

/* Loading Overlay */
#loadingOverlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.9);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.loading-spinner {
    width: 50px;
    height: 50px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #00D6B9;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

#loadingText {
    margin-top: 15px;
    color: #333;
    font-size: 1rem;
}

/* Alert Messages */
#alertContainer {
    margin-top: 20px;
}

.alert {
    padding: 12px 15px;
    border-radius: 5px;
    margin-bottom: 10px;
    font-size: 0.95rem;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-warning {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.alert-info {
    background-color: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

/* Disable form during loading */
.auth-form.form-disabled {
    opacity: 0.5;
    pointer-events: none;
}
</style>

<script>
(function() {
    'use strict';

    // State
    let currentLoginMode = null; // 'password' or 'code'
    let countdownInterval = null;
    let isSubmitting = false;

    // DOM Elements
    const emailInput = document.getElementById('email');
    const passwordGroup = document.getElementById('passwordGroup');
    const passwordInput = document.getElementById('password');
    const codeGroup = document.getElementById('codeGroup');
    const verificationCodeInput = document.getElementById('verificationCode');
    const sendCodeBtn = document.getElementById('sendCodeBtn');
    const codeTimer = document.getElementById('codeTimer');
    const countdownSpan = document.getElementById('countdown');
    const switchToCodeLink = document.getElementById('switchToCodeLink');
    const switchToPasswordLink = document.getElementById('switchToPasswordLink');
    const formOptions = document.getElementById('formOptions');
    const forgotPasswordLink = document.getElementById('forgotPasswordLink');
    const submitBtn = document.getElementById('submitBtn');
    const loginForm = document.getElementById('loginForm');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const loadingText = document.getElementById('loadingText');
    const alertContainer = document.getElementById('alertContainer');

    // Translations
    const t = {
        sending: '<?php echo t('auth.login.sending') ?? '发送中...'; ?>',
        loggingIn: '<?php echo t('auth.login.logging_in') ?? '登录中...'; ?>',
        checking: '<?php echo t('auth.login.checking') ?? '检查中...'; ?>',
        codeSent: '<?php echo t('auth.login.code_sent') ?? '验证码已发送'; ?>',
        loginSuccess: '<?php echo t('auth.login.success') ?? '登录成功'; ?>',
        invalidEmail: '<?php echo t('auth.login.invalid_email') ?? '请输入有效的邮箱地址'; ?>',
        sendFailed: '<?php echo t('auth.login.send_failed') ?? '发送失败，请稍后重试'; ?>',
        loginFailed: '<?php echo t('auth.login.failed') ?? '登录失败，请重试'; ?>',
        networkError: '<?php echo t('auth.login.network_error') ?? '网络错误，请检查您的网络连接'; ?>',
        enterCode: '<?php echo t('auth.login.enter_code') ?? '请输入验证码'; ?>',
        codeInvalid: '<?php echo t('auth.login.code_invalid') ?? '验证码必须是6位数字'; ?>',
        enterPassword: '<?php echo t('auth.login.enter_password') ?? '请输入密码'; ?>'
    };

    // Utility Functions
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function showAlert(message, type = 'info') {
        alertContainer.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => {
            alertContainer.innerHTML = '';
        }, 5000);
    }

    function showLoading(text = t.checking) {
        loadingText.textContent = text;
        loadingOverlay.style.display = 'flex';
        loginForm.classList.add('form-disabled');
    }

    function hideLoading() {
        loadingOverlay.style.display = 'none';
        loginForm.classList.remove('form-disabled');
    }

    function setLoginMode(mode) {
        currentLoginMode = mode;

        if (mode === 'password') {
            passwordGroup.style.display = 'block';
            codeGroup.style.display = 'none';
            formOptions.style.display = 'flex';
            submitBtn.style.display = 'block';

            if (passwordInput) {
                passwordInput.required = true;
            }
            if (verificationCodeInput) {
                verificationCodeInput.required = false;
            }
        } else if (mode === 'code') {
            passwordGroup.style.display = 'none';
            codeGroup.style.display = 'block';
            formOptions.style.display = 'flex';
            forgotPasswordLink.style.display = 'none';
            submitBtn.style.display = 'block';

            if (passwordInput) {
                passwordInput.required = false;
            }
            if (verificationCodeInput) {
                verificationCodeInput.required = true;
            }
        }
    }

    function showCountdown(seconds) {
        let remaining = seconds;
        sendCodeBtn.disabled = true;
        codeTimer.style.display = 'block';
        countdownSpan.textContent = remaining;

        countdownInterval = setInterval(function() {
            remaining--;
            countdownSpan.textContent = remaining;

            if (remaining <= 0) {
                clearInterval(countdownInterval);
                sendCodeBtn.disabled = false;
                codeTimer.style.display = 'none';
                sendCodeBtn.textContent = '<?php echo t('auth.login.resend_code') ?? '重新发送'; ?>';
            }
        }, 1000);
    }

    // Email Input Blur Event - Check Login Mode
    emailInput.addEventListener('blur', async function() {
        const email = this.value.trim();

        // Don't check if email is empty or invalid
        if (!email || !isValidEmail(email)) {
            return;
        }

        // Skip check if user already selected a mode manually
        if (currentLoginMode) {
            return;
        }

        try {
            showLoading(t.checking);

            const response = await fetch('/api/check_email_has_password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email })
            });

            const data = await response.json();

            hideLoading();

            if (data.success) {
                if (data.has_password) {
                    // User has password, show password login
                    setLoginMode('password');
                    switchToCodeLink.style.display = 'block';
                    switchToPasswordLink.style.display = 'none';
                } else {
                    // User has no password, show code login
                    setLoginMode('code');
                    switchToCodeLink.style.display = 'none';
                    switchToPasswordLink.style.display = 'block';
                }
            } else {
                // On error, default to code login for new users
                setLoginMode('code');
            }
        } catch (error) {
            console.error('Error checking email:', error);
            hideLoading();
            // On network error, default to password login
            setLoginMode('password');
        }
    });

    // Send Verification Code Button
    sendCodeBtn.addEventListener('click', async function() {
        const email = emailInput.value.trim();

        if (!email || !isValidEmail(email)) {
            showAlert(t.invalidEmail, 'danger');
            return;
        }

        if (isSubmitting) {
            return;
        }

        isSubmitting = true;
        sendCodeBtn.disabled = true;
        sendCodeBtn.textContent = t.sending;

        try {
            const response = await fetch('/api/send_verification_code.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email })
            });

            const data = await response.json();

            if (data.success) {
                showAlert(t.codeSent + (data.debug_code ? ' (调试: ' + data.debug_code + ')' : ''), 'success');
                showCountdown(60);
                verificationCodeInput.focus();
            } else {
                let errorMessage = data.message || t.sendFailed;

                // Translate error codes
                if (data.error === 'error_rate_limit') {
                    errorMessage = data.message || t.sendFailed;
                } else if (data.error === 'error_daily_limit') {
                    errorMessage = data.message || t.sendFailed;
                }

                showAlert(errorMessage, 'danger');
                sendCodeBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error sending code:', error);
            showAlert(t.networkError, 'danger');
            sendCodeBtn.disabled = false;
        } finally {
            isSubmitting = false;
            if (!countdownInterval) {
                sendCodeBtn.textContent = '<?php echo t('auth.login.send_code') ?? '发送验证码'; ?>';
            }
        }
    });

    // Switch to Code Login
    if (switchToCodeLink) {
        switchToCodeLink.addEventListener('click', function(e) {
            e.preventDefault();
            setLoginMode('code');
            switchToCodeLink.style.display = 'none';
            if (switchToPasswordLink) {
                switchToPasswordLink.style.display = 'block';
            }
        });
    }

    // Switch to Password Login
    if (switchToPasswordLink) {
        switchToPasswordLink.addEventListener('click', function(e) {
            e.preventDefault();
            setLoginMode('password');
            switchToPasswordLink.style.display = 'none';
            if (switchToCodeLink) {
                switchToCodeLink.style.display = 'block';
            }
        });
    }

    // Form Submit Handler
    loginForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const email = emailInput.value.trim();

        if (!email || !isValidEmail(email)) {
            showAlert(t.invalidEmail, 'danger');
            return;
        }

        if (currentLoginMode === 'code') {
            // Verification code login
            const code = verificationCodeInput.value.trim();

            if (!code || !/^\d{6}$/.test(code)) {
                showAlert(t.codeInvalid, 'danger');
                return;
            }

            if (isSubmitting) {
                return;
            }

            isSubmitting = true;
            showLoading(t.loggingIn);

            try {
                const response = await fetch('/api/verify_code_login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ email, code })
                });

                const data = await response.json();

                if (data.success) {
                    showAlert(t.loginSuccess, 'success');
                    // Redirect after successful login
                    setTimeout(() => {
                        window.location.href = data.redirect || '/';
                    }, 500);
                } else {
                    showAlert(data.message || t.loginFailed, 'danger');
                }
            } catch (error) {
                console.error('Error logging in:', error);
                showAlert(t.networkError, 'danger');
            } finally {
                hideLoading();
                isSubmitting = false;
            }
        } else {
            // Password login - submit form normally
            if (!passwordInput.value) {
                showAlert(t.enterPassword, 'danger');
                return;
            }

            // Allow normal form submission
            isSubmitting = true;
            showLoading(t.loggingIn);
            loginForm.submit();
        }
    });

    // Input validation for verification code (only numbers)
    if (verificationCodeInput) {
        verificationCodeInput.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
        });
    }

    // Focus email on load
    if (emailInput && !emailInput.value) {
        emailInput.focus();
    }
})();
</script>
