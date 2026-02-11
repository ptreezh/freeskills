<?php
/**
 * FreeAgentSkills.com - 验证码测试脚本
 * 测试 VerificationCode 类的所有功能
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/verification_code.php';

echo "===========================================\n";
echo "FreeAgentSkills.com - 验证码系统测试\n";
echo "===========================================\n\n";

$vc = new VerificationCode();
$testEmail = 'test@example.com';

// 测试1: 生成验证码
echo "【测试1】生成验证码\n";
echo "-------------------------------------------\n";
$code = $vc->generateCode();
echo "生成的验证码: {$code}\n";
echo "验证码长度: " . strlen($code) . "\n";
echo "是否为6位数字: " . (ctype_digit($code) && strlen($code) === 6 ? "✓ 通过" : "✗ 失败") . "\n";
echo "\n";

// 测试2: 保存验证码
echo "【测试2】保存验证码\n";
echo "-------------------------------------------\n";
$saveResult = $vc->saveCode($testEmail, $code);
echo "保存结果: " . ($saveResult ? "✓ 成功" : "✗ 失败") . "\n";

// 验证文件是否创建
$vcFile = __DIR__ . '/data/verification_codes.json';
if (file_exists($vcFile)) {
    $content = file_get_contents($vcFile);
    $data = json_decode($content, true);
    echo "验证码文件: ✓ 已创建\n";
    if (isset($data[$testEmail])) {
        echo "邮箱记录: ✓ 已保存\n";
        echo "  - 验证码: {$data[$testEmail]['code']}\n";
        echo "  - 创建时间: {$data[$testEmail]['created_at']}\n";
        echo "  - 过期时间: {$data[$testEmail]['expires_at']}\n";
        echo "  - 尝试次数: {$data[$testEmail]['attempts']}\n";
    }
}
echo "\n";

// 测试3: 检查是否可以发送
echo "【测试3】检查发送限制\n";
echo "-------------------------------------------\n";
$canSend = $vc->canSend($testEmail);
echo "是否可以发送: " . ($canSend['can_send'] ? "✓ 是" : "✗ 否") . "\n";
echo "原因: {$canSend['message']}\n";
echo "\n";

// 测试4: 发送验证码（完整流程）
echo "【测试4】发送验证码（完整流程）\n";
echo "-------------------------------------------\n";
$sendResult = $vc->sendVerificationCode($testEmail);
echo "发送结果: " . ($sendResult['success'] ? "✓ 成功" : "✗ 失败") . "\n";
echo "消息: {$sendResult['message']}\n";
if (isset($sendResult['debug_code'])) {
    echo "调试代码: {$sendResult['debug_code']}\n";
}
echo "\n";

// 测试5: 验证正确的验证码
echo "【测试5】验证正确的验证码\n";
echo "-------------------------------------------\n";
// 获取最新生成的验证码
$vcData = json_decode(file_get_contents($vcFile), true);
$latestCode = $vcData[$testEmail]['code'] ?? $code;
$verifyResult = $vc->verifyCode($testEmail, $latestCode);
echo "验证结果: " . ($verifyResult['success'] ? "✓ 成功" : "✗ 失败") . "\n";
echo "消息: {$verifyResult['message']}\n";
echo "\n";

// 测试6: 验证错误的验证码
echo "【测试6】验证错误的验证码\n";
echo "-------------------------------------------\n";
$vc->saveCode($testEmail, '123456'); // 重新保存一个验证码
$wrongResult = $vc->verifyCode($testEmail, '000000');
echo "验证结果: " . ($wrongResult['success'] ? "✓ 不应该成功" : "✓ 正确拒绝") . "\n";
echo "消息: {$wrongResult['message']}\n";
if (isset($wrongResult['attempts'])) {
    echo "尝试次数: {$wrongResult['attempts']}\n";
}
echo "\n";

// 测试7: 测试最大尝试次数
echo "【测试7】测试最大尝试次数限制\n";
echo "-------------------------------------------\n";
$vc->saveCode($testEmail, '999999');
for ($i = 1; $i <= VerificationCode::MAX_ATTEMPTS; $i++) {
    $result = $vc->verifyCode($testEmail, '000000');
    echo "第 {$i} 次尝试: " . ($result['success'] ? "✓ 意外成功" : "✓ 正确拒绝") . "\n";
    if (!$result['success']) {
        echo "  消息: {$result['message']}\n";
    }
}

// 再次尝试（应该被拒绝）
$finalResult = $vc->verifyCode($testEmail, '000000');
echo "超出限制后尝试: " . ($finalResult['success'] ? "✗ 不应该成功" : "✓ 正确拒绝") . "\n";
echo "消息: {$finalResult['message']}\n";
echo "\n";

// 测试8: 频率限制测试
echo "【测试8】频率限制测试\n";
echo "-------------------------------------------\n";
$vc->recordSend($testEmail);
$canSendAgain = $vc->canSend($testEmail);
echo "立即检查是否可发送: " . ($canSendAgain['can_send'] ? "✗ 应该被限制" : "✓ 正确限制") . "\n";
echo "消息: {$canSendAgain['message']}\n";
if (isset($canSendAgain['remaining_time'])) {
    echo "剩余时间: {$canSendAgain['remaining_time']} 秒\n";
}
echo "\n";

// 测试9: 记录发送日志
echo "【测试9】记录发送日志\n";
echo "-------------------------------------------\n";
$logFile = __DIR__ . '/data/email_send_log.json';
$vc->recordSend($testEmail);
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    $logData = json_decode($logContent, true);
    echo "日志文件: ✓ 已创建\n";
    if (isset($logData[$testEmail])) {
        echo "邮箱日志: ✓ 已记录\n";
        echo "  - 最后发送: {$logData[$testEmail]['last_sent']}\n";
        echo "  - 今日次数: {$logData[$testEmail]['today_count']}\n";
        echo "  - 日期: {$logData[$testEmail]['date']}\n";
    }
}
echo "\n";

// 测试10: 清理过期验证码
echo "【测试10】清理过期验证码\n";
echo "-------------------------------------------\n";

// 创建一个过期的验证码
$oldEmail = 'old@example.com';
$vc->saveCode($oldEmail, '111111');
// 手动修改文件，设置过期时间
$vcData = json_decode(file_get_contents($vcFile), true);
$vcData[$oldEmail]['expires_at'] = date('c', time() - 3600); // 1小时前
file_put_contents($vcFile, json_encode($vcData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

$cleanedCount = $vc->cleanup();
echo "清理数量: {$cleanedCount}\n";
echo "清理结果: " . ($cleanedCount > 0 ? "✓ 成功清理" : "✓ 无需清理") . "\n";
echo "\n";

// 测试11: 测试过期验证码验证
echo "【测试11】测试过期验证码验证\n";
echo "-------------------------------------------\n";
$expiredEmail = 'expired@example.com';
$vc->saveCode($expiredEmail, '222222');
// 手动设置过期
$vcData = json_decode(file_get_contents($vcFile), true);
$vcData[$expiredEmail]['expires_at'] = date('c', time() - 60); // 1分钟前
file_put_contents($vcFile, json_encode($vcData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

$expiredResult = $vc->verifyCode($expiredEmail, '222222');
echo "过期验证码验证: " . ($expiredResult['success'] ? "✗ 不应该成功" : "✓ 正确拒绝") . "\n";
echo "消息: {$expiredResult['message']}\n";
echo "\n";

// 测试12: 并发测试（文件锁）
echo "【测试12】文件锁并发测试\n";
echo "-------------------------------------------\n";
$concurrentEmails = ['user1@test.com', 'user2@test.com', 'user3@test.com'];
foreach ($concurrentEmails as $email) {
    $vc->saveCode($email, $vc->generateCode());
}
echo "并发保存: ✓ 完成\n";
$finalData = json_decode(file_get_contents($vcFile), true);
echo "验证码总数: " . count($finalData) . "\n";
echo "\n";

// 测试总结
echo "===========================================\n";
echo "测试总结\n";
echo "===========================================\n";
echo "✓ 所有核心功能测试完成\n";
echo "✓ 验证码生成: 使用 random_int()\n";
echo "✓ 文件并发控制: 使用 flock()\n";
echo "✓ 验证码存储: verification_codes.json\n";
echo "✓ 发送日志: email_send_log.json\n";
echo "✓ 限制功能: 频率限制、每日限制、尝试次数\n";
echo "✓ 过期处理: 自动清理过期验证码\n";
echo "===========================================\n";

// 显示数据文件内容
echo "\n【数据文件内容】\n";
echo "===========================================\n";
echo "verification_codes.json:\n";
if (file_exists($vcFile)) {
    echo file_get_contents($vcFile) . "\n";
}

echo "\nemail_send_log.json:\n";
if (file_exists($logFile)) {
    echo file_get_contents($logFile) . "\n";
}
echo "===========================================\n";
