<?php
/**
 * FreeAgentSkills.com - Send Verification Code API
 *
 * POST /api/send_verification_code.php
 *
 * Request body (JSON):
 * {
 *   "email": "user@example.com"
 * }
 *
 * Success response (200):
 * {
 *   "success": true,
 *   "message": "验证码已发送",
 *   "expires_in": 600
 * }
 *
 * Error response (400):
 * {
 *   "success": false,
 *   "error": "error_code"
 * }
 *
 * Error codes:
 * - error_invalid_email: 邮箱格式不正确
 * - error_rate_limit: 请等待60秒后再试
 * - error_daily_limit: 今日验证码发送次数已达上限
 * - error_send_failed: 验证码发送失败，请稍后重试
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/verification_code.php';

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
        'error' => 'error_invalid_email',
        'message' => '邮箱地址不能为空'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$email = htmlspecialchars(trim($data['email']), ENT_QUOTES, 'UTF-8');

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

try {
    // 初始化验证码管理器
    $verificationCode = new VerificationCode();

    // 检查是否可以发送验证码（频率限制和每日限制）
    $canSend = $verificationCode->canSend($email);
    if (!$canSend['can_send']) {
        // 判断错误类型
        if (strpos($canSend['message'], '发送过于频繁') !== false) {
            http_response_code(429); // Too Many Requests
            echo json_encode([
                'success' => false,
                'error' => 'error_rate_limit',
                'message' => $canSend['message'],
                'remaining_time' => $canSend['remaining_time'] ?? 60
            ], JSON_UNESCAPED_UNICODE);
        } elseif (strpos($canSend['message'], '今日发送次数已达上限') !== false) {
            http_response_code(429);
            echo json_encode([
                'success' => false,
                'error' => 'error_daily_limit',
                'message' => $canSend['message']
            ], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'error_send_failed',
                'message' => $canSend['message']
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // 发送验证码
    $result = $verificationCode->sendVerificationCode($email);

    if ($result['success']) {
        http_response_code(200);
        $response = [
            'success' => true,
            'message' => '验证码已发送',
            'expires_in' => VerificationCode::CODE_EXPIRY
        ];

        // 如果是测试模式（SMTP未配置），返回调试信息
        if (isset($result['debug_code'])) {
            $response['debug_code'] = $result['debug_code'];
            $response['message'] = $result['message'];
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'error_send_failed',
            'message' => $result['message']
        ], JSON_UNESCAPED_UNICODE);
    }

} catch (Exception $e) {
    // 记录错误到日志
    error_log("[SendVerificationCode] 发送验证码失败: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'error_send_failed',
        'message' => '验证码发送失败，请稍后重试'
    ], JSON_UNESCAPED_UNICODE);
}
?>
