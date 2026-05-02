<?php
/**
 * SendPulse 邮件服务测试脚本
 * 用于验证 SendPulse SMTP 配置是否正确
 */

echo "==========================================\n";
echo "SendPulse 邮件服务测试\n";
echo "==========================================\n\n";

// 加载配置
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/email.php';

// 检查配置
echo "1. 检查邮件配置...\n";
$email = new Email();
$stats = $email->getStats();

echo "   SMTP 服务器: {$stats['smtp_host']}\n";
echo "   SMTP 端口: {$stats['smtp_port']}\n";
echo "   发件人邮箱: {$stats['from_address']}\n";
echo "   发件人名称: {$stats['from_name']}\n";
echo "   配置状态: " . ($stats['configured'] ? "✅ 已配置" : "❌ 未配置") . "\n\n";

if (!$stats['configured']) {
    echo "⚠️  警告: SMTP 用户名或密码未配置！\n";
    echo "   请编辑 config.env.php 文件并设置以下值:\n";
    echo "   - MAIL_SMTP_USERNAME\n";
    echo "   - MAIL_SMTP_PASSWORD\n\n";
    echo "   参考文档: SENDPULSE_SETUP_GUIDE.md\n";
    exit(1);
}

// 测试邮件地址
$testEmail = 'test@example.com'; // 修改为你的测试邮箱

echo "2. 测试邮件发送...\n";
echo "   收件人: {$testEmail}\n";
echo "   主题: SendPulse 测试邮件\n\n";

// 发送测试邮件
$result = $email->send(
    $testEmail,
    'SendPulse 测试邮件 - ' . date('Y-m-d H:i:s'),
    '<h1>测试成功！</h1><p>如果您的邮箱收到这封邮件，说明 SendPulse 配置正确。</p><p>发送时间: ' . date('Y-m-d H:i:s') . '</p>'
);

if ($result) {
    echo "✅ 邮件发送成功！\n";
    echo "   请检查收件箱 (或垃圾邮件箱) 确认是否收到邮件。\n\n";
} else {
    echo "❌ 邮件发送失败！\n";
    echo "   可能的原因:\n";
    echo "   - SMTP 凭据错误\n";
    echo "   - 网络连接问题\n";
    echo "   - SendPulse 服务暂时不可用\n";
    echo "   - 防火墙阻止了 SMTP 端口\n\n";
}

// 测试验证邮件
echo "3. 测试验证邮件模板...\n";

$testUser = [
    'email' => $testEmail,
    'name' => '测试用户'
];

$verificationUrl = 'https://freeagentskills.com/verify?token=test_token_12345';

$result = $email->sendVerificationEmail($testUser, $verificationUrl);

if ($result) {
    echo "✅ 验证邮件发送成功！\n";
    echo "   验证链接: {$verificationUrl}\n\n";
} else {
    echo "❌ 验证邮件发送失败！\n\n";
}

// 测试密码重置邮件
echo "4. 测试密码重置邮件模板...\n";

$resetUrl = 'https://freeagentskills.com/reset-password?token=test_token_67890';

$result = $email->sendPasswordResetEmail($testUser, $resetUrl);

if ($result) {
    echo "✅ 密码重置邮件发送成功！\n";
    echo "   重置链接: {$resetUrl}\n\n";
} else {
    echo "❌ 密码重置邮件发送失败！\n\n";
}

echo "==========================================\n";
echo "测试完成！\n";
echo "==========================================\n\n";

if ($stats['configured']) {
    echo "💡 下一步:\n";
    echo "1. 检查测试邮箱是否收到邮件\n";
    echo "2. 如果邮件在垃圾邮件箱，请将发件人添加到白名单\n";
    echo "3. 在生产环境中使用真实的用户邮箱进行测试\n";
    echo "4. 监控 SendPulse 控制面板中的邮件统计\n\n";
}

echo "📚 参考文档:\n";
echo "- SENDPULSE_SETUP_GUIDE.md - 完整的 SendPulse 配置指南\n";
echo "- config.env.php - 邮件服务配置文件\n";
echo "- includes/email.php - 邮件发送类\n";
