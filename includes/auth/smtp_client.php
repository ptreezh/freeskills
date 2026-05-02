<?php
/**
 * FreeAgentSkills.com - 简单 SMTP 客户端
 * 支持 TLS 加密和 SMTP 认证
 */

class SimpleSMTPClient {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;
    private $timeout = 30;
    private $socket = null;
    private $debug = false;

    public function __construct($host, $port, $username, $password, $encryption = 'tls') {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->encryption = $encryption;
    }

    public function setDebug($enabled) {
        $this->debug = $enabled;
    }

    private function log($message) {
        if ($this->debug) {
            echo "[DEBUG] $message\n";
        }
    }

    private function readResponse() {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        $this->log("<< $response");
        return $response;
    }

    private function sendCommand($command) {
        $this->log(">> $command");
        fputs($this->socket, $command . "\r\n");
        return $this->readResponse();
    }

    public function connect() {
        $this->log("Connecting to {$this->host}:{$this->port}...");

        if ($this->encryption === 'tls') {
            // 先连接普通 socket，然后升级到 TLS
            $context = stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ]);

            $this->socket = stream_socket_client(
                "{$this->host}:{$this->port}",
                $errno,
                $errstr,
                $this->timeout,
                STREAM_CLIENT_CONNECT,
                $context
            );
        } elseif ($this->encryption === 'ssl') {
            $this->socket = stream_socket_client(
                "ssl://{$this->host}:{$this->port}",
                $errno,
                $errstr,
                $this->timeout
            );
        } else {
            $this->socket = fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
        }

        if (!$this->socket) {
            throw new Exception("Failed to connect to {$this->host}:{$this->port} - $errstr ($errno)");
        }

        $this->log("Connected successfully");
        $greeting = $this->readResponse();

        if (substr($greeting, 0, 3) != '220') {
            throw new Exception("Unexpected greeting: $greeting");
        }

        // 发送 EHLO
        $this->sendCommand('EHLO ' . gethostname());

        // 如果是 TLS，升级连接
        if ($this->encryption === 'tls') {
            $this->sendCommand('STARTTLS');
            stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $this->log("TLS encryption enabled");
            // 重新发送 EHLO
            $this->sendCommand('EHLO ' . gethostname());
        }

        return true;
    }

    public function authenticate() {
        $this->log("Authenticating as {$this->username}...");

        // 使用 AUTH PLAIN
        $credentials = base64_encode("\0" . $this->username . "\0" . $this->password);
        $response = $this->sendCommand('AUTH PLAIN ' . $credentials);

        if (substr($response, 0, 3) != '235') {
            throw new Exception("Authentication failed: $response");
        }

        $this->log("Authentication successful");
        return true;
    }

    public function send($from, $to, $subject, $message, $fromName = '') {
        $this->log("Sending email from $from to $to...");

        // 设置发件人
        $fromCmd = $fromName ? "FROM: <$from> NAME=$fromName" : "FROM:<$from>";
        $response = $this->sendCommand("MAIL FROM:<$from>");
        if (substr($response, 0, 3) != '250') {
            throw new Exception("MAIL FROM failed: $response");
        }

        // 设置收件人
        $response = $this->sendCommand("RCPT TO:<$to>");
        if (substr($response, 0, 3) != '250') {
            throw new Exception("RCPT TO failed: $response");
        }

        // 发送邮件内容
        $this->sendCommand('DATA');

        // 构建邮件头
        $headers = [
            'Date: ' . date('r'),
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            'To: <' . $to . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64'
        ];

        $data = implode("\r\n", $headers) . "\r\n\r\n";
        $data .= chunk_split(base64_encode($message));
        $data .= "\r\n.\r\n";

        $response = $this->sendCommand($data);
        if (substr($response, 0, 3) != '250') {
            throw new Exception("DATA failed: $response");
        }

        $this->log("Email sent successfully");
        return true;
    }

    public function disconnect() {
        if ($this->socket) {
            $this->sendCommand('QUIT');
            fclose($this->socket);
            $this->socket = null;
            $this->log("Disconnected");
        }
    }

    public function __destruct() {
        $this->disconnect();
    }
}
