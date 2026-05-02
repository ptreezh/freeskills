<?php
// FreeAgentSkills.com - Authentication System

class Auth {
    private $usersFile;
    private $sessionsFile;
    private $githubClientId;
    private $githubClientSecret;
    private $googleClientId;
    private $googleClientSecret;
    
    public function __construct() {
        $this->usersFile = __DIR__ . '/../data/users.json';
        $this->sessionsFile = __DIR__ . '/../data/sessions.json';
        
        // OAuth credentials (should be in config.php in production)
        $this->githubClientId = defined('GITHUB_CLIENT_ID') ? GITHUB_CLIENT_ID : '';
        $this->githubClientSecret = defined('GITHUB_CLIENT_SECRET') ? GITHUB_CLIENT_SECRET : '';
        $this->googleClientId = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '';
        $this->googleClientSecret = defined('GOOGLE_CLIENT_SECRET') ? GOOGLE_CLIENT_SECRET : '';
        
        $this->ensureDataFiles();
    }
    
    /**
     * Ensure data files exist
     */
    private function ensureDataFiles() {
        if (!file_exists($this->usersFile)) {
            file_put_contents($this->usersFile, json_encode([], JSON_PRETTY_PRINT));
        }
        if (!file_exists($this->sessionsFile)) {
            file_put_contents($this->sessionsFile, json_encode([], JSON_PRETTY_PRINT));
        }
    }
    
    /**
     * Register with email and password
     */
    public function register($email, $password, $name = null) {
        $users = $this->loadUsers();
        
        // Check if email already exists
        if (isset($users[$email])) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        // Validate password
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters'];
        }
        
        // Create user
        $user = [
            'id' => $this->generateUserId(),
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'name' => $name ?: $this->extractNameFromEmail($email),
            'role' => 'user',
            'created_at' => date('Y-m-d H:i:s'),
            'verified' => false,
            'verification_token' => $this->generateToken(),
            'auth_providers' => ['email']
        ];
        
        $users[$email] = $user;
        $this->saveUsers($users);
        
        // Send verification email
        $this->sendVerificationEmail($user);
        
        return ['success' => true, 'message' => 'Registration successful. Please verify your email.', 'user' => $user];
    }
    
    /**
     * Login with email and password
     */
    public function login($email, $password) {
        $users = $this->loadUsers();
        
        if (!isset($users[$email])) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }
        
        $user = $users[$email];
        
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }
        
        if (!$user['verified']) {
            return ['success' => false, 'message' => 'Please verify your email first'];
        }
        
        // Create session
        $session = $this->createSession($user['id']);
        
        return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
    }
    
    /**
     * Login with GitHub OAuth
     */
    public function loginWithGithub($code) {
        // Exchange code for access token
        $token = $this->getGithubAccessToken($code);
        
        if (!$token) {
            return ['success' => false, 'message' => 'Failed to get GitHub access token'];
        }
        
        // Get user info from GitHub
        $githubUser = $this->getGithubUserInfo($token);
        
        if (!$githubUser) {
            return ['success' => false, 'message' => 'Failed to get GitHub user info'];
        }
        
        // Check if user exists
        $users = $this->loadUsers();
        
        foreach ($users as $email => $user) {
            if (isset($user['github_id']) && $user['github_id'] == $githubUser['id']) {
                // User exists, create session
                $session = $this->createSession($user['id']);
                return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
            }
        }
        
        // Create new user from GitHub
        $user = [
            'id' => $this->generateUserId(),
            'github_id' => $githubUser['id'],
            'email' => $githubUser['email'] ?? $githubUser['id'] . '@github.local',
            'name' => $githubUser['name'] ?? $githubUser['login'],
            'avatar' => $githubUser['avatar_url'],
            'role' => 'user',
            'created_at' => date('Y-m-d H:i:s'),
            'verified' => true,
            'auth_providers' => ['github']
        ];
        
        $users[$user['email']] = $user;
        $this->saveUsers($users);
        
        // Create session
        $session = $this->createSession($user['id']);
        
        return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
    }
    
    /**
     * Login with Google OAuth
     */
    public function loginWithGoogle($code) {
        // Exchange code for access token
        $token = $this->getGoogleAccessToken($code);
        
        if (!$token) {
            return ['success' => false, 'message' => 'Failed to get Google access token'];
        }
        
        // Get user info from Google
        $googleUser = $this->getGoogleUserInfo($token);
        
        if (!$googleUser) {
            return ['success' => false, 'message' => 'Failed to get Google user info'];
        }
        
        // Check if user exists
        $users = $this->loadUsers();
        
        foreach ($users as $email => $user) {
            if (isset($user['google_id']) && $user['google_id'] == $googleUser['sub']) {
                // User exists, create session
                $session = $this->createSession($user['id']);
                return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
            }
        }
        
        // Create new user from Google
        $user = [
            'id' => $this->generateUserId(),
            'google_id' => $googleUser['sub'],
            'email' => $googleUser['email'],
            'name' => $googleUser['name'],
            'avatar' => $googleUser['picture'],
            'role' => 'user',
            'created_at' => date('Y-m-d H:i:s'),
            'verified' => true,
            'auth_providers' => ['google']
        ];
        
        $users[$user['email']] = $user;
        $this->saveUsers($users);
        
        // Create session
        $session = $this->createSession($user['id']);
        
        return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
    }
    
    /**
     * Logout user
     */
    public function logout($sessionId = null) {
        if (!$sessionId) {
            $sessionId = $_SESSION['session_id'] ?? null;
        }
        
        if ($sessionId) {
            $this->deleteSession($sessionId);
        }
        
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Get current user
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $users = $this->loadUsers();
        foreach ($users as $user) {
            if ($user['id'] === $_SESSION['user_id']) {
                return $user;
            }
        }
        
        return null;
    }
    
    /**
     * Verify email
     */
    public function verifyEmail($token) {
        $users = $this->loadUsers();
        
        foreach ($users as &$user) {
            if (isset($user['verification_token']) && $user['verification_token'] === $token) {
                $user['verified'] = true;
                unset($user['verification_token']);
                $this->saveUsers($users);
                return ['success' => true, 'message' => 'Email verified successfully'];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid verification token'];
    }
    
    /**
     * Get GitHub authorization URL
     */
    public function getGithubAuthUrl() {
        $state = $this->generateToken();
        $_SESSION['oauth_state'] = $state;
        
        $params = [
            'client_id' => $this->githubClientId,
            'redirect_uri' => APP_URL . '/auth/github/callback',
            'scope' => 'user:email',
            'state' => $state
        ];
        
        return 'https://github.com/login/oauth/authorize?' . http_build_query($params);
    }
    
    /**
     * Get Google authorization URL
     */
    public function getGoogleAuthUrl() {
        $state = $this->generateToken();
        $_SESSION['oauth_state'] = $state;
        
        $params = [
            'client_id' => $this->googleClientId,
            'redirect_uri' => APP_URL . '/auth/google/callback',
            'scope' => 'openid email profile',
            'response_type' => 'code',
            'state' => $state
        ];
        
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }
    
    /**
     * Get Microsoft authorization URL
     */
    public function getMicrosoftAuthUrl() {
        $state = $this->generateToken();
        $_SESSION['oauth_state'] = $state;
        
        $tenantId = defined('MICROSOFT_TENANT_ID') ? MICROSOFT_TENANT_ID : 'common';
        
        $params = [
            'client_id' => defined('MICROSOFT_CLIENT_ID') ? MICROSOFT_CLIENT_ID : '',
            'redirect_uri' => APP_URL . '/auth/microsoft/callback',
            'scope' => 'openid email profile User.Read',
            'response_type' => 'code',
            'state' => $state,
            'prompt' => 'select_account'
        ];
        
        return "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/authorize?" . http_build_query($params);
    }
    
    /**
     * Login with Microsoft OAuth
     */
    public function loginWithMicrosoft($code) {
        // Exchange code for access token
        $token = $this->getMicrosoftAccessToken($code);
        
        if (!$token) {
            return ['success' => false, 'message' => 'Failed to get Microsoft access token'];
        }
        
        // Get user info from Microsoft
        $microsoftUser = $this->getMicrosoftUserInfo($token);
        
        if (!$microsoftUser) {
            return ['success' => false, 'message' => 'Failed to get Microsoft user info'];
        }
        
        // Check if user exists
        $users = $this->loadUsers();
        $userId = $microsoftUser['id'];
        
        foreach ($users as $email => $user) {
            if (isset($user['microsoft_id']) && $user['microsoft_id'] == $userId) {
                // User exists, create session
                $session = $this->createSession($user['id']);
                return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
            }
        }
        
        // Create new user from Microsoft
        $user = [
            'id' => $this->generateUserId(),
            'microsoft_id' => $userId,
            'email' => $microsoftUser['mail'] ?? $microsoftUser['userPrincipalName'],
            'name' => $microsoftUser['displayName'] ?? 'Microsoft User',
            'avatar' => '', // Microsoft Graph API 需要额外请求获取头像
            'role' => 'user',
            'created_at' => date('Y-m-d H:i:s'),
            'verified' => true,
            'auth_providers' => ['microsoft']
        ];
        
        $users[$user['email']] = $user;
        $this->saveUsers($users);
        
        // Create session
        $session = $this->createSession($user['id']);
        
        return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
    }
    
    /**
     * Get WeChat authorization URL
     */
    public function getWeChatAuthUrl() {
        $state = $this->generateToken();
        $_SESSION['oauth_state'] = $state;
        
        $appId = defined('WECHAT_APP_ID') ? WECHAT_APP_ID : '';
        $isOpenPlatform = defined('WECHAT_OPEN_PLATFORM') && WECHAT_OPEN_PLATFORM;
        
        if ($isOpenPlatform) {
            // 微信开放平台（网站应用）
            $params = [
                'appid' => $appId,
                'redirect_uri' => APP_URL . '/auth/wechat/callback',
                'response_type' => 'code',
                'scope' => 'snsapi_login',
                'state' => $state
            ];
            return 'https://open.weixin.qq.com/connect/qrconnect?' . http_build_query($params) . '#wechat_redirect';
        } else {
            // 微信公众号
            $params = [
                'appid' => $appId,
                'redirect_uri' => APP_URL . '/auth/wechat/callback',
                'response_type' => 'code',
                'scope' => 'snsapi_userinfo',
                'state' => $state
            ];
            return 'https://open.weixin.qq.com/connect/oauth2/authorize?' . http_build_query($params) . '#wechat_redirect';
        }
    }
    
    /**
     * Login with WeChat OAuth
     */
    public function loginWithWeChat($code) {
        // Exchange code for access token
        $tokenData = $this->getWeChatAccessToken($code);
        
        if (!$tokenData || !isset($tokenData['access_token'])) {
            return ['success' => false, 'message' => 'Failed to get WeChat access token'];
        }
        
        // Get user info from WeChat
        $wechatUser = $this->getWeChatUserInfo($tokenData['access_token'], $tokenData['openid']);
        
        if (!$wechatUser) {
            return ['success' => false, 'message' => 'Failed to get WeChat user info'];
        }
        
        // Check if user exists
        $users = $this->loadUsers();
        $openId = $wechatUser['openid'];
        
        foreach ($users as $email => $user) {
            if (isset($user['wechat_id']) && $user['wechat_id'] == $openId) {
                // User exists, create session
                $session = $this->createSession($user['id']);
                return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
            }
        }
        
        // Create new user from WeChat
        $user = [
            'id' => $this->generateUserId(),
            'wechat_id' => $openId,
            'email' => $openId . '@wechat.local',
            'name' => $wechatUser['nickname'] ?? 'WeChat User',
            'avatar' => $wechatUser['headimgurl'] ?? '',
            'role' => 'user',
            'created_at' => date('Y-m-d H:i:s'),
            'verified' => true,
            'auth_providers' => ['wechat']
        ];
        
        $users[$user['email']] = $user;
        $this->saveUsers($users);
        
        // Create session
        $session = $this->createSession($user['id']);
        
        return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
    }
    
    /**
     * Get Lark/Feishu authorization URL
     */
    public function getLarkAuthUrl() {
        $state = $this->generateToken();
        $_SESSION['oauth_state'] = $state;
        
        $params = [
            'app_id' => defined('LARK_APP_ID') ? LARK_APP_ID : '',
            'redirect_uri' => APP_URL . '/auth/lark/callback',
            'scope' => 'contact:user.base:readonly',
            'state' => $state
        ];
        
        return 'https://open.feishu.cn/open-apis/authen/v1/authorize?' . http_build_query($params);
    }
    
    /**
     * Login with Lark/Feishu OAuth
     */
    public function loginWithLark($code) {
        // Exchange code for access token
        $token = $this->getLarkAccessToken($code);
        
        if (!$token) {
            return ['success' => false, 'message' => 'Failed to get Lark access token'];
        }
        
        // Get user info from Lark
        $larkUser = $this->getLarkUserInfo($token);
        
        if (!$larkUser) {
            return ['success' => false, 'message' => 'Failed to get Lark user info'];
        }
        
        // Check if user exists
        $users = $this->loadUsers();
        $userId = $larkUser['sub'] ?? $larkUser['open_id'] ?? $larkUser['user_id'];
        
        foreach ($users as $email => $user) {
            if (isset($user['lark_id']) && $user['lark_id'] == $userId) {
                // User exists, create session
                $session = $this->createSession($user['id']);
                return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
            }
        }
        
        // Create new user from Lark
        $user = [
            'id' => $this->generateUserId(),
            'lark_id' => $userId,
            'email' => $larkUser['email'] ?? $userId . '@lark.local',
            'name' => $larkUser['name'] ?? 'Lark User',
            'avatar' => $larkUser['avatar_url'] ?? '',
            'role' => 'user',
            'created_at' => date('Y-m-d H:i:s'),
            'verified' => true,
            'auth_providers' => ['lark']
        ];
        
        $users[$user['email']] = $user;
        $this->saveUsers($users);
        
        // Create session
        $session = $this->createSession($user['id']);
        
        return ['success' => true, 'message' => 'Login successful', 'user' => $user, 'session' => $session];
    }
    
    /**
     * Get GitHub access token
     */
    private function getGithubAccessToken($code) {
        $url = 'https://github.com/login/oauth/access_token';
        $data = [
            'client_id' => $this->githubClientId,
            'client_secret' => $this->githubClientSecret,
            'code' => $code
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);

        return $result['access_token'] ?? null;
    }
    
    /**
     * Get Google access token
     */
    private function getGoogleAccessToken($code) {
        $url = 'https://oauth2.googleapis.com/token';
        $data = [
            'client_id' => $this->googleClientId,
            'client_secret' => $this->googleClientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => APP_URL . '/auth/google/callback'
        ];
        
        $response = $this->httpPost($url, $data, 'application/x-www-form-urlencoded');
        $result = json_decode($response, true);
        
        return $result['access_token'] ?? null;
    }
    
    /**
     * Get GitHub user info
     */
    private function getGithubUserInfo($token) {
        $url = 'https://api.github.com/user';
        $headers = [
            'Authorization: token ' . $token,
            'User-Agent: FreeAgentSkills'
        ];
        
        $response = $this->httpGet($url, $headers);
        return json_decode($response, true);
    }
    
    /**
     * Get Google user info
     */
    private function getGoogleUserInfo($token) {
        $url = 'https://www.googleapis.com/oauth2/v2/userinfo';
        $headers = [
            'Authorization: Bearer ' . $token
        ];
        
        $response = $this->httpGet($url, $headers);
        return json_decode($response, true);
    }
    
    /**
     * Get Microsoft access token
     */
    private function getMicrosoftAccessToken($code) {
        $tenantId = defined('MICROSOFT_TENANT_ID') ? MICROSOFT_TENANT_ID : 'common';
        $url = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
        
        $data = [
            'client_id' => defined('MICROSOFT_CLIENT_ID') ? MICROSOFT_CLIENT_ID : '',
            'client_secret' => defined('MICROSOFT_CLIENT_SECRET') ? MICROSOFT_CLIENT_SECRET : '',
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => APP_URL . '/auth/microsoft/callback'
        ];
        
        $response = $this->httpPost($url, $data, 'application/x-www-form-urlencoded');
        $result = json_decode($response, true);
        
        return $result['access_token'] ?? null;
    }
    
    /**
     * Get Microsoft user info
     */
    private function getMicrosoftUserInfo($token) {
        $url = 'https://graph.microsoft.com/v1.0/me';
        $headers = [
            'Authorization: Bearer ' . $token
        ];
        
        $response = $this->httpGet($url, $headers);
        return json_decode($response, true);
    }
    
    /**
     * Get WeChat access token
     */
    private function getWeChatAccessToken($code) {
        $appId = defined('WECHAT_APP_ID') ? WECHAT_APP_ID : '';
        $appSecret = defined('WECHAT_APP_SECRET') ? WECHAT_APP_SECRET : '';
        $isOpenPlatform = defined('WECHAT_OPEN_PLATFORM') && WECHAT_OPEN_PLATFORM;
        
        if ($isOpenPlatform) {
            // 微信开放平台
            $url = 'https://api.weixin.qq.com/sns/oauth2/access_token';
            $params = [
                'appid' => $appId,
                'secret' => $appSecret,
                'code' => $code,
                'grant_type' => 'authorization_code'
            ];
        } else {
            // 微信公众号
            $url = 'https://api.weixin.qq.com/sns/oauth2/access_token';
            $params = [
                'appid' => $appId,
                'secret' => $appSecret,
                'code' => $code,
                'grant_type' => 'authorization_code'
            ];
        }
        
        $url .= '?' . http_build_query($params);
        $response = $this->httpGet($url);
        $result = json_decode($response, true);
        
        return $result;
    }
    
    /**
     * Get WeChat user info
     */
    private function getWeChatUserInfo($accessToken, $openId) {
        $url = 'https://api.weixin.qq.com/sns/userinfo';
        $params = [
            'access_token' => $accessToken,
            'openid' => $openId,
            'lang' => 'zh_CN'
        ];
        
        $url .= '?' . http_build_query($params);
        $response = $this->httpGet($url);
        $result = json_decode($response, true);
        
        return $result;
    }
    
    /**
     * Get Lark access token
     */
    private function getLarkAccessToken($code) {
        $url = 'https://open.feishu.cn/open-apis/authen/v1/access_token';
        $data = [
            'grant_type' => 'authorization_code',
            'code' => $code
        ];
        
        $appId = defined('LARK_APP_ID') ? LARK_APP_ID : '';
        $appSecret = defined('LARK_CLIENT_SECRET') ? LARK_CLIENT_SECRET : '';
        
        $headers = [
            'Authorization: Basic ' . base64_encode($appId . ':' . $appSecret),
            'Content-Type: application/json'
        ];
        
        $response = $this->httpPost($url, $data, 'application/json', $headers);
        $result = json_decode($response, true);
        
        return $result['data']['access_token'] ?? null;
    }
    
    /**
     * Get Lark user info
     */
    private function getLarkUserInfo($token) {
        $url = 'https://open.feishu.cn/open-apis/authen/v1/user_info';
        $headers = [
            'Authorization: Bearer ' . $token
        ];
        
        $response = $this->httpGet($url, $headers);
        $result = json_decode($response, true);
        
        return $result['data'] ?? null;
    }
    
    /**
     * Create session
     */
    private function createSession($userId) {
        $sessionId = $this->generateToken();
        $session = [
            'id' => $sessionId,
            'user_id' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days'))
        ];
        
        $sessions = $this->loadSessions();
        $sessions[$sessionId] = $session;
        $this->saveSessions($sessions);
        
        $_SESSION['session_id'] = $sessionId;
        $_SESSION['user_id'] = $userId;
        
        return $session;
    }
    
    /**
     * Delete session
     */
    private function deleteSession($sessionId) {
        $sessions = $this->loadSessions();
        unset($sessions[$sessionId]);
        $this->saveSessions($sessions);
    }
    
    /**
     * Send verification email
     */
    private function sendVerificationEmail($user) {
        $to = $user['email'];
        $subject = 'Verify your email - FreeAgentSkills.com';
        $verifyUrl = APP_URL . '/auth/verify?token=' . $user['verification_token'];
        
        $message = "Hello " . $user['name'] . ",\n\n";
        $message .= "Thank you for registering at FreeAgentSkills.com!\n\n";
        $message .= "Please verify your email by clicking the link below:\n";
        $message .= $verifyUrl . "\n\n";
        $message .= "If you did not create an account, please ignore this email.\n";
        
        $headers = 'From: noreply@freeagentskills.com' . "\r\n" .
                   'Reply-To: support@freeagentskills.com' . "\r\n" .
                   'X-Mailer: PHP/' . phpversion();
        
        mail($to, $subject, $message, $headers);
    }
    
    /**
     * Load users
     */
    private function loadUsers() {
        return json_decode(file_get_contents($this->usersFile), true) ?? [];
    }
    
    /**
     * Save users
     */
    private function saveUsers($users) {
        file_put_contents($this->usersFile, json_encode($users, JSON_PRETTY_PRINT));
    }
    
    /**
     * Load sessions
     */
    private function loadSessions() {
        return json_decode(file_get_contents($this->sessionsFile), true) ?? [];
    }
    
    /**
     * Save sessions
     */
    private function saveSessions($sessions) {
        file_put_contents($this->sessionsFile, json_encode($sessions, JSON_PRETTY_PRINT));
    }
    
    /**
     * Generate user ID
     */
    private function generateUserId() {
        return 'user_' . time() . '_' . bin2hex(random_bytes(4));
    }
    
    /**
     * Generate token
     */
    private function generateToken() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Extract name from email
     */
    private function extractNameFromEmail($email) {
        $parts = explode('@', $email);
        return ucfirst(str_replace(['.', '_'], ' ', $parts[0]));
    }
    
    /**
     * HTTP GET request
     */
    private function httpGet($url, $headers = []) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
    
    /**
     * HTTP POST request
     */
    private function httpPost($url, $data, $contentType = 'application/x-www-form-urlencoded') {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: ' . $contentType]);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
    
    /**
     * Update user profile
     */
    public function updateUserProfile($userId, $data) {
        $users = $this->loadUsers();
        
        foreach ($users as $email => &$user) {
            if ($user['id'] === $userId) {
                // Update basic info
                if (isset($data['name'])) {
                    $user['name'] = $data['name'];
                }
                if (isset($data['bio'])) {
                    $user['bio'] = $data['bio'];
                }
                if (isset($data['tags'])) {
                    $user['tags'] = $data['tags'];
                }
                if (isset($data['social'])) {
                    $user['social'] = $data['social'];
                }
                if (isset($data['privacy'])) {
                    $user['privacy'] = $data['privacy'];
                }
                
                $user['updated_at'] = date('Y-m-d H:i:s');
                
                $this->saveUsers($users);
                
                return ['success' => true, 'message' => 'Profile updated successfully', 'user' => $user];
            }
        }
        
        return ['success' => false, 'message' => 'User not found'];
    }
    
    /**
     * Update user avatar
     */
    public function updateUserAvatar($userId, $avatarUrl) {
        $users = $this->loadUsers();
        
        foreach ($users as $email => &$user) {
            if ($user['id'] === $userId) {
                $user['avatar'] = $avatarUrl;
                $user['updated_at'] = date('Y-m-d H:i:s');
                
                $this->saveUsers($users);
                
                return ['success' => true, 'message' => 'Avatar updated successfully', 'user' => $user];
            }
        }
        
        return ['success' => false, 'message' => 'User not found'];
    }
    
    /**
     * Remove user avatar
     */
    public function removeUserAvatar($userId) {
        $users = $this->loadUsers();
        
        foreach ($users as $email => &$user) {
            if ($user['id'] === $userId) {
                unset($user['avatar']);
                $user['updated_at'] = date('Y-m-d H:i:s');
                
                $this->saveUsers($users);
                
                return ['success' => true, 'message' => 'Avatar removed successfully', 'user' => $user];
            }
        }
        
        return ['success' => false, 'message' => 'User not found'];
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($userId) {
        $users = $this->loadUsers();
        
        foreach ($users as $user) {
            if ($user['id'] === $userId) {
                return $user;
            }
        }
        
        return null;
    }
}
?>