<?php
declare(strict_types=1);

use CodeBuddy\Skills\Security\SecurityLogger;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for SecurityLogger class
 *
 * Tests verify that the security logger correctly creates log directories,
 * logs various security events, and formats log entries as JSON.
 */
class SecurityLoggerTest extends TestCase
{
    private string $testLogPath;
    private SecurityLogger $logger;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create a temporary log file path for testing
        $tempDir = sys_get_temp_dir();
        $this->testLogPath = $tempDir . '/test_security_' . uniqid() . '.log';

        // Clean up existing test log file if it exists
        if (file_exists($this->testLogPath)) {
            unlink($this->testLogPath);
        }

        // Set up mock server variables for logging context
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'Test Agent/1.0';

        // Create logger instance
        $this->logger = new SecurityLogger($this->testLogPath);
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

        // Clean up test log directory if empty
        $testDir = dirname($this->testLogPath);
        $files = glob($testDir . '/test_security_*.log');
        if (empty($files) && is_dir($testDir)) {
            @rmdir($testDir);
        }

        // Clean up server variables
        unset($_SERVER['REMOTE_ADDR']);
        unset($_SERVER['HTTP_USER_AGENT']);

        parent::tearDown();
    }

    /**
     * Test that log directory is created when logger is instantiated
     */
    public function testCreatesLogDirectory(): void
    {
        $logDir = dirname($this->testLogPath);
        $this->assertFileExists($logDir);
        $this->assertTrue(is_dir($logDir));
    }

    /**
     * Test that SSL connection success event is logged correctly
     */
    public function testLogsSSLConnectionSuccess(): void
    {
        $this->logger->logSSLConnection('https://example.com', true);

        $this->assertFileExists($this->testLogPath);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertIsArray($logEntry);
        $this->assertEquals('ssl_connection', $logEntry['type']);
        $this->assertEquals('https://example.com', $logEntry['data']['url']);
        $this->assertTrue($logEntry['data']['success']);
    }

    /**
     * Test that SSL connection failure event is logged correctly
     */
    public function testLogsSSLConnectionFailure(): void
    {
        $this->logger->logSSLConnection('https://example.com', false);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertEquals('ssl_connection', $logEntry['type']);
        $this->assertEquals('https://example.com', $logEntry['data']['url']);
        $this->assertFalse($logEntry['data']['success']);
    }

    /**
     * Test that session event is logged correctly
     */
    public function testLogsSessionEvent(): void
    {
        $this->logger->logSessionEvent('session_started', ['user_id' => 'test_user']);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertEquals('session_event', $logEntry['type']);
        $this->assertEquals('session_started', $logEntry['data']['event']);
        $this->assertEquals('test_user', $logEntry['data']['user_id']);
    }

    /**
     * Test that suspicious activity is logged with ALERT level
     */
    public function testLogsSuspiciousActivity(): void
    {
        $this->logger->logSuspiciousActivity('invalid_session_id', ['provided_id' => 'malicious']);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertEquals('suspicious_activity', $logEntry['type']);
        $this->assertEquals('ALERT', $logEntry['level']);
        $this->assertEquals('invalid_session_id', $logEntry['data']['event']);
        $this->assertEquals('malicious', $logEntry['data']['provided_id']);
    }

    /**
     * Test that log entry contains valid timestamp
     */
    public function testLogEntryContainsTimestamp(): void
    {
        $this->logger->logSSLConnection('https://example.com', true);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertArrayHasKey('timestamp', $logEntry);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $logEntry['timestamp']);
    }

    /**
     * Test that log entry contains IP address and user agent
     */
    public function testLogEntryContainsIpAndUserAgent(): void
    {
        $this->logger->logSSLConnection('https://example.com', true);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertEquals('127.0.0.1', $logEntry['ip']);
        $this->assertEquals('Test Agent/1.0', $logEntry['user_agent']);
    }

    /**
     * Test that multiple log entries are appended correctly
     */
    public function testAppendsToLogFile(): void
    {
        $this->logger->logSSLConnection('https://example.com', true);
        $this->logger->logSSLConnection('https://example2.com', false);

        $logContent = file_get_contents($this->testLogPath);
        $lines = array_filter(explode("\n", trim($logContent)));

        $this->assertCount(2, $lines);

        // Parse both entries
        $entry1 = json_decode($lines[0], true);
        $entry2 = json_decode($lines[1], true);

        $this->assertEquals('https://example.com', $entry1['data']['url']);
        $this->assertEquals('https://example2.com', $entry2['data']['url']);
    }

    /**
     * Test that default log path is used when no path is provided
     */
    public function testUsesDefaultLogPathWhenNoneProvided(): void
    {
        // Create logger with no path parameter
        $defaultLogger = new SecurityLogger();

        // Get the log path via reflection
        $reflection = new \ReflectionClass($defaultLogger);
        $property = $reflection->getProperty('logFilePath');
        $property->setAccessible(true);
        $logPath = $property->getValue($defaultLogger);

        $this->assertStringContainsString('logs/security.log', $logPath);
    }

    /**
     * Test that log entry has INFO level for non-alert events
     */
    public function testLogEntryHasInfoLevelForNonAlertEvents(): void
    {
        $this->logger->logSSLConnection('https://example.com', true);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertEquals('INFO', $logEntry['level']);
    }

    /**
     * Test that log entry contains all required fields
     */
    public function testLogEntryContainsAllRequiredFields(): void
    {
        $this->logger->logSSLConnection('https://example.com', true);

        $logContent = file_get_contents($this->testLogPath);
        $logEntry = json_decode($logContent, true);

        $this->assertArrayHasKey('timestamp', $logEntry);
        $this->assertArrayHasKey('type', $logEntry);
        $this->assertArrayHasKey('level', $logEntry);
        $this->assertArrayHasKey('data', $logEntry);
        $this->assertArrayHasKey('ip', $logEntry);
        $this->assertArrayHasKey('user_agent', $logEntry);
    }
}
