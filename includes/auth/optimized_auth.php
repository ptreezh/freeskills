<?php
/**
 * Optimized Authentication Handler with Mock OAuth Support
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session_manager.php';
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/mock_oauth_config.php';

class OptimizedAuth {
    private $sessionManager;

    public function __construct() {
        $this->sessionManager = new SessionManager();
    }

    /**
     * Handle GitHub OAuth flow (with mock support)
     */
    public function handleGitHubCallback($code) {
        // Check if using mock OAuth (for testing)
        if (defined('MOCK_OAUTH_ENABLED') && MOCK_OAUTH_ENABLED) {
            $result = mockGitHubCallback($code);

            if ($result['success']) {
                $this->loginUser($result['user'], 'github');
                return [
                    'success' => true,
                    'message' => t('auth.login_success'),
                    'redirect' => '/'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => t('auth.login_failed')
                ];
            }
        }

        // Real GitHub OAuth flow (would require real credentials)
        return [
            'success' => false,
            'message' => t('auth.oauth_not_configured')
        ];
    }

    /**
     * Handle Google OAuth flow (with mock support)
     */
    public function handleGoogleCallback($code) {
        // Check if using mock OAuth (for testing)
        if (defined('MOCK_OAUTH_ENABLED') && MOCK_OAUTH_ENABLED) {
            $result = mockGoogleCallback($code);

            if ($result['success']) {
                $this->loginUser($result['user'], 'google');
                return [
                    'success' => true,
                    'message' => t('auth.login_success'),
                    'redirect' => '/'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => t('auth.login_failed')
                ];
            }
        }

        // Real Google OAuth flow (would require real credentials)
        return [
            'success' => false,
            'message' => t('auth.oauth_not_configured')
        ];
    }

    /**
     * Login user with OAuth data
     */
    private function loginUser($oauthUser, $provider) {
        $userId = $this->sessionManager->createUser([
            'oauth_provider' => $provider,
            'oauth_id' => $oauthUser['id'],
            'email' => $oauthUser['email'] ?? '',
            'name' => $oauthUser['name'] ?? '',
            'avatar' => $oauthUser['avatar_url'] ?? $oauthUser['picture'] ?? '',
            'username' => $oauthUser['login'] ?? $oauthUser['email']
        ]);

        $_SESSION['user_id'] = $userId;
        $_SESSION['logged_in'] = true;
        $_SESSION['oauth_provider'] = $provider;
    }

    /**
     * Get OAuth authorization URL
     */
    public function getAuthUrl($provider) {
        $clientId = '';
        $redirectUri = APP_URL . '/auth/' . $provider . '/callback';
        $authUrl = '';

        switch ($provider) {
            case 'github':
                if (defined('MOCK_OAUTH_ENABLED') && MOCK_OAUTH_ENABLED) {
                    $authUrl = mockGitHubAuth()['auth_url'];
                } else {
                    $clientId = GITHUB_CLIENT_ID;
                    $authUrl = 'https://github.com/login/oauth/authorize?' .
                        http_build_query([
                            'client_id' => $clientId,
                            'redirect_uri' => $redirectUri,
                            'scope' => 'user:email',
                            'state' => bin2hex(random_bytes(16))
                        ]);
                }
                break;

            case 'google':
                if (defined('MOCK_OAUTH_ENABLED') && MOCK_OAUTH_ENABLED) {
                    $authUrl = mockGoogleAuth()['auth_url'];
                } else {
                    $clientId = GOOGLE_CLIENT_ID;
                    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' .
                        http_build_query([
                            'client_id' => $clientId,
                            'redirect_uri' => $redirectUri,
                            'response_type' => 'code',
                            'scope' => 'email profile',
                            'state' => bin2hex(random_bytes(16))
                        ]);
                }
                break;
        }

        return $authUrl;
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Get current user
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $userId = $_SESSION['user_id'];
        return $this->sessionManager->getUser($userId);
    }

    /**
     * Logout
     */
    public function logout() {
        $_SESSION = [];

        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
    }
}
?>
