<?php
/**
 * TDD Test: ErrorFormatter
 * This test file is written FIRST (Red phase)
 * Run with: ./php/php.exe ./vendor/bin/phpunit tests/ErrorFormatterTest.php
 */

use PHPUnit\Framework\TestCase;

class ErrorFormatterTest extends TestCase
{
    private ErrorFormatter $formatter;
    private I18n $i18n;

    protected function setUp(): void
    {
        // Create mock I18n
        $this->i18n = $this->createMock(I18n::class);
        $this->formatter = new ErrorFormatter($this->i18n);
    }

    /**
     * Test 1: Format known error type
     * GIVEN a ValidationException error
     * WHEN we format it
     * THEN it should return user-friendly message with ERR-001 code
     */
    public function testFormatKnownErrorType()
    {
        // Arrange
        $error = new AppError(
            "Invalid input data",
            "ERR-001",
            ErrorSeverity::WARNING,
            ErrorType::VALIDATION
        );

        // Mock i18n to return specific messages
        $this->i18n->method('t')
            ->willReturnMap([
                ["error.ERR-001.title", "Invalid Input"],
                ["error.ERR-001.message", "The information you provided is not valid."],
                ["error.ERR-001.suggestion", "Please check your input and try again."]
            ]);

        // Act
        $formatted = $this->formatter->format($error);

        // Assert
        $this->assertIsArray($formatted);
        $this->assertEquals('ERR-001', $formatted['code']);
        $this->assertEquals('Invalid Input', $formatted['title']);
        $this->assertEquals('The information you provided is not valid.', $formatted['message']);
        $this->assertEquals('Please check your input and try again.', $formatted['suggestion']);
        $this->assertTrue($formatted['can_retry']);
    }

    /**
     * Test 2: Format unknown error (fallback)
     * GIVEN an unknown error type
     * WHEN we format it
     * THEN it should return generic error message
     */
    public function testFormatUnknownError()
    {
        // Arrange
        $error = new AppError(
            "Some unknown error",
            "ERR-999",
            ErrorSeverity::ERROR,
            ErrorType::NETWORK
        );

        // Mock i18n for generic error
        $this->i18n->method('t')
            ->willReturnMap([
                ["error.generic.title", "Something Went Wrong"],
                ["error.generic.message", "An unexpected error occurred."],
                ["error.generic.suggestion", "Please try again or contact support if the problem persists."]
            ]);

        // Act
        $formatted = $this->formatter->format($error);

        // Assert
        $this->assertEquals('ERR-999', $formatted['code']);
        $this->assertEquals('Something Went Wrong', $formatted['title']);
        $this->assertEquals('An unexpected error occurred.', $formatted['message']);
    }

    /**
     * Test 3: Test i18n message retrieval
     * GIVEN an error with i18n translations
     * WHEN we format it in different languages
     * THEN it should use the correct translations
     */
    public function testI18nMessageRetrieval()
    {
        // Arrange
        $error = new AppError(
            "File not found",
            "ERR-002",
            ErrorSeverity::ERROR,
            ErrorType::FILESYSTEM
        );

        // Test English
        $this->i18n->method('t')
            ->willReturnMap([
                ["error.ERR-002.title", "File Not Found"],
                ["error.ERR-002.message", "The requested file could not be found."],
                ["error.ERR-002.suggestion", "Please verify the file path or contact support."]
            ]);

        // Act
        $formatted = $this->formatter->format($error);

        // Assert
        $this->assertEquals('File Not Found', $formatted['title']);
        $this->assertStringContainsString('file', strtolower($formatted['message']));
    }

    /**
     * Test 4: Test suggestion generation
     * GIVEN errors of different types
     * WHEN we format them
     * THEN each should have an appropriate suggestion
     */
    public function testSuggestionGeneration()
    {
        // Test cases: error code -> expected suggestion keywords
        $testCases = [
            ['ERR-001', 'input'],      // Validation
            ['ERR-002', 'file'],       // Filesystem
            ['ERR-003', 'database'],   // Database
            ['ERR-004', 'login'],      // Authentication
        ];

        foreach ($testCases as [$code, $keyword]) {
            $error = new AppError("Test {$code}", $code, ErrorSeverity::ERROR, ErrorType::VALIDATION);

            $this->i18n->method('t')
                ->willReturnCallback(function($key) use ($code) {
                    $messages = [
                        "error.{$code}.title" => "Error",
                        "error.{$code}.message" => "Error message",
                        "error.{$code}.suggestion" => "Suggestion for {$code}",
                    ];
                    return $messages[$key] ?? "Generic: {$key}";
                });

            $formatted = $this->formatter->format($error);
            $this->assertArrayHasKey('suggestion', $formatted);
            $this->assertNotEmpty($formatted['suggestion']);
        }
    }

    /**
     * Test 5: Test retry capability determination
     * GIVEN errors of different types
     * WHEN we check can_retry
     * THEN it should correctly identify retryable errors
     */
    public function testRetryCapability()
    {
        // Arrange
        $retryableErrors = [
            ['ERR-001', ErrorType::VALIDATION],
            ['ERR-004', ErrorType::NETWORK],
        ];

        $nonRetryableErrors = [
            ['ERR-002', ErrorType::FILESYSTEM],
            ['ERR-003', ErrorType::DATABASE],
        ];

        // Mock i18n
        $this->i18n->method('t')->willReturn('Test');

        // Test retryable errors
        foreach ($retryableErrors as [$code, $type]) {
            $error = new AppError("Test", $code, ErrorSeverity::WARNING, $type);
            $formatted = $this->formatter->format($error);
            $this->assertTrue(
                $formatted['can_retry'],
                "Error {$code} should be retryable"
            );
        }

        // Test non-retryable errors
        foreach ($nonRetryableErrors as [$code, $type]) {
            $error = new AppError("Test", $code, ErrorSeverity::ERROR, $type);
            $formatted = $this->formatter->format($error);
            $this->assertFalse(
                $formatted['can_retry'],
                "Error {$code} should not be retryable"
            );
        }
    }

    /**
     * Test 6: Test severity-based formatting
     * GIVEN errors with different severity levels
     * WHEN we format them
     * THEN the severity should be preserved in output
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

        $this->i18n->method('t')->willReturn('Test');

        // Act & Assert
        foreach ($severities as $severity) {
            $error = new AppError("Test", "ERR-001", $severity, ErrorType::VALIDATION);
            $formatted = $this->formatter->format($error);

            $this->assertEquals($severity, $formatted['severity']);
            $this->assertArrayHasKey('severity', $formatted);
        }
    }

    /**
     * Test 7: Test exception to error conversion
     * GIVEN a Throwable exception
     * WHEN we format it
     * THEN it should convert to AppError and format correctly
     */
    public function testExceptionToErrorConversion()
    {
        // Arrange
        $exception = new Exception("Test exception", 100);

        $this->i18n->method('t')->willReturnCallback(function($key) {
            return [
                "error.generic.title" => "Error",
                "error.generic.message" => "An unexpected error occurred.",
                "error.generic.suggestion" => "Please try again."
            ][$key] ?? $key;
        });

        // Act
        $formatted = $this->formatter->formatException($exception);

        // Assert
        $this->assertIsArray($formatted);
        $this->assertArrayHasKey('title', $formatted);
        $this->assertArrayHasKey('message', $formatted);
        $this->assertEquals('Test exception', $formatted['message']);
    }

    /**
     * Test 8: Test format for admin (with technical details)
     * GIVEN an error
     * WHEN we format it for admin users
     * THEN it should include technical details
     */
    public function testFormatForAdmin()
    {
        // Arrange
        $error = new AppError(
            "Database error",
            "ERR-003",
            ErrorSeverity::CRITICAL,
            ErrorType::DATABASE
        );

        $this->i18n->method('t')->willReturn('Test');

        // Act
        $formatted = $this->formatter->formatForAdmin($error);

        // Assert
        $this->assertArrayHasKey('technical_details', $formatted);
        $this->assertArrayHasKey('file', $formatted['technical_details']);
        $this->assertArrayHasKey('line', $formatted['technical_details']);
        $this->assertArrayHasKey('trace', $formatted['technical_details']);
    }

    /**
     * Test 9: Test format with custom context
     * GIVEN an error with additional context
     * WHEN we format it
     * THEN it should include the context in the output
     */
    public function testFormatWithContext()
    {
        // Arrange
        $error = new AppError(
            "Test error",
            "ERR-001",
            ErrorSeverity::ERROR,
            ErrorType::VALIDATION
        );

        $context = [
            'field' => 'email',
            'value' => 'invalid-email',
            'rule' => 'email_format'
        ];

        $this->i18n->method('t')->willReturn('Test');

        // Act
        $formatted = $this->formatter->formatWithContext($error, $context);

        // Assert
        $this->assertArrayHasKey('context', $formatted);
        $this->assertEquals($context, $formatted['context']);
    }

    /**
     * Test 10: Test error code mapping
     * GIVEN various error codes
     * WHEN we map them to error types
     * THEN they should map correctly
     */
    public function testErrorCodeMapping()
    {
        // Test predefined mappings
        $mappings = [
            'ERR-001' => ErrorType::VALIDATION,
            'ERR-002' => ErrorType::FILESYSTEM,
            'ERR-003' => ErrorType::DATABASE,
            'ERR-004' => ErrorType::AUTHENTICATION,
            'ERR-005' => ErrorType::NETWORK,
        ];

        $this->i18n->method('t')->willReturn('Test');

        foreach ($mappings as $code => $expectedType) {
            $error = new AppError("Test", $code, ErrorSeverity::ERROR, $expectedType);
            $detectedType = $this->formatter->getErrorType($code);
            $this->assertEquals($expectedType, $detectedType);
        }
    }
}
