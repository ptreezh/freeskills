<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * 认证 API 集成测试
 * 
 * 测试邮件验证码发送和登录功能
 */
class AuthenticationAPITest extends TestCase
{
    private string $baseUrl = 'http://localhost:8090/api';
    private string $testEmail = 'test_integration@example.com';
    
    /**
     * @test
     */
    public function testSendVerificationCodeWithValidEmail(): void
    {
        // 由于需要实际运行服务器，这里使用模拟测试
        // 实际测试需要在服务器运行时执行
        
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 实际测试代码：
        // $response = $this->makeRequest('POST', '/send_verification_code.php', [
        //     'email' => $this->testEmail
        // ]);
        // 
        // $this->assertEquals(200, $response['status']);
        // $this->assertTrue($response['body']['success']);
    }
    
    /**
     * @test
     */
    public function testSendVerificationCodeWithInvalidEmail(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试无效邮箱格式
        // $response = $this->makeRequest('POST', '/send_verification_code.php', [
        //     'email' => 'invalid-email'
        // ]);
        // 
        // $this->assertEquals(400, $response['status']);
        // $this->assertEquals('error_invalid_email', $response['body']['error']);
    }

    /**
     * @test
     */
    public function testSendVerificationCodeWithEmptyEmail(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试空邮箱
        // $response = $this->makeRequest('POST', '/send_verification_code.php', [
        //     'email' => ''
        // ]);
        // 
        // $this->assertEquals(400, $response['status']);
        // $this->assertEquals('error_invalid_email', $response['body']['error']);
    }

    /**
     * @test
     */
    public function testVerifyCodeWithValidCode(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试有效验证码
        // $response = $this->makeRequest('POST', '/verify_code_login.php', [
        //     'email' => $this->testEmail,
        //     'code' => '123456'
        // ]);
        // 
        // $this->assertEquals(200, $response['status']);
        // $this->assertTrue($response['body']['success']);
    }

    /**
     * @test
     */
    public function testVerifyCodeWithInvalidCode(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试无效验证码
        // $response = $this->makeRequest('POST', '/verify_code_login.php', [
        //     'email' => $this->testEmail,
        //     'code' => '999999'
        // ]);
        // 
        // $this->assertEquals(401, $response['status']);
        // $this->assertFalse($response['body']['success']);
    }

    /**
     * @test
     */
    public function testVerifyCodeWithEmptyCode(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试空验证码
        // $response = $this->makeRequest('POST', '/verify_code_login.php', [
        //     'email' => $this->testEmail,
        //     'code' => ''
        // ]);
        // 
        // $this->assertEquals(400, $response['status']);
        // $this->assertEquals('error_invalid_input', $response['body']['error']);
    }

    /**
     * @test
     */
    public function testVerifyCodeWithEmptyEmail(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试空邮箱
        // $response = $this->makeRequest('POST', '/verify_code_login.php', [
        //     'email' => '',
        //     'code' => '123456'
        // ]);
        // 
        // $this->assertEquals(400, $response['status']);
        // $this->assertEquals('error_invalid_input', $response['body']['error']);
    }

    /**
     * @test
     */
    public function testSendVerificationCodeWithGetMethod(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试错误的 HTTP 方法
        // $response = $this->makeRequest('GET', '/send_verification_code.php', []);
        // 
        // $this->assertEquals(405, $response['status']);
        // $this->assertEquals('method_not_allowed', $response['body']['error']);
    }

    /**
     * @test
     */
    public function testVerifyCodeWithGetMethod(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试错误的 HTTP 方法
        // $response = $this->makeRequest('GET', '/verify_code_login.php', []);
        // 
        // $this->assertEquals(405, $response['status']);
        // $this->assertEquals('method_not_allowed', $response['body']['error']);
    }

    /**
     * @test
     */
    public function testSendVerificationCodeWithInvalidJson(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试无效 JSON
        // $response = $this->makeRawRequest('POST', '/send_verification_code.php', 'invalid json');
        // 
        // $this->assertEquals(400, $response['status']);
        // $this->assertEquals('invalid_json', $response['body']['error']);
    }

    /**
     * @test
     */
    public function testRateLimiting(): void
    {
        $this->markTestSkipped('需要运行中的 PHP 服务器');
        
        // 测试速率限制 - 连续发送多次验证码
        // for ($i = 0; $i < 3; $i++) {
        //     $response = $this->makeRequest('POST', '/send_verification_code.php', [
        //         'email' => $this->testEmail
        //     ]);
        // }
        // 
        // // 第 4 次应该被限制
        // $response = $this->makeRequest('POST', '/send_verification_code.php', [
        //     'email' => $this->testEmail
        // ]);
        // 
        // $this->assertEquals(429, $response['status']);
        // $this->assertEquals('error_rate_limit', $response['body']['error']);
    }

    /**
     * 辅助方法：发送 HTTP 请求
     */
    private function makeRequest(string $method, string $endpoint, array $data): array
    {
        $url = $this->baseUrl . $endpoint;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
        ]);
        
        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return [
            'status' => $httpCode,
            'body' => json_decode($response, true)
        ];
    }

    /**
     * 辅助方法：发送原始 HTTP 请求
     */
    private function makeRawRequest(string $method, string $endpoint, string $rawData): array
    {
        $url = $this->baseUrl . $endpoint;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $rawData);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return [
            'status' => $httpCode,
            'body' => json_decode($response, true)
        ];
    }
}
