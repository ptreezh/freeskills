<?php
/**
 * TDD Test: ErrorLogger Model
 * This test file is written FIRST (Red phase)
 * Run with: ./php/php.exe ./vendor/bin/phpunit tests/models/ErrorLoggerTest.php
 */

use PHPUnit\Framework\TestCase;

class ErrorLoggerTest extends TestCase
{
    private string $testLogPath;
    private ErrorLogger $logger;

    protected function setUp(): void
    {
        // Create temporary test log file
        $this->testLogPath = sys_get_temp_dir() . '/test_errors_' . uniqid() . '.json';
        $this->logger = new ErrorLogger($this->testLogPath);
    }

    protected function tearDown(): void
    {
        // Clean up test file
        if (file_exists($this->testLogPath)) {
            unlink($this->testLogPath);
        }
    }

    /**
     * Test 1: Log error and verify file created
     * GIVEN an ErrorLogger instance
     * WHEN we log an error
     * THEN the log file should be created with the error entry
     */
    public function testLogErrorCreatesFile()
    {
        // Arrange
        $error = new AppError("Test error", "ERR-001", ErrorSeverity::ERROR, ErrorType::VALIDATION);
        $context = [
            'timestamp' => time(),
            'uri' => '/test',
            'method' => 'GET',
            'user_id' => 'user_123',
            'ip' => '127.0.0.1'
        ];

        // Act
        $this->logger->log($error, $context);

        // Assert
        $this->assertFileExists($this->testLogPath);
        $content = file_get_contents($this->testLogPath);
        $this->assertNotEmpty($content);
    }

    /**
     * Test 2: Verify log entry format
     * GIVEN an error with context
     * WHEN we log it
     * THEN the log entry should contain all required fields
     */
    public function testLogEntryFormat()
    {
        // Arrange
        $timestamp = time();
        $error = new AppError("Database connection failed", "ERR-003", ErrorSeverity::CRITICAL, ErrorType::DATABASE);
        $context = [
            'timestamp' => $timestamp,
            'uri' => '/api/skills',
            'method' => 'POST',
            'user_id' => 'user_456',
            'ip' => '192.168.1.1'
        ];

        // Act
        $this->logger->log($error, $context);
        $content = file_get_contents($this->testLogPath);
        $entries = json_decode($content, true);

        // Assert
        $this->assertIsArray($entries);
        $this->assertCount(1, $entries);
        $this->assertEquals("Database connection failed", $entries[0]['message']);
        $this->assertEquals("ERR-003", $entries[0]['code']);
        $this->assertEquals("CRITICAL", $entries[0]['severity']);
        $this->assertEquals("DATABASE", $entries[0]['type']);
        $this->assertEquals($timestamp, $entries[0]['timestamp']);
        $this->assertEquals('/api/skills', $entries[0]['context']['uri']);
        $this->assertEquals('POST', $entries[0]['context']['method']);
        $this->assertEquals('user_456', $entries[0]['context']['user_id']);
        $this->assertEquals('192.168.1.1', $entries[0]['context']['ip']);
    }

    /**
     * Test 3: Test log rotation at size limit
     * GIVEN a log file that exceeds the size limit
     * WHEN we log a new error
     * THEN old entries should be removed to maintain size limit
     */
    public function testLogRotationAtSizeLimit()
    {
        // Arrange
        $maxSize = 1024; // 1KB for testing
        $smallLogger = new ErrorLogger($this->testLogPath, $maxSize);

        // Create many errors to exceed size limit
        for ($i = 0; $i < 100; $i++) {
            $error = new AppError("Error {$i}", "ERR-{$i}", ErrorSeverity::INFO, ErrorType::VALIDATION);
            $context = ['timestamp' => time(), 'uri' => '/', 'method' => 'GET'];
            $smallLogger->log($error, $context);
        }

        // Act
        $content = file_get_contents($this->testLogPath);
        $fileSize = filesize($this->testLogPath);

        // Assert
        $this->assertLessThanOrEqual($maxSize, $fileSize, "Log file should not exceed max size");
        $entries = json_decode($content, true);
        $this->assertGreaterThan(0, count($entries), "Should have some entries after rotation");
    }

    /**
     * Test 4: Test multiple log entries accumulate
     * GIVEN multiple errors
     * WHEN we log them
     * THEN all entries should be in the log file
     */
    public function testMultipleLogEntries()
    {
        // Arrange
        $errors = [
            new AppError("First error", "ERR-001", ErrorSeverity::WARNING, ErrorType::VALIDATION),
            new AppError("Second error", "ERR-002", ErrorSeverity::ERROR, ErrorType::FILESYSTEM),
            new AppError("Third error", "ERR-003", ErrorSeverity::CRITICAL, ErrorType::DATABASE)
        ];

        $context = ['timestamp' => time(), 'uri' => '/test', 'method' => 'GET'];

        // Act
        foreach ($errors as $error) {
            $this->logger->log($error, $context);
        }

        // Assert
        $content = file_get_contents($this->testLogPath);
        $entries = json_decode($content, true);

        $this->assertCount(3, $entries);
        $this->assertEquals("First error", $entries[0]['message']);
        $this->assertEquals("Second error", $entries[1]['message']);
        $this->assertEquals("Third error", $entries[2]['message']);
    }

    /**
     * Test 5: Test file locking for concurrent writes
     * GIVEN multiple loggers writing to the same file
     * WHEN they log simultaneously
     * THEN all writes should be successful without corruption
     */
    public function testConcurrentWritesWithFileLocking()
    {
        // Arrange
        $errors = [];
        for ($i = 0; $i < 10; $i++) {
            $errors[] = new AppError("Concurrent error {$i}", "ERR-{$i}", ErrorSeverity::INFO, ErrorType::VALIDATION);
        }

        // Act - Simulate concurrent writes
        $processes = [];
        foreach ($errors as $i => $error) {
            $pid = pcntl_fork();
            if ($pid == -1) {
                // Fork not available, test sequentially
                $context = ['timestamp' => time(), 'uri' => '/', 'method' => 'GET'];
                $this->logger->log($error, $context);
            } elseif ($pid == 0) {
                // Child process
                $childLogger = new ErrorLogger($this->testLogPath);
                $context = ['timestamp' => time(), 'uri' => '/', 'method' => 'GET'];
                $childLogger->log($error, $context);
                exit(0);
            } else {
                $processes[] = $pid;
            }
        }

        // Wait for all child processes
        foreach ($processes as $pid) {
            pcntl_waitpid($pid, $status);
        }

        // Assert
        $content = file_get_contents($this->testLogPath);
        $entries = json_decode($content, true);

        // Verify JSON is valid (not corrupted)
        $this->assertIsArray($entries);
        $this->assertGreaterThan(0, count($entries));
    }

    /**
     * Test 6: Test append mode (new logs added to existing)
     * GIVEN an existing log file
     * WHEN we create a new ErrorLogger and log
     * THEN new entries should be appended, not replace
     */
    public function testAppendMode()
    {
        // Arrange - Create initial log
        $error1 = new AppError("First", "ERR-001", ErrorSeverity::INFO, ErrorType::VALIDATION);
        $this->logger->log($error1, ['timestamp' => time()]);

        // Act - Create new logger instance and add more
        $logger2 = new ErrorLogger($this->testLogPath);
        $error2 = new AppError("Second", "ERR-002", ErrorSeverity::INFO, ErrorType::VALIDATION);
        $logger2->log($error2, ['timestamp' => time()]);

        // Assert
        $content = file_get_contents($this->testLogPath);
        $entries = json_decode($content, true);

        $this->assertCount(2, $entries);
        $this->assertEquals("First", $entries[0]['message']);
        $this->assertEquals("Second", $entries[1]['message']);
    }

    /**
     * Test 7: Test getStats method
     * GIVEN a logger with some entries
     * WHEN we call getStats
     * THEN it should return error statistics
     */
    public function testGetStats()
    {
        // Arrange
        $errors = [
            new AppError("Info", "ERR-001", ErrorSeverity::INFO, ErrorType::VALIDATION),
            new AppError("Warning", "ERR-002", ErrorSeverity::WARNING, ErrorType::VALIDATION),
            new AppError("Error", "ERR-003", ErrorSeverity::ERROR, ErrorType::DATABASE),
            new AppError("Critical", "ERR-004", ErrorSeverity::CRITICAL, ErrorType::DATABASE),
        ];

        $context = ['timestamp' => time(), 'uri' => '/', 'method' => 'GET'];

        foreach ($errors as $error) {
            $this->logger->log($error, $context);
        }

        // Act
        $stats = $this->logger->getStats();

        // Assert
        $this->assertEquals(4, $stats['total']);
        $this->assertEquals(1, $stats['by_severity']['INFO']);
        $this->assertEquals(1, $stats['by_severity']['WARNING']);
        $this->assertEquals(1, $stats['by_severity']['ERROR']);
        $this->assertEquals(1, $stats['by_severity']['CRITICAL']);
        $this->assertEquals(2, $stats['by_type']['DATABASE']);
        $this->assertEquals(2, $stats['by_type']['VALIDATION']);
    }

    /**
     * Test 8: Test getRecent method
     * GIVEN a logger with multiple entries
     * WHEN we call getRecent with a limit
     * THEN it should return the most recent entries
     */
    public function testGetRecent()
    {
        // Arrange
        for ($i = 0; $i < 10; $i++) {
            $error = new AppError("Error {$i}", "ERR-{$i}", ErrorSeverity::INFO, ErrorType::VALIDATION);
            $this->logger->log($error, ['timestamp' => time() + $i]);
            usleep(1000); // Ensure different timestamps
        }

        // Act
        $recent = $this->logger->getRecent(5);

        // Assert
        $this->assertCount(5, $recent);
        $this->assertEquals("Error 9", $recent[0]['message']); // Most recent first
        $this->assertEquals("Error 5", $recent[4]['message']);
    }

    /**
     * Test 9: Test clear method
     * GIVEN a logger with entries
     * WHEN we call clear
     * THEN the log file should be empty
     */
    public function testClear()
    {
        // Arrange
        $error = new AppError("Test", "ERR-001", ErrorSeverity::INFO, ErrorType::VALIDATION);
        $this->logger->log($error, ['timestamp' => time()]);

        // Act
        $this->logger->clear();

        // Assert
        $this->assertFileExists($this->testLogPath);
        $content = file_get_contents($this->testLogPath);
        $entries = json_decode($content, true);
        $this->assertEquals([], $entries);
    }
}
