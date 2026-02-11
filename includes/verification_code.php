<?php
/**
 * FreeAgentSkills.com - 验证码管理类
 * 处理验证码生成、存储、验证和邮件发送
 */

require_once __DIR__ . '/smtp_client.php';

class VerificationCode {
    // 验证码配置常量
    const CODE_LENGTH = 6;
    const CODE_EXPIRY = 600; // 10分钟（秒）
    const MAX_ATTEMPTS = 3;
    const RATE_LIMIT = 60; // 60秒频率限制
    const DAILY_LIMIT = 5; // 每日限制5次

    private $verificationCodesFile;
    private $emailSendLogFile;
    private $smtpClient;

    public function __construct() {
        $this->verificationCodesFile = __DIR__ . '/../data/verification_codes.json';
        $this->emailSendLogFile = __DIR__ . '/../data/email_send_log.json';

        // 初始化数据文件
        $this->initializeDataFiles();

        // 初始化SMTP客户端
        $this->initializeSMTP();
    }

    /**
     * 初始化数据文件
     */
    private function initializeDataFiles() {
        if (!file_exists($this->verificationCodesFile)) {
            $this->writeJsonFile($this->verificationCodesFile, []);
        }

        if (!file_exists($this->emailSendLogFile)) {
            $this->writeJsonFile($this->emailSendLogFile, []);
        }
    }

    /**
     * 初始化SMTP客户端
     */
    private function initializeSMTP() {
        if (!empty(MAIL_SMTP_HOST) && !empty(MAIL_SMTP_USERNAME)) {
            $this->smtpClient = new SimpleSMTPClient(
                MAIL_SMTP_HOST,
                MAIL_SMTP_PORT,
                MAIL_SMTP_USERNAME,
                MAIL_SMTP_PASSWORD,
                MAIL_SMTP_ENCRYPTION
            );
        }
    }

    /**
     * 生成6位随机数字验证码
     * 使用 random_int() 确保密码学安全性
     */
    public function generateCode() {
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= random_int(0, 9);
        }
        return $code;
    }

    /**
     * 保存验证码到 data/verification_codes.json
     * @param string $email 邮箱地址
     * @param string $code 验证码
     * @return bool
     */
    public function saveCode($email, $code) {
        $now = date('c'); // ISO 8601格式
        $expiresAt = date('c', time() + self::CODE_EXPIRY);

        $codes = $this->readJsonFile($this->verificationCodesFile);
        $codes[$email] = [
            'code' => $code,
            'created_at' => $now,
            'expires_at' => $expiresAt,
            'attempts' => 0
        ];

        return $this->writeJsonFile($this->verificationCodesFile, $codes);
    }

    /**
     * 验证验证码是否正确
     * @param string $email 邮箱地址
     * @param string $code 用户输入的验证码
     * @return array ['success' => bool, 'message' => string]
     */
    public function verifyCode($email, $code) {
        $codes = $this->readJsonFile($this->verificationCodesFile);

        // 检查验证码是否存在
        if (!isset($codes[$email])) {
            return [
                'success' => false,
                'message' => '验证码不存在或已过期'
            ];
        }

        $record = $codes[$email];
        $now = time();
        $expiresAt = strtotime($record['expires_at']);

        // 检查是否过期
        if ($now > $expiresAt) {
            unset($codes[$email]);
            $this->writeJsonFile($this->verificationCodesFile, $codes);
            return [
                'success' => false,
                'message' => '验证码已过期，请重新获取'
            ];
        }

        // 检查尝试次数
        if ($record['attempts'] >= self::MAX_ATTEMPTS) {
            unset($codes[$email]);
            $this->writeJsonFile($this->verificationCodesFile, $codes);
            return [
                'success' => false,
                'message' => '验证码尝试次数过多，请重新获取'
            ];
        }

        // 验证码错误
        if ($record['code'] !== $code) {
            $codes[$email]['attempts']++;
            $this->writeJsonFile($this->verificationCodesFile, $codes);

            $remainingAttempts = self::MAX_ATTEMPTS - $codes[$email]['attempts'];
            return [
                'success' => false,
                'message' => "验证码错误，还可尝试 {$remainingAttempts} 次",
                'attempts' => $codes[$email]['attempts']
            ];
        }

        // 验证成功，删除验证码
        unset($codes[$email]);
        $this->writeJsonFile($this->verificationCodesFile, $codes);

        return [
            'success' => true,
            'message' => '验证码验证成功'
        ];
    }

    /**
     * 检查是否可以发送验证码
     * 检查频率限制和每日限制
     * @param string $email 邮箱地址
     * @return array ['can_send' => bool, 'message' => string]
     */
    public function canSend($email) {
        $logs = $this->readJsonFile($this->emailSendLogFile);
        $now = time();
        $today = date('Y-m-d');

        // 如果没有发送记录，可以发送
        if (!isset($logs[$email])) {
            return [
                'can_send' => true,
                'message' => '可以发送验证码'
            ];
        }

        $log = $logs[$email];
        $lastSent = strtotime($log['last_sent']);

        // 检查频率限制（60秒）
        if (($now - $lastSent) < self::RATE_LIMIT) {
            $remainingTime = self::RATE_LIMIT - ($now - $lastSent);
            return [
                'can_send' => false,
                'message' => "发送过于频繁，请在 {$remainingTime} 秒后重试",
                'remaining_time' => $remainingTime
            ];
        }

        // 检查每日限制（5次）
        if ($log['date'] === $today && $log['today_count'] >= self::DAILY_LIMIT) {
            return [
                'can_send' => false,
                'message' => '今日发送次数已达上限，请明天再试'
            ];
        }

        return [
            'can_send' => true,
            'message' => '可以发送验证码'
        ];
    }

    /**
     * 记录发送到 data/email_send_log.json
     * @param string $email 邮箱地址
     * @return bool
     */
    public function recordSend($email) {
        $logs = $this->readJsonFile($this->emailSendLogFile);
        $now = date('c');
        $today = date('Y-m-d');

        if (!isset($logs[$email]) || $logs[$email]['date'] !== $today) {
            // 新的一天，重置计数
            $logs[$email] = [
                'last_sent' => $now,
                'today_count' => 1,
                'date' => $today
            ];
        } else {
            // 同一天，增加计数
            $logs[$email]['last_sent'] = $now;
            $logs[$email]['today_count']++;
        }

        return $this->writeJsonFile($this->emailSendLogFile, $logs);
    }

    /**
     * 清理过期的验证码
     * @return int 清理的数量
     */
    public function cleanup() {
        $codes = $this->readJsonFile($this->verificationCodesFile);
        $now = time();
        $cleaned = 0;

        foreach ($codes as $email => $record) {
            $expiresAt = strtotime($record['expires_at']);
            if ($now > $expiresAt) {
                unset($codes[$email]);
                $cleaned++;
            }
        }

        if ($cleaned > 0) {
            $this->writeJsonFile($this->verificationCodesFile, $codes);
        }

        return $cleaned;
    }

    /**
     * 发送验证码邮件
     * @param string $email 邮箱地址
     * @param string $code 验证码
     * @return array ['success' => bool, 'message' => string]
     */
    public function sendCode($email, $code) {
        // 如果没有配置SMTP，返回模拟成功（用于测试）
        if (!$this->smtpClient) {
            error_log("[VerificationCode] SMTP未配置，模拟发送验证码到 {$email}: {$code}");
            return [
                'success' => true,
                'message' => '验证码已生成（SMTP未配置，仅用于测试）',
                'debug_code' => $code
            ];
        }

        try {
            $this->smtpClient->connect();
            $this->smtpClient->authenticate();

            $subject = 'FreeAgentSkills.com 登录验证码';
            $message = "您好，\n\n";
            $message .= "您的登录验证码是：{$code}\n\n";
            $message .= "有效期：10分钟\n";
            $message .= "请勿将验证码告知他人。\n\n";
            $message .= "FreeAgentSkills.com";

            $this->smtpClient->send(
                MAIL_FROM_ADDRESS,
                $email,
                $subject,
                $message,
                MAIL_FROM_NAME
            );

            $this->smtpClient->disconnect();

            return [
                'success' => true,
                'message' => '验证码已发送到您的邮箱'
            ];

        } catch (Exception $e) {
            error_log("[VerificationCode] 发送邮件失败: " . $e->getMessage());
            return [
                'success' => false,
                'message' => '发送验证码失败：' . $e->getMessage()
            ];
        }
    }

    /**
     * 完整的发送验证码流程
     * 1. 检查是否可以发送
     * 2. 生成验证码
     * 3. 保存验证码
     * 4. 发送邮件
     * 5. 记录发送日志
     * 6. 清理过期验证码
     *
     * @param string $email 邮箱地址
     * @return array ['success' => bool, 'message' => string, 'debug_code' => string]
     */
    public function sendVerificationCode($email) {
        // 1. 检查是否可以发送
        $canSend = $this->canSend($email);
        if (!$canSend['can_send']) {
            return [
                'success' => false,
                'message' => $canSend['message']
            ];
        }

        // 2. 生成验证码
        $code = $this->generateCode();

        // 3. 保存验证码
        if (!$this->saveCode($email, $code)) {
            return [
                'success' => false,
                'message' => '保存验证码失败'
            ];
        }

        // 4. 发送邮件
        $sendResult = $this->sendCode($email, $code);
        if (!$sendResult['success']) {
            return $sendResult;
        }

        // 5. 记录发送日志
        $this->recordSend($email);

        // 6. 清理过期验证码（异步清理）
        $this->cleanup();

        return $sendResult;
    }

    /**
     * 读取JSON文件（带文件锁）
     * @param string $filePath 文件路径
     * @return array
     */
    private function readJsonFile($filePath) {
        if (!file_exists($filePath)) {
            return [];
        }

        $fp = fopen($filePath, 'r');
        if (flock($fp, LOCK_SH)) {
            $content = stream_get_contents($fp);
            flock($fp, LOCK_UN);
            fclose($fp);

            $data = json_decode($content, true);
            return $data ?: [];
        }

        fclose($fp);
        return [];
    }

    /**
     * 写入JSON文件（带文件锁）
     * @param string $filePath 文件路径
     * @param array $data 数据
     * @return bool
     */
    private function writeJsonFile($filePath, $data) {
        $fp = fopen($filePath, 'c');
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            fwrite($fp, $json);
            flock($fp, LOCK_UN);
            fclose($fp);
            return true;
        }

        fclose($fp);
        return false;
    }
}
