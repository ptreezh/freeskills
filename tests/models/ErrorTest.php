<?php
/**
 * TDD Test: Error and ErrorContext Models
 * This test file is written FIRST (Red phase)
 * Run with: ./php/php.exe ./vendor/bin/phpunit tests/models/ErrorTest.php
 */

use PHPUnit\Framework\TestCase;

class ErrorTest extends TestCase
{
    /**
     * Test 1: Create error instance and verify properties
     * GIVEN an error occurs
     * WHEN we create an Error instance
     * THEN it should store the error information correctly
     */
    public function testErrorInstanceCreation()
    {
        // Arrange
        $message = "Test error message";
        $code = "ERR-001";
        $severity = ErrorSeverity::ERROR;
        $type = ErrorType::VALIDATION;

        // Act
        $error = new Error($message, $code, $severity, $type);

        // Assert
        $this->assertEquals($message, $error->getMessage());
        $this->assertEquals($code, $error->getCode());
        $this->assertEquals($severity, $error->getSeverity());
        $this->assertEquals($type, $error->getType());
        $this->assertIsArray($error->getContext());
        $this->assertEmpty($error->getContext());
    }

    /**
     * Test 2: Verify severity level validation
     * GIVEN an Error instance
     * WHEN we check severity levels
     * THEN they should be valid constants
     */
    public function testSeverityLevels()
    {
        // Assert severity constants exist and have expected values
        $this->assertEquals('INFO', ErrorSeverity::INFO);
        $this->assertEquals('WARNING', ErrorSeverity::WARNING);
        $this->assertEquals('ERROR', ErrorSeverity::ERROR);
        $this->assertEquals('CRITICAL', ErrorSeverity::CRITICAL);

        // Test severity comparison
        $infoError = new Error("Info", "ERR-001", ErrorSeverity::INFO, ErrorType::VALIDATION);
        $criticalError = new Error("Critical", "ERR-002", ErrorSeverity::CRITICAL, ErrorType::DATABASE);

        $this->assertTrue($infoError->getSeverity() === ErrorSeverity::INFO);
        $this->assertTrue($criticalError->getSeverity() === ErrorSeverity::CRITICAL);
        $this->assertTrue($criticalError->isMoreSevereThan($infoError));
    }

    /**
     * Test 3: Test error context serialization
     * GIVEN an error with context
     * WHEN we serialize it
     * THEN it should be JSON-serializable
     */
    public function testErrorContextSerialization()
    {
        // Arrange
        $error = new AppError("Test error", "ERR-001", ErrorSeverity::ERROR, ErrorType::VALIDATION);
        $context = new ErrorContext();
        $context->setUserId('user_123');
        $context->setUri('/test/path');
        $context->setMethod('POST');
        $context->setIp('127.0.0.1');
        $context->setMetadata(['key' => 'value']);

        $error->setContext($context->toArray());

        // Act
        $json = json_encode($error->toArray());
        $decoded = json_decode($json, true);

        // Assert
        $this->assertIsArray($decoded);
        $this->assertEquals('Test error', $decoded['message']);
        $this->assertEquals('ERR-001', $decoded['code']);
        $this->assertEquals('ERROR', $decoded['severity']);
        $this->assertEquals('VALIDATION', $decoded['type']);
        $this->assertEquals('user_123', $decoded['context']['user_id']);
        $this->assertEquals('/test/path', $decoded['context']['uri']);
        $this->assertEquals('POST', $decoded['context']['method']);
        $this->assertEquals('127.0.0.1', $decoded['context']['ip']);
        $this->assertEquals(['key' => 'value'], $decoded['context']['metadata']);
    }

    /**
     * Test 4: Test error type constants
     * GIVEN error type constants
     * WHEN we use them
     * THEN they should be properly defined
     */
    public function testErrorTypeConstants()
    {
        $this->assertEquals('VALIDATION', ErrorType::VALIDATION);
        $this->assertEquals('DATABASE', ErrorType::DATABASE);
        $this->assertEquals('FILESYSTEM', ErrorType::FILESYSTEM);
        $this->assertEquals('NETWORK', ErrorType::NETWORK);
        $this->assertEquals('AUTHENTICATION', ErrorType::AUTHENTICATION);
    }

    /**
     * Test 5: Test error timestamp
     * GIVEN an error instance
     * WHEN we create it
     * THEN it should have a timestamp
     */
    public function testErrorTimestamp()
    {
        // Arrange & Act
        $before = time();
        $error = new AppError("Test", "ERR-001", ErrorSeverity::INFO, ErrorType::VALIDATION);
        $after = time();

        // Assert
        $this->assertGreaterThanOrEqual($before, $error->getTimestamp());
        $this->assertLessThanOrEqual($after, $error->getTimestamp());
    }
}
