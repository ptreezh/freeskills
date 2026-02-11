<?php
/**
 * FreeAgentSkills.com - Verification Code API Test
 *
 * 测试验证码发送 API 的各种场景
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/verification_code.php';

// 测试结果数组
$testResults = [];

/**
 * 辅助函数：发送 POST 请求到 API
 */
function callSendCodeAPI($email) {
    $url = 'http://localhost:8090/api/send_verification_code.php';

    $data = json_encode(['email' => $email]);

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $data
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        return [
            'success' => false,
            'error' => 'connection_failed',
            'message' => '无法连接到 API，请确保服务器正在运行 (php -S localhost:8090 -t public public/router.php)'
        ];
    }

    $decoded = json_decode($response, true);
    return $decoded ?: [
        'success' => false,
        'error' => 'invalid_response',
        'message' => 'API 返回了无效的 JSON'
    ];
}

/**
 * 辅助函数：运行测试
 */
function runTest($testName, $testFunction) {
    global $testResults;

    echo "\n" . str_repeat('=', 60) . "\n";
    echo "测试: {$testName}\n";
    echo str_repeat('=', 60) . "\n";

    try {
        $result = $testFunction();
        $testResults[$testName] = $result;
        echo "结果: " . ($result['passed'] ? '✓ 通过' : '✗ 失败') . "\n";
        if (!$result['passed']) {
            echo "原因: {$result['message']}\n";
        }
        if (isset($result['response'])) {
            echo "响应: " . json_encode($result['response'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
        }
    } catch (Exception $e) {
        $testResults[$testName] = [
            'passed' => false,
            'message' => '测试异常: ' . $e->getMessage()
        ];
        echo "结果: ✗ 异常\n";
        echo "原因: {$e->getMessage()}\n";
    }
}

// ============================================================================
// 测试用例
// ============================================================================

// 测试 1: 成功发送验证码
runTest('测试1: 成功发送验证码', function() {
    $email = 'test' . time() . '@example.com';
    $response = callSendCodeAPI($email);

    if (!isset($response['success'])) {
        return [
            'passed' => false,
            'message' => '响应缺少 success 字段',
            'response' => $response
        ];
    }

    if (!$response['success']) {
        return [
            'passed' => false,
            'message' => 'API 返回失败',
            'response' => $response
        ];
    }

    if (!isset($response['expires_in']) || $response['expires_in'] != 600) {
        return [
            'passed' => false,
            'message' => 'expires_in 字段不正确',
            'response' => $response
        ];
    }

    return [
        'passed' => true,
        'message' => '验证码发送成功',
        'response' => $response
    ];
});

// 测试 2: 邮箱格式错误
runTest('测试2: 邮箱格式错误', function() {
    $response = callSendCodeAPI('invalid-email');

    if (!isset($response['success'])) {
        return [
            'passed' => false,
            'message' => '响应缺少 success 字段',
            'response' => $response
        ];
    }

    if ($response['success']) {
        return [
            'passed' => false,
            'message' => '应该返回失败',
            'response' => $response
        ];
    }

    if (!isset($response['error']) || $response['error'] !== 'error_invalid_email') {
        return [
            'passed' => false,
            'message' => '错误码不正确，应为 error_invalid_email',
            'response' => $response
        ];
    }

    return [
        'passed' => true,
        'message' => '正确拒绝了无效邮箱',
        'response' => $response
    ];
});

// 测试 3: 邮箱为空
runTest('测试3: 邮箱为空', function() {
    $response = callSendCodeAPI('');

    if (!isset($response['success'])) {
        return [
            'passed' => false,
            'message' => '响应缺少 success 字段',
            'response' => $response
        ];
    }

    if ($response['success']) {
        return [
            'passed' => false,
            'message' => '应该返回失败',
            'response' => $response
        ];
    }

    if (!isset($response['error']) || $response['error'] !== 'error_invalid_email') {
        return [
            'passed' => false,
            'message' => '错误码不正确，应为 error_invalid_email',
            'response' => $response
        ];
    }

    return [
        'passed' => true,
        'message' => '正确拒绝了空邮箱',
        'response' => $response
    ];
});

// 测试 4: 频率限制（60秒）
runTest('测试4: 频率限制（60秒）', function() {
    $email = 'ratelimit' . time() . '@example.com';

    // 第一次发送
    $response1 = callSendCodeAPI($email);

    if (!$response1['success']) {
        return [
            'passed' => false,
            'message' => '第一次发送失败',
            'response' => $response1
        ];
    }

    // 立即第二次发送（应该被频率限制）
    $response2 = callSendCodeAPI($email);

    if (!isset($response2['success'])) {
        return [
            'passed' => false,
            'message' => '第二次响应缺少 success 字段',
            'response' => $response2
        ];
    }

    if ($response2['success']) {
        return [
            'passed' => false,
            'message' => '第二次发送应该被频率限制',
            'response' => $response2
        ];
    }

    if (!isset($response2['error']) || $response2['error'] !== 'error_rate_limit') {
        return [
            'passed' => false,
            'message' => '错误码不正确，应为 error_rate_limit',
            'response' => $response2
        ];
    }

    return [
        'passed' => true,
        'message' => '正确应用了频率限制',
        'response' => $response2
    ];
});

// 测试 5: JSON 格式错误
runTest('测试5: 无效的 JSON 格式', function() {
    $url = 'http://localhost:8090/api/send_verification_code.php';

    $data = 'invalid json data';

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $data
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        return [
            'passed' => false,
            'message' => '无法连接到 API'
        ];
    }

    $decoded = json_decode($response, true);

    if ($decoded['success']) {
        return [
            'passed' => false,
            'message' => '应该返回失败',
            'response' => $decoded
        ];
    }

    return [
        'passed' => true,
        'message' => '正确拒绝了无效的 JSON',
        'response' => $decoded
    ];
});

// 测试 6: GET 请求应该被拒绝
runTest('测试6: GET 请求应该被拒绝', function() {
    $url = 'http://localhost:8090/api/send_verification_code.php';

    $context = stream_context_create([
        'http' => [
            'method' => 'GET'
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        return [
            'passed' => false,
            'message' => '无法连接到 API'
        ];
    }

    $decoded = json_decode($response, true);

    if ($decoded['success']) {
        return [
            'passed' => false,
            'message' => '应该返回失败',
            'response' => $decoded
        ];
    }

    if (!isset($decoded['error']) || $decoded['error'] !== 'method_not_allowed') {
        return [
            'passed' => false,
            'message' => '错误码不正确，应为 method_not_allowed',
            'response' => $decoded
        ];
    }

    return [
        'passed' => true,
        'message' => '正确拒绝了 GET 请求',
        'response' => $decoded
    ];
});

// 测试 7: 验证码实际生成和存储
runTest('测试7: 验证码实际生成和存储', function() {
    $email = 'storage' . time() . '@example.com';

    // 发送验证码
    $response = callSendCodeAPI($email);

    if (!$response['success']) {
        return [
            'passed' => false,
            'message' => '发送验证码失败',
            'response' => $response
        ];
    }

    // 检查验证码是否保存到文件
    $verificationCodesFile = __DIR__ . '/data/verification_codes.json';
    if (!file_exists($verificationCodesFile)) {
        return [
            'passed' => false,
            'message' => '验证码文件不存在'
        ];
    }

    $codes = json_decode(file_get_contents($verificationCodesFile), true);

    if (!isset($codes[$email])) {
        return [
            'passed' => false,
            'message' => '验证码未保存到文件'
        ];
    }

    $codeData = $codes[$email];

    if (!isset($codeData['code']) || strlen($codeData['code']) !== 6) {
        return [
            'passed' => false,
            'message' => '验证码格式不正确',
            'response' => $codeData
        ];
    }

    if (!isset($codeData['expires_at'])) {
        return [
            'passed' => false,
            'message' => '缺少过期时间',
            'response' => $codeData
        ];
    }

    return [
        'passed' => true,
        'message' => '验证码已正确生成和存储',
        'response' => $codeData
    ];
});

// 测试 8: 检查发送日志记录
runTest('测试8: 检查发送日志记录', function() {
    $email = 'logging' . time() . '@example.com';

    // 清空日志（仅用于测试）
    $emailSendLogFile = __DIR__ . '/data/email_send_log.json';

    // 发送验证码
    $response = callSendCodeAPI($email);

    if (!$response['success']) {
        return [
            'passed' => false,
            'message' => '发送验证码失败',
            'response' => $response
        ];
    }

    // 检查日志是否记录
    if (!file_exists($emailSendLogFile)) {
        return [
            'passed' => false,
            'message' => '发送日志文件不存在'
        ];
    }

    $logs = json_decode(file_get_contents($emailSendLogFile), true);

    if (!isset($logs[$email])) {
        return [
            'passed' => false,
            'message' => '发送日志未记录'
        ];
    }

    $logData = $logs[$email];

    if (!isset($logData['last_sent']) || !isset($logData['today_count'])) {
        return [
            'passed' => false,
            'message' => '日志数据不完整',
            'response' => $logData
        ];
    }

    return [
        'passed' => true,
        'message' => '发送日志已正确记录',
        'response' => $logData
    ];
});

// ============================================================================
// 测试总结
// ============================================================================

echo "\n" . str_repeat('=', 60) . "\n";
echo "测试总结\n";
echo str_repeat('=', 60) . "\n";

$totalTests = count($testResults);
$passedTests = 0;
$failedTests = 0;

foreach ($testResults as $testName => $result) {
    if ($result['passed']) {
        $passedTests++;
        echo "✓ {$testName}\n";
    } else {
        $failedTests++;
        echo "✗ {$testName}: {$result['message']}\n";
    }
}

echo "\n";
echo "总测试数: {$totalTests}\n";
echo "通过: {$passedTests}\n";
echo "失败: {$failedTests}\n";
echo "通过率: " . round(($passedTests / $totalTests) * 100, 2) . "%\n";

echo "\n" . str_repeat('=', 60) . "\n";

if ($failedTests === 0) {
    echo "🎉 所有测试通过！\n";
} else {
    echo "⚠️  有 {$failedTests} 个测试失败，请检查\n";
}

echo str_repeat('=', 60) . "\n";
?>
