<?php
/**
 * FreeAgentSkills.com - Verification Code Login API
 *
 * POST /api/verify_code_login.php
 *
 * Request body (JSON):
 * {
 *   "email": "user@example.com",
 *   "code": "123456"
 * }
 *
 * Success response (200):
 * {
 *   "success": true,
 *   "message": "登录成功",
 *   "redirect": "/",
 *   "user": {
 *     "email": "user@example.com",
 *     "login_method": "verification_code"
 *   }
 * }
 *
 * Error response (400/401):
 * {
 *   "success": false,
 *   "error": "error_code",
 *   "message": "错误消息"
 * }
 *
 * Error codes:
 * - error_invalid_input: 邮箱或验证码为空
 * - error_invalid_email: 邮箱格式不正确
 * - error_invalid_code: 验证码格式不正确（必须是6位数字）
 * - error_code_not_found: 请先获取验证码
 * - error_code_expired: 验证码已过期，请重新获取
 * - error_code_invalid: 验证码错误
 * - error_too_many_attempts: 验证码错误次数过多，请重新获取
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/verification_code.php';
require_once __DIR__ . '/../../includes/auth.php';

// 只接受 POST 请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'method_not_allowed',
        'message' => '只接受 POST 请求'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 启动会话
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 获取 POST 数据
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// 验证 JSON 格式
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'invalid_json',
        'message' => '无效的 JSON 格式'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 验证邮箱参数
if (empty($data['email'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'error_invalid_input',
        'message' => '邮箱地址不能为空'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 验证验证码参数
if (empty($data['code'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'error_invalid_input',
        'message' => '验证码不能为空'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$email = htmlspecialchars(trim($data['email']), ENT_QUOTES, 'UTF-8');
$code = htmlspecialchars(trim($data['code']), ENT_QUOTES, 'UTF-8');

// 验证邮箱格式
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'error_invalid_email',
        'message' => '邮箱格式不正确'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 验证验证码格式（必须是6位数字）
if (!preg_match('/^\d{6}$/', $code)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'error_invalid_code',
        'message' => '验证码格式不正确，必须是6位数字'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // 初始化验证码管理器
    $verificationCode = new VerificationCode();

    // 验证验证码
    $verifyResult = $verificationCode->verifyCode($email, $code);

    if (!$verifyResult['success']) {
        // 根据错误消息确定错误代码
        $message = $verifyResult['message'];
        $errorCode = 'error_code_invalid';

        if (strpos($message, '不存在或已过期') !== false || strpos($message, '不存在') !== false) {
            $errorCode = 'error_code_not_found';
            http_response_code(404);
        } elseif (strpos($message, '已过期') !== false) {
            $errorCode = 'error_code_expired';
            http_response_code(401);
        } elseif (strpos($message, '尝试次数过多') !== false) {
            $errorCode = 'error_too_many_attempts';
            http_response_code(429);
        } else {
            http_response_code(401);
        }

        echo json_encode([
            'success' => false,
            'error' => $errorCode,
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 验证成功，处理用户登录/注册
    $usersFile = __DIR__ . '/../../data/users.json';
    $users = [];

    if (file_exists($usersFile)) {
        $users = json_decode(file_get_contents($usersFile), true) ?: [];
    }

    // 检查用户是否存在
    $userExists = isset($users[$email]);

    if (!$userExists) {
        // 用户不存在，创建新用户
        $userId = 'user_' . time() . '_' . bin2hex(random_bytes(4));

        $users[$email] = [
            'id' => $userId,
            'email' => $email,
            'name' => ucfirst(str_replace(['.', '_'], ' ', explode('@', $email)[0])),
            'role' => 'user',
            'created_at' => date('c'),
            'verified' => true,
            'login_method' => 'verification_code',
            'auth_providers' => ['verification_code']
        ];

        // 保存用户数据
        file_put_contents(
            $usersFile,
            json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        error_log("[VerifyCodeLogin] 创建新用户: {$email}");
    } else {
        // 更新现有用户的登录信息
        if (!isset($users[$email]['auth_providers'])) {
            $users[$email]['auth_providers'] = [];
        }
        if (!in_array('verification_code', $users[$email]['auth_providers'])) {
            $users[$email]['auth_providers'][] = 'verification_code';
        }
        $users[$email]['last_login'] = date('c');
        $users[$email]['verified'] = true;

        // 保存用户数据
        file_put_contents(
            $usersFile,
            json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    $user = $users[$email];
    $userId = $user['id'];

    // 创建会话
    $sessionsFile = __DIR__ . '/../../data/sessions.json';
    $sessions = [];

    if (file_exists($sessionsFile)) {
        $sessions = json_decode(file_get_contents($sessionsFile), true) ?: [];
    }

    // 生成会话ID
    $sessionId = bin2hex(random_bytes(32));

    // 创建会话数据
    $session = [
        'id' => $sessionId,
        'user_id' => $userId,
        'email' => $email,
        'created_at' => date('c'),
        'expires_at' => date('c', strtotime('+30 days')),
        'login_method' => 'verification_code'
    ];

    // 保存会话
    $sessions[$sessionId] = $session;
    file_put_contents(
        $sessionsFile,
        json_encode($sessions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    // 设置 PHP 会话
    $_SESSION['session_id'] = $sessionId;
    $_SESSION['user_id'] = $userId;
    $_SESSION['email'] = $email;
    $_SESSION['login_method'] = 'verification_code';

    error_log("[VerifyCodeLogin] 用户登录成功: {$email}, Session: {$sessionId}");

    // 返回成功响应
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => '登录成功',
        'redirect' => '/',
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'login_method' => 'verification_code',
            'created_at' => $user['created_at'],
            'is_new_user' => !$userExists
        ],
        'session' => [
            'id' => $sessionId,
            'expires_at' => $session['expires_at']
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    // 记录错误到日志
    error_log("[VerifyCodeLogin] 登录失败: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'error_internal',
        'message' => '登录失败，请稍后重试'
    ], JSON_UNESCAPED_UNICODE);
}
?>
