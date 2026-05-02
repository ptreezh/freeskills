<?php
// FreeAgentSkills.com - Check Email Has Password API
// 检查邮箱是否已注册以及是否有密码

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// 只接受 POST 请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'error_method_not_allowed',
        'message' => '只接受 POST 请求'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取并解析请求数据
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['email'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'error_missing_email',
        'message' => '缺少邮箱参数'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 验证邮箱格式
$email = trim($input['email']);
$email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'error_invalid_email',
        'message' => '邮箱格式不正确'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 读取用户数据
$usersFile = __DIR__ . '/../../data/users.json';

if (!file_exists($usersFile)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'error_file_not_found',
        'message' => '用户数据文件不存在'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$users = json_decode(file_get_contents($usersFile), true);

if (!$users) {
    $users = [];
}

// 检查邮箱是否已注册
if (!isset($users[$email])) {
    // 用户不存在
    echo json_encode([
        'success' => true,
        'has_password' => false,
        'has_account' => false
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$user = $users[$email];

// 检查是否有密码
$hasPassword = isset($user['password']) && !empty($user['password']);

// 返回结果
echo json_encode([
    'success' => true,
    'has_password' => $hasPassword,
    'has_account' => true
], JSON_UNESCAPED_UNICODE);
?>
