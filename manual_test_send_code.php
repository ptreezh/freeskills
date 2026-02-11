<?php
/**
 * FreeAgentSkills.com - Simple Manual Test for Verification Code API
 *
 * 使用方法：
 * 1. 确保服务器正在运行：php -S localhost:8090 -t public public/router.php
 * 2. 运行此脚本：php manual_test_send_code.php
 */

echo "FreeAgentSkills.com - 验证码 API 手动测试\n";
echo str_repeat('=', 60) . "\n\n";

$apiUrl = 'http://localhost:8090/api/send_verification_code.php';

/**
 * 发送请求的辅助函数
 */
function sendRequest($email) {
    global $apiUrl;

    $data = json_encode(['email' => $email]);

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $data,
            'ignore_errors' => true
        ]
    ]);

    $response = @file_get_contents($apiUrl, false, $context);
    $statusCode = isset($http_response_header[0]) ? $http_response_header[0] : 'Unknown';

    return [
        'status' => $statusCode,
        'body' => $response,
        'data' => json_decode($response, true)
    ];
}

// 测试 1: 有效邮箱
echo "测试 1: 发送到有效邮箱\n";
echo "邮箱: test" . time() . "@example.com\n";
$result = sendRequest('test' . time() . '@example.com');
echo "HTTP 状态: {$result['status']}\n";
echo "响应: " . json_encode($result['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
echo str_repeat('-', 60) . "\n\n";

// 测试 2: 无效邮箱格式
echo "测试 2: 无效邮箱格式\n";
echo "邮箱: invalid-email\n";
$result = sendRequest('invalid-email');
echo "HTTP 状态: {$result['status']}\n";
echo "响应: " . json_encode($result['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
echo str_repeat('-', 60) . "\n\n";

// 测试 3: 空邮箱
echo "测试 3: 空邮箱\n";
echo "邮箱: (空)\n";
$result = sendRequest('');
echo "HTTP 状态: {$result['status']}\n";
echo "响应: " . json_encode($result['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
echo str_repeat('-', 60) . "\n\n";

// 测试 4: 频率限制
$fixedEmail = 'ratelimit' . date('YmdHis') . '@example.com';
echo "测试 4: 频率限制测试\n";
echo "邮箱: {$fixedEmail}\n";

echo "第一次发送...\n";
$result1 = sendRequest($fixedEmail);
echo "HTTP 状态: {$result1['status']}\n";
echo "响应: " . json_encode($result1['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";

echo "立即第二次发送（应该被限制）...\n";
$result2 = sendRequest($fixedEmail);
echo "HTTP 状态: {$result2['status']}\n";
echo "响应: " . json_encode($result2['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
echo str_repeat('-', 60) . "\n\n";

echo "\n✓ 所有测试完成！\n";
echo "\n检查数据文件：\n";
echo "- data/verification_codes.json (验证码存储)\n";
echo "- data/email_send_log.json (发送日志)\n";
?>
