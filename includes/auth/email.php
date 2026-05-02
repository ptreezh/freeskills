<?php
/**
 * Email - 邮件发送类
 * 支持 SMTP 发送和邮件队列
 */

class Email {
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;
    private $smtpEncryption;
    private $fromAddress;
    private $fromName;
    private $debug;

    public function __construct() {
        $this->smtpHost = defined('MAIL_SMTP_HOST') ? MAIL_SMTP_HOST : 'smtp-pulse.com';
        $this->smtpPort = defined('MAIL_SMTP_PORT') ? MAIL_SMTP_PORT : 587;
        $this->smtpUsername = defined('MAIL_SMTP_USERNAME') ? MAIL_SMTP_USERNAME : '';
        $this->smtpPassword = defined('MAIL_SMTP_PASSWORD') ? MAIL_SMTP_PASSWORD : '';
        $this->smtpEncryption = defined('MAIL_SMTP_ENCRYPTION') ? MAIL_SMTP_ENCRYPTION : 'tls';
        $this->fromAddress = defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : 'noreply@freeagentskills.com';
        $this->fromName = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'FreeAgentSkills.com';
        $this->debug = defined('APP_DEBUG') ? APP_DEBUG : false;
    }

    /**
     * 发送邮件
     *
     * @param string $to 收件人邮箱
     * @param string $subject 邮件主题
     * @param string $body 邮件内容（支持 HTML）
     * @param array $headers 额外头信息
     * @return bool
     */
    public function send($to, $subject, $body, $headers = []) {
        try {
            // 如果 SMTP 凭据未配置，使用 PHP mail() 函数作为回退
            if (empty($this->smtpUsername) || empty($this->smtpPassword)) {
                return $this->sendViaMail($to, $subject, $body, $headers);
            }

            // 使用 SMTP 发送
            return $this->sendViaSMTP($to, $subject, $body, $headers);
        } catch (Exception $e) {
            if ($this->debug) {
                error_log('邮件发送错误: ' . $e->getMessage());
            }
            return false;
        }
    }

    /**
     * 通过 SMTP 发送邮件
     */
    private function sendViaSMTP($to, $subject, $body, $headers = []) {
        $smtp = fsockopen(
            $this->smtpHost,
            $this->smtpPort,
            $errno,
            $errstr,
            30
        );

        if (!$smtp) {
            throw new Exception("无法连接到 SMTP 服务器: $errstr ($errno)");
        }

        // 读取服务器欢迎信息
        $this->readSMTP($smtp);

        // EHLO
        $this->writeSMTP($smtp, "EHLO " . $_SERVER['HTTP_HOST']);
        $this->readSMTP($smtp);

        // STARTTLS (如果使用 TLS)
        if ($this->smtpEncryption === 'tls' && $this->smtpPort === 587) {
            $this->writeSMTP($smtp, "STARTTLS");
            $this->readSMTP($smtp);
            stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

            // 重新 EHLO
            $this->writeSMTP($smtp, "EHLO " . $_SERVER['HTTP_HOST']);
            $this->readSMTP($smtp);
        }

        // AUTH LOGIN
        $this->writeSMTP($smtp, "AUTH LOGIN");
        $this->readSMTP($smtp);

        // 发送用户名
        $this->writeSMTP($smtp, base64_encode($this->smtpUsername));
        $this->readSMTP($smtp);

        // 发送密码
        $this->writeSMTP($smtp, base64_encode($this->smtpPassword));
        $authResponse = $this->readSMTP($smtp);

        if (strpos($authResponse, '235') !== 0) {
            throw new Exception("SMTP 认证失败");
        }

        // MAIL FROM
        $this->writeSMTP($smtp, "MAIL FROM:<" . $this->fromAddress . ">");
        $this->readSMTP($smtp);

        // RCPT TO
        $this->writeSMTP($smtp, "RCPT TO:<" . $to . ">");
        $this->readSMTP($smtp);

        // DATA
        $this->writeSMTP($smtp, "DATA");
        $this->readSMTP($smtp);

        // 构建邮件头
        $mailHeaders = [
            "From: " . $this->fromName . " <" . $this->fromAddress . ">",
            "To: <" . $to . ">",
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Date: " . date('r')
        ];

        // 添加额外头信息
        foreach ($headers as $key => $value) {
            $mailHeaders[] = "$key: $value";
        }

        // 发送邮件内容
        $message = implode("\r\n", $mailHeaders) . "\r\n\r\n" . $body . "\r\n.";
        $this->writeSMTP($smtp, $message);
        $result = $this->readSMTP($smtp);

        // QUIT
        $this->writeSMTP($smtp, "QUIT");
        fclose($smtp);

        return strpos($result, '250') === 0 || strpos($result, '354') === 0;
    }

    /**
     * 通过 PHP mail() 函数发送（回退方案）
     */
    private function sendViaMail($to, $subject, $body, $headers = []) {
        $headers = array_merge([
            "From: " . $this->fromName . " <" . $this->fromAddress . ">",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8"
        ], $headers);

        $headerString = implode("\r\n", $headers);

        return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headerString);
    }

    /**
     * 向 SMTP 服务器写入数据
     */
    private function writeSMTP($smtp, $data) {
        fwrite($smtp, $data . "\r\n");
    }

    /**
     * 从 SMTP 服务器读取数据
     */
    private function readSMTP($smtp) {
        $response = '';
        while ($line = fgets($smtp, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $response;
    }

    /**
     * 验证邮件地址格式
     */
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * 发送验证邮件
     */
    public function sendVerificationEmail($user, $verificationUrl) {
        $subject = '验证您的邮箱 - FreeAgentSkills.com';

        $body = $this->getEmailTemplate('verification', [
            'userName' => $user['name'] ?? $user['email'],
            'verificationUrl' => $verificationUrl,
            'appName' => 'FreeAgentSkills.com'
        ]);

        return $this->send($user['email'], $subject, $body);
    }

    /**
     * 发送密码重置邮件
     */
    public function sendPasswordResetEmail($user, $resetUrl) {
        $subject = '重置您的密码 - FreeAgentSkills.com';

        $body = $this->getEmailTemplate('password_reset', [
            'userName' => $user['name'] ?? $user['email'],
            'resetUrl' => $resetUrl,
            'appName' => 'FreeAgentSkills.com'
        ]);

        return $this->send($user['email'], $subject, $body);
    }

    /**
     * 获取邮件模板
     */
    private function getEmailTemplate($templateName, $data = []) {
        $templateFile = __DIR__ . '/../templates/emails/' . $templateName . '.html.php';

        if (!file_exists($templateFile)) {
            // 默认模板
            return $this->getDefaultTemplate($data);
        }

        ob_start();
        extract($data);
        include $templateFile;
        return ob_get_clean();
    }

    /**
     * 默认邮件模板
     */
    private function getDefaultTemplate($data) {
        $userName = $data['userName'] ?? '用户';
        $appName = $data['appName'] ?? 'FreeAgentSkills.com';
        $actionUrl = $data['verificationUrl'] ?? $data['resetUrl'] ?? '#';
        $actionText = isset($data['verificationUrl']) ? '验证邮箱' : '重置密码';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{$actionText} - {$appName}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px 20px; background: #f8f9fa; }
        .button { display: inline-block; padding: 12px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{$appName}</h1>
        </div>
        <div class="content">
            <h2>您好，{$userName}！</h2>
            <p>请点击下面的按钮{$actionText}：</p>
            <p style="text-align: center;">
                <a href="{$actionUrl}" class="button">{$actionText}</a>
            </p>
            <p>如果按钮无法点击，请复制以下链接到浏览器地址栏：</p>
            <p><a href="{$actionUrl}">{$actionUrl}</a></p>
            <p>此链接将在 24 小时后过期。</p>
        </div>
        <div class="footer">
            <p>© 2024 {$appName}. 保留所有权利。</p>
            <p>如果您没有请求此操作，请忽略此邮件。</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * 获取邮件发送统计
     */
    public function getStats() {
        return [
            'smtp_host' => $this->smtpHost,
            'smtp_port' => $this->smtpPort,
            'from_address' => $this->fromAddress,
            'from_name' => $this->fromName,
            'configured' => !empty($this->smtpUsername) && !empty($this->smtpPassword)
        ];
    }
}
