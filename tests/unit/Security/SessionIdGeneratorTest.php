<?php
declare(strict_types=1);

use CodeBuddy\Skills\Security\SessionIdGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for SessionIdGenerator class
 *
 * Tests verify that session IDs are generated securely,
 * have correct format, and are unique.
 */
class SessionIdGeneratorTest extends TestCase
{
    private SessionIdGenerator $generator;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new SessionIdGenerator();
    }

    /**
     * Test that anonymous ID starts with correct prefix
     */
    public function testGeneratesAnonymousIdWithCorrectPrefix(): void
    {
        $id = $this->generator->generateAnonymousId();
        $this->assertStringStartsWith('anon_', $id);
    }

    /**
     * Test that anonymous ID has correct total length (36 characters)
     */
    public function testGeneratesAnonymousIdWithCorrectLength(): void
    {
        $id = $this->generator->generateAnonymousId();
        $this->assertEquals(36, strlen($id)); // 'anon_' + 32 hex chars
    }

    /**
     * Test that anonymous ID contains only hexadecimal characters after prefix
     */
    public function testGeneratesAnonymousIdWithHexCharacters(): void
    {
        $id = $this->generator->generateAnonymousId();
        $hexPart = substr($id, 5); // Remove 'anon_' prefix
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $hexPart);
    }

    /**
     * Test that session ID has correct length (64 characters)
     */
    public function testGeneratesSessionIdWithCorrectLength(): void
    {
        $id = $this->generator->generateSessionId();
        $this->assertEquals(64, strlen($id));
    }

    /**
     * Test that session ID contains only hexadecimal characters
     */
    public function testGeneratesSessionIdWithHexCharacters(): void
    {
        $id = $this->generator->generateSessionId();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $id);
    }

    /**
     * Test that generated IDs are unique
     */
    public function testGeneratesUniqueIds(): void
    {
        $id1 = $this->generator->generateAnonymousId();
        $id2 = $this->generator->generateAnonymousId();
        $this->assertNotEquals($id1, $id2);
    }

    /**
     * Test that multiple generated IDs are all unique
     */
    public function testGeneratesMultipleUniqueIds(): void
    {
        $ids = [];
        for ($i = 0; $i < 100; $i++) {
            $ids[] = $this->generator->generateAnonymousId();
        }

        $uniqueIds = array_unique($ids);
        $this->assertCount(100, $uniqueIds);
    }

    /**
     * Test that valid anonymous ID passes validation
     */
    public function testValidatesCorrectAnonymousId(): void
    {
        $validId = 'anon_' . str_repeat('a', 32);
        $this->assertTrue($this->generator->isValidAnonymousId($validId));
    }

    /**
     * Test that anonymous ID without prefix fails validation
     */
    public function testRejectsInvalidAnonymousIdWithoutPrefix(): void
    {
        $invalidId = str_repeat('a', 32);
        $this->assertFalse($this->generator->isValidAnonymousId($invalidId));
    }

    /**
     * Test that anonymous ID with wrong length fails validation
     */
    public function testRejectsInvalidAnonymousIdWithWrongLength(): void
    {
        $invalidId = 'anon_' . str_repeat('a', 31);
        $this->assertFalse($this->generator->isValidAnonymousId($invalidId));
    }

    /**
     * Test that anonymous ID with non-hex characters fails validation
     */
    public function testRejectsInvalidAnonymousIdWithNonHexCharacters(): void
    {
        $invalidId = 'anon_' . str_repeat('z', 32);
        $this->assertFalse($this->generator->isValidAnonymousId($invalidId));
    }

    /**
     * Test that anonymous ID with uppercase letters fails validation
     */
    public function testRejectsInvalidAnonymousIdWithUppercase(): void
    {
        $invalidId = 'anon_' . str_repeat('A', 32);
        $this->assertFalse($this->generator->isValidAnonymousId($invalidId));
    }

    /**
     * Test that valid session ID passes validation
     */
    public function testValidatesCorrectSessionId(): void
    {
        $validId = str_repeat('a', 64);
        $this->assertTrue($this->generator->isValidSessionId($validId));
    }

    /**
     * Test that session ID with wrong length fails validation
     */
    public function testRejectsInvalidSessionIdWithWrongLength(): void
    {
        $invalidId = str_repeat('a', 63);
        $this->assertFalse($this->generator->isValidSessionId($invalidId));
    }

    /**
     * Test that session ID with non-hex characters fails validation
     */
    public function testRejectsInvalidSessionIdWithNonHexCharacters(): void
    {
        $invalidId = str_repeat('z', 64);
        $this->assertFalse($this->generator->isValidSessionId($invalidId));
    }

    /**
     * Test that generated anonymous ID passes validation
     */
    public function testGeneratedAnonymousIdPassesValidation(): void
    {
        $id = $this->generator->generateAnonymousId();
        $this->assertTrue($this->generator->isValidAnonymousId($id));
    }

    /**
     * Test that generated session ID passes validation
     */
    public function testGeneratedSessionIdPassesValidation(): void
    {
        $id = $this->generator->generateSessionId();
        $this->assertTrue($this->generator->isValidSessionId($id));
    }

    /**
     * Test that empty string fails anonymous ID validation
     */
    public function testRejectsEmptyStringAsAnonymousId(): void
    {
        $this->assertFalse($this->generator->isValidAnonymousId(''));
    }

    /**
     * Test that empty string fails session ID validation
     */
    public function testRejectsEmptyStringAsSessionId(): void
    {
        $this->assertFalse($this->generator->isValidSessionId(''));
    }

    /**
     * Test that anonymous ID with extra characters after prefix fails
     */
    public function testRejectsAnonymousIdWithExtraCharactersBeforePrefix(): void
    {
        $invalidId = 'x_' . str_repeat('a', 35);
        $this->assertFalse($this->generator->isValidAnonymousId($invalidId));
    }
}
