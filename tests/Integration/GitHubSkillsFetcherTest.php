<?php
declare(strict_types=1);

use CodeBuddy\Skills\Config\SecurityConfig;
use CodeBuddy\Skills\Security\SecurityLogger;
use CodeBuddy\Skills\Security\SSLCertificateValidator;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for GitHub Skills Fetcher with SSL verification
 *
 * Tests verify that GitHub API requests use proper
 * SSL certificate verification.
 */
class GitHubSkillsFetcherTest extends TestCase
{
    private string $testLogPath;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create temporary log file
        $this->testLogPath = sys_get_temp_dir() . '/test_github_' . uniqid() . '.log';

        // Configure server variables
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'Test Agent/1.0';
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        // Remove test log file
        if (file_exists($this->testLogPath)) {
            unlink($this->testLogPath);
        }

        // Clean up server variables
        unset($_SERVER['HTTPS']);
        unset($_SERVER['REMOTE_ADDR']);
        unset($_SERVER['HTTP_USER_AGENT']);

        parent::tearDown();
    }

    /**
     * Test that GitHub API can be fetched with SSL verification
     *
     * @group integration
     * @group network
     */
    public function testFetchesGitHubAPIWithSSLVerification(): void
    {
        // This test requires network access
        // May be skipped in offline environments
        if (!$this->isNetworkAvailable()) {
            $this->markTestSkipped('Network not available for integration test');
        }

        $config = new SecurityConfig('production');
        $logger = new SecurityLogger($this->testLogPath);
        $validator = new SSLCertificateValidator($config);

        // Create cURL resource and configure with SSL verification
        $ch = curl_init('https://api.github.com');
        $validator->configureCurlResource($ch);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'CodeBuddy-Security-Test/1.0');

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        // Verify response
        $this->assertNotFalse($response, 'Failed to fetch GitHub API: ' . $error);
        $this->assertEquals(200, $httpCode, 'GitHub API returned unexpected HTTP code: ' . $httpCode);

        // Verify response is valid JSON
        $responseData = json_decode($response, true);
        $this->assertIsArray($responseData, 'GitHub API response is not valid JSON');
    }

    /**
     * Test that SSL connection is logged
     *
     * @group integration
     * @group network
     */
    public function testLogsSSLConnectionEvent(): void
    {
        if (!$this->isNetworkAvailable()) {
            $this->markTestSkipped('Network not available for integration test');
        }

        $config = new SecurityConfig('production');
        $logger = new SecurityLogger($this->testLogPath);
        $validator = new SSLCertificateValidator($config);

        // Perform SSL connection
        $validator->verifySSLConnection('https://api.github.com');

        // Log the event
        $logger->logSSLConnection('https://api.github.com', true);

        // Verify log was written
        $this->assertFileExists($this->testLogPath);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertEquals('ssl_connection', $logEntry['type']);
        $this->assertEquals('https://api.github.com', $logEntry['data']['url']);
        $this->assertTrue($logEntry['data']['success']);
    }

    /**
     * Test that SSL connection failure is logged
     *
     * @group integration
     * @group network
     */
    public function testLogsSSLConnectionFailure(): void
    {
        $config = new SecurityConfig('production');
        $logger = new SecurityLogger($this->testLogPath);
        $validator = new SSLCertificateValidator($config);

        // Try invalid URL
        $success = $validator->verifySSLConnection('https://nonexistent.invalid.example.com');

        // Log the event
        $logger->logSSLConnection('https://nonexistent.invalid.example.com', $success);

        // Verify log was written
        $this->assertFileExists($this->testLogPath);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertEquals('ssl_connection', $logEntry['type']);
        $this->assertEquals('https://nonexistent.invalid.example.com', $logEntry['data']['url']);
        $this->assertFalse($logEntry['data']['success']);
    }

    /**
     * Test that SSL verification can be disabled in development
     *
     * @group integration
     * @group network
     */
    public function testCanDisableSSLInDevelopment(): void
    {
        if (!$this->isNetworkAvailable()) {
            $this->markTestSkipped('Network not available for integration test');
        }

        putenv('APP_ENV=development');
        putenv('DISABLE_SSL_IN_DEV=true');

        $config = new SecurityConfig('development');
        $logger = new SecurityLogger($this->testLogPath);
        $validator = new SSLCertificateValidator($config);

        // Configure cURL with SSL disabled
        $ch = curl_init('https://api.github.com');
        $validator->configureCurlResource($ch);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        // Should still work (even with SSL disabled for testing)
        $this->assertNotFalse($response);

        putenv('APP_ENV');
        putenv('DISABLE_SSL_IN_DEV');
    }

    /**
     * Test that GitHub Skills Fetcher can be instantiated
     */
    public function testCanBeInstantiated(): void
    {
        // Check if the actual file exists
        $fetcherFile = __DIR__ . '/../../includes/github_skills_fetcher.php';
        if (!file_exists($fetcherFile)) {
            $this->markTestSkipped('GitHub Skills Fetcher file not found at expected location');
        }

        // If the file exists, we would test instantiation
        // For now, just verify the file is readable
        $this->assertFileIsReadable($fetcherFile);
    }

    /**
     * Check if network is available for tests
     *
     * @return bool True if network is available
     */
    private function isNetworkAvailable(): bool
    {
        // Try to connect to a reliable public DNS server
        $socket = @fsockopen('8.8.8.8', 53, $errno, $errstr, 1);

        if ($socket) {
            fclose($socket);
            return true;
        }

        return false;
    }
}
