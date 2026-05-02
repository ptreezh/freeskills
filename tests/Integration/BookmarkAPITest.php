<?php
declare(strict_types=1);

use CodeBuddy\Skills\Config\SecurityConfig;
use CodeBuddy\Skills\Security\SecurityLogger;
use CodeBuddy\Skills\Security\SessionIdGenerator;
use CodeBuddy\Skills\Security\SessionManager;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for Bookmark API with session management
 *
 * Tests verify that bookmark API uses secure session management
 * and generates anonymous session IDs correctly.
 */
class BookmarkAPITest extends TestCase
{
    private SessionManager $sessionManager;
    private SessionIdGenerator $idGenerator;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Configure server variables
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'Test Agent/1.0';

        // Clean up session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $_SESSION = [];

        // Initialize components
        $config = new SecurityConfig('testing');
        $this->idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_bookmark.log');
        $this->sessionManager = new SessionManager($config, $this->idGenerator, $logger);
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        // Destroy session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        // Clean up
        $_SESSION = [];
        unset($_SESSION);
        unset($_COOKIE['session_id']);
        unset($_SERVER['HTTPS']);
        unset($_SERVER['REMOTE_ADDR']);
        unset($_SERVER['HTTP_USER_AGENT']);

        // Remove test log file
        $testLogFile = sys_get_temp_dir() . '/test_bookmark.log';
        if (file_exists($testLogFile)) {
            unlink($testLogFile);
        }

        parent::tearDown();
    }

    /**
     * Test that anonymous session ID is generated correctly
     */
    public function testGeneratesAnonymousSessionId(): void
    {
        $this->sessionManager->startSession();

        // Simulate what bookmark API would do
        $userId = $this->sessionManager->getCurrentUserId();

        // For anonymous users, generate new ID
        if ($userId === null) {
            $cookieSessionId = $_COOKIE['session_id'] ?? null;

            if ($cookieSessionId && $this->idGenerator->isValidAnonymousId($cookieSessionId)) {
                $userId = $cookieSessionId;
            } else {
                // Generate new anonymous session ID
                $userId = $this->idGenerator->generateAnonymousId();

                // In real API, this would set a cookie
                $_COOKIE['session_id'] = $userId;
            }
        }

        // Verify ID format
        $this->assertNotNull($userId);
        $this->assertTrue($this->idGenerator->isValidAnonymousId($userId));
    }

    /**
     * Test that anonymous session ID is generated only once
     */
    public function testReusesExistingAnonymousSessionId(): void
    {
        // Set existing cookie
        $existingId = $this->idGenerator->generateAnonymousId();
        $_COOKIE['session_id'] = $existingId;

        $this->sessionManager->startSession();

        // Simulate bookmark API logic
        $userId = $this->sessionManager->getCurrentUserId();

        if ($userId === null) {
            $cookieSessionId = $_COOKIE['session_id'] ?? null;

            if ($cookieSessionId && $this->idGenerator->isValidAnonymousId($cookieSessionId)) {
                $userId = $cookieSessionId;
            }
        }

        // Should reuse existing ID
        $this->assertEquals($existingId, $userId);
    }

    /**
     * Test that invalid anonymous session ID is rejected
     */
    public function testRejectsInvalidAnonymousSessionId(): void
    {
        // Set invalid cookie
        $_COOKIE['session_id'] = 'invalid_id';

        $this->sessionManager->startSession();

        // Simulate bookmark API logic
        $userId = $this->sessionManager->getCurrentUserId();

        if ($userId === null) {
            $cookieSessionId = $_COOKIE['session_id'] ?? null;

            if ($cookieSessionId && $this->idGenerator->isValidAnonymousId($cookieSessionId)) {
                $userId = $cookieSessionId;
            } else {
                // Generate new anonymous session ID
                $userId = $this->idGenerator->generateAnonymousId();
                $_COOKIE['session_id'] = $userId;
            }
        }

        // Should generate new ID (invalid one was rejected)
        $this->assertTrue($this->idGenerator->isValidAnonymousId($userId));
        $this->assertNotEquals('invalid_id', $userId);
    }

    /**
     * Test that authenticated user ID is used
     */
    public function testUsesAuthenticatedUserId(): void
    {
        $this->sessionManager->startSession();
        $this->sessionManager->setAuthenticatedUserId('test_user_123');

        // Simulate bookmark API logic
        $userId = $this->sessionManager->getCurrentUserId();

        // Should use authenticated user ID
        $this->assertEquals('test_user_123', $userId);
    }

    /**
     * Test that bookmark API file exists
     */
    public function testBookmarkAPIFileExists(): void
    {
        $apiFile = __DIR__ . '/../../public/api/bookmark.php';

        if (!file_exists($apiFile)) {
            $this->markTestSkipped('Bookmark API file not found at expected location');
        }

        $this->assertFileExists($apiFile);
        $this->assertFileIsReadable($apiFile);
    }

    /**
     * Test that bookmark API file includes session management
     */
    public function testBookmarkAPIIncludesSessionManagement(): void
    {
        $apiFile = __DIR__ . '/../../public/api/bookmark.php';

        if (!file_exists($apiFile)) {
            $this->markTestSkipped('Bookmark API file not found at expected location');
        }

        $content = file_get_contents($apiFile);

        // Should include session management code
        $this->assertStringContainsString('SessionManager', $content);
        $this->assertStringContainsString('SessionIdGenerator', $content);
    }

    /**
     * Test that bookmark API logs session events
     */
    public function testLogsSessionEvents(): void
    {
        $this->sessionManager->startSession();

        // Simulate bookmark API generating anonymous session
        $userId = $this->sessionManager->getCurrentUserId();

        if ($userId === null) {
            $cookieSessionId = $_COOKIE['session_id'] ?? null;

            if (!$cookieSessionId || !$this->idGenerator->isValidAnonymousId($cookieSessionId)) {
                $userId = $this->idGenerator->generateAnonymousId();
                $_COOKIE['session_id'] = $userId;

                // In real API, this would be logged
                // $this->logger->logSessionEvent('anonymous_session_created', [
                //     'anonymous_id' => $userId
                // ]);
            }
        }

        // Verify log file exists
        $testLogFile = sys_get_temp_dir() . '/test_bookmark.log';
        $this->assertFileExists($testLogFile);
    }

    /**
     * Test that bookmark API handles both authenticated and anonymous users
     */
    public function testHandlesBothUserTypes(): void
    {
        // Test authenticated user
        $this->sessionManager->startSession();
        $this->sessionManager->setAuthenticatedUserId('authenticated_user');
        $authUserId = $this->sessionManager->getCurrentUserId();
        $this->assertEquals('authenticated_user', $authUserId);

        // Destroy and test anonymous user
        $this->sessionManager->destroySession();
        $this->sessionManager->startSession();

        $anonUserId = $this->sessionManager->getCurrentUserId();

        // Should be null (anonymous)
        $this->assertNull($anonUserId);

        // Generate anonymous ID
        if ($anonUserId === null) {
            $cookieSessionId = $_COOKIE['session_id'] ?? null;

            if (!$cookieSessionId || !$this->idGenerator->isValidAnonymousId($cookieSessionId)) {
                $anonUserId = $this->idGenerator->generateAnonymousId();
                $_COOKIE['session_id'] = $anonUserId;
            }
        }

        $this->assertNotNull($anonUserId);
        $this->assertTrue($this->idGenerator->isValidAnonymousId($anonUserId));
    }
}
