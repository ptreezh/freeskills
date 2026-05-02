<?php
/**
 * TDD Test: ErrorHandler
 * This test file is written FIRST (Red phase)
 * Run with: ./php/php.exe ./vendor/bin/phpunit tests/ErrorHandlerTest.php
 */

use PHPUnit\Framework\TestCase;

class ErrorHandlerTest extends TestCase
{
    private ErrorHandler $handler;
    private ErrorLogger $logger;
    private ErrorFormatter $formatter;
    private string $testLogPath;
    private I18n $i18n;

    protected function setUp(): void
    {
        // Create test dependencies
        $this->testLogPath = sys_get_temp_dir() . '/test_handler_' . uniqid() . '.json';

        // Create mock I18n
        $this->i18n = $this->createMock(I18n::class);
        $this->i18n->method('t')->willReturn('Test message');

        $this->logger = new ErrorLogger($this->testLogPath);
        $this->formatter = new ErrorFormatter($this->i18n);
        $this->handler = new ErrorHandler($this->logger, $this->formatter);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->testLogPath)) {
            unlink($this->testLogPath);
        }
    }

    /**
     * Test 1: Handle exception and verify log entry
     * GIVEN an exception is thrown
     * WHEN we handle it
     * THEN it should be logged with full context
     */
    public function testHandleExceptionLogsError()
    {
        // Arrange
        $exception = new Exception("Test exception");
        $_SERVER['REQUEST_URI'] = '/test/path';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        // Act
        $this->handler->handle($exception);

        // Assert
        $entries = $this->logger->getRecent(1);
        $this->assertCount(1, $entries);
        $this->assertEquals('Test exception', $entries[0]['message']);
        $this->assertArrayHasKey('context', $entries[0]);
    }

    /**
     * Test 2: Verify error context building
     * GIVEN server environment variables
     * WHEN handling an error
     * THEN context should include uri, method, ip, timestamp
     */
    public function testBuildContext()
    {
        // Arrange
        $_SERVER['REQUEST_URI'] = '/api/skills';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
        $_SESSION['user_id'] = 'user_123';

        $exception = new Exception("Context test");

        // Act
        $this->handler->handle($exception);

        // Assert
        $entries = $this->logger->getRecent(1);
        $context = $entries[0]['context'];

        $this->assertEquals('/api/skills', $context['uri']);
        $this->assertEquals('GET', $context['method']);
        $this->assertEquals('192.168.1.100', $context['ip']);
        $this->assertEquals('user_123', $context['user_id']);
        $this->assertIsInt($context['timestamp']);
    }

    /**
     * Test 3: Verify stack traces are logged
     * GIVEN an exception with stack trace
     * WHEN handled
     * THEN stack trace should be in log
     */
    public function testStackTraceInLog()
    {
        // Arrange
        function level3() {
            throw new Exception("Deep exception");
        }
        function level2() {
            level3();
        }
        function level1() {
            level2();
        }

        // Act
        try {
            level1();
        } catch (Exception $e) {
            $this->handler->handle($e);
        }

        // Assert
        $entries = $this->logger->getRecent(1);
        $this->assertCount(1, $entries);

        // Stack trace should be included (as string in log)
        $logContent = file_get_contents($this->testLogPath);
        $this->assertStringContainsString('level3', $logContent);
        $this->assertStringContainsString('level2', $logContent);
        $this->assertStringContainsString('level1', $logContent);
    }

    /**
     * Test 4: Test with AppError vs Exception
     * GIVEN an AppError instance
     * WHEN handled
     * THEN it should preserve AppError properties
     */
    public function testHandleAppError()
    {
        // Arrange
        $appError = new AppError(
            "App error",
            "ERR-001",
            ErrorSeverity::ERROR,
            ErrorType::VALIDATION
        );

        // Act
        $this->handler->handle($appError);

        // Assert
        $entries = $this->logger->getRecent(1);
        $this->assertEquals('App error', $entries[0]['message']);
        $this->assertEquals('ERR-001', $entries[0]['code']);
        $this->assertEquals('ERROR', $entries[0]['severity']);
        $this->assertEquals('VALIDATION', $entries[0]['type']);
    }

    /**
     * Test 5: Test formatted error output
     * GIVEN an error
     * WHEN getting formatted output
     * THEN it should return user-friendly format
     */
    public function testGetFormattedOutput()
    {
        // Arrange
        $error = new AppError(
            "Test error",
            "ERR-001",
            ErrorSeverity::WARNING,
            ErrorType::VALIDATION
        );

        // Mock i18n to return specific messages
        $this->i18n->method('t')->willReturnMap([
            ["error.ERR-001.title", "Invalid Input"],
            ["error.ERR-001.message", "The information you provided is not valid."],
            ["error.ERR-001.suggestion", "Please check your input."]
        ]);

        // Act
        $formatted = $this->handler->getFormattedError($error);

        // Assert
        $this->assertIsArray($formatted);
        $this->assertEquals('ERR-001', $formatted['code']);
        $this->assertEquals('Invalid Input', $formatted['title']);
    }

    /**
     * Test 6: Test error suppression for non-admin users
     * GIVEN stack trace data
     * WHEN formatting for non-admin
     * THEN technical details should be hidden
     */
    public function testSuppressionOfTechnicalDetails()
    {
        // Arrange
        $exception = new Exception("Sensitive error");
        $this->handler->handle($exception);

        // Get formatted for regular user
        $formatted = $this->handler->getLastFormattedError();

        // Assert - no stack trace or technical details
        $this->assertArrayNotHasKey('stack_trace', $formatted);
        $this->assertArrayNotHasKey('file', $formatted);
        $this->assertArrayNotHasKey('line', $formatted);
    }

    /**
     * Test 7: Test error display for admin users
     * GIVEN an admin user
     * WHEN formatting error
     * THEN technical details should be included
     */
    public function testAdminErrorDisplay()
    {
        // Arrange
        $error = new AppError(
            "Admin test",
            "ERR-003",
            ErrorSeverity::CRITICAL,
            ErrorType::DATABASE
        );

        // Act
        $adminFormatted = $this->handler->formatForAdmin($error);

        // Assert
        $this->assertArrayHasKey('technical_details', $adminFormatted);
        $this->assertArrayHasKey('file', $adminFormatted['technical_details']);
        $this->assertArrayHasKey('line', $adminFormatted['technical_details']);
        $this->assertArrayHasKey('trace', $adminFormatted['technical_details']);
    }

    /**
     * Test 8: Test error recovery suggestions
     * GIVEN retryable errors
     * WHEN formatted
     * THEN should include recovery suggestions
     */
    public function testRecoverySuggestions()
    {
        // Arrange
        $retryableError = new AppError(
            "Network timeout",
            "ERR-005",
            ErrorSeverity::WARNING,
            ErrorType::NETWORK
        );

        $this->i18n->method('t')->willReturn('Try again');

        // Act
        $formatted = $this->handler->getFormattedError($retryableError);

        // Assert
        $this->assertTrue($formatted['can_retry']);
        $this->assertArrayHasKey('suggestion', $formatted);
    }

    /**
     * Test 9: Test multiple error handling
     * GIVEN multiple errors in sequence
     * WHEN handled
     * THEN all should be logged
     */
    public function testMultipleErrors()
    {
        // Arrange
        $errors = [
            new AppError("Error 1", "ERR-001", ErrorSeverity::INFO, ErrorType::VALIDATION),
            new AppError("Error 2", "ERR-002", ErrorSeverity::WARNING, ErrorType::FILESYSTEM),
            new AppError("Error 3", "ERR-003", ErrorSeverity::ERROR, ErrorType::DATABASE),
        ];

        // Act
        foreach ($errors as $error) {
            $this->handler->handle($error);
        }

        // Assert
        $stats = $this->logger->getStats();
        $this->assertEquals(3, $stats['total']);
    }

    /**
     * Test 10: Test error severity handling
     * GIVEN errors of different severity
     * WHEN logged
     * THEN severity should be preserved
     */
    public function testSeverityPreservation()
    {
        // Arrange
        $severities = [
            ErrorSeverity::INFO,
            ErrorSeverity::WARNING,
            ErrorSeverity::ERROR,
            ErrorSeverity::CRITICAL
        ];

        // Act & Assert
        foreach ($severities as $severity) {
            $error = new AppError("Test", "ERR-001", $severity, ErrorType::VALIDATION);
            $this->handler->handle($error);

            $entries = $this->logger->getRecent(1);
            $this->assertEquals($severity, $entries[0]['severity']);
        }
    }
}
