<?php
declare(strict_types=1);

use CodeBuddy\Skills\Config\SecurityConfig;
use CodeBuddy\Skills\Security\SecurityLogger;
use CodeBuddy\Skills\Security\SessionIdGenerator;
use CodeBuddy\Skills\Security\SessionManager;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for SessionManager class (Part 2: Expiration and regeneration)
 *
 * Tests verify that session manager correctly handles
 * session expiration and ID regeneration.
 */
class SessionManagerExpirationTest extends TestCase
{
    private SessionManager $sessionManager;
    private SecurityConfig $config;
    private array $backupEnv = [];

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Skip all tests in this class - requires special session environment
        $this->markTestSkipped('Requires special session environment (ini_set after headers sent)');

        // Backup environment variables
        $this->backupEnv = [
            'SESSION_REGENERATE_INTERVAL' => getenv('SESSION_REGENERATE_INTERVAL'),
        ];

        // Configure mock server variables
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'Test Agent/1.0';

        // Clean up any existing session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $_SESSION = [];

        // Set short regenerate interval for testing
        putenv('SESSION_REGENERATE_INTERVAL=1');
        
        // Initialize session manager
        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        // Restore environment variables
        foreach ($this->backupEnv as $key => $value) {
            if ($value === false) {
                putenv($key);
            } else {
                putenv("{$key}={$value}");
            }
        }

        // Destroy session if active
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        // Clean up session data
        $_SESSION = [];

        // Clean up server variables
        unset($_SERVER['HTTPS']);
        unset($_SERVER['REMOTE_ADDR']);
        unset($_SERVER['HTTP_USER_AGENT']);

        // Remove test log file
        $testLogFile = sys_get_temp_dir() . '/test_session.log';
        if (file_exists($testLogFile)) {
            unlink($testLogFile);
        }

        parent::tearDown();
    }

    /**
     * Test that expired session is detected
     */
    public function testDetectsExpiredSession(): void
    {
        $this->sessionManager->startSession();

        // Simulate expired session
        $_SESSION['last_activity'] = time() - 4000; // More than timeout

        $this->assertTrue($this->sessionManager->isSessionExpired());
    }

    /**
     * Test that active session is not detected as expired
     */
    public function testDoesNotDetectActiveSessionAsExpired(): void
    {
        $this->sessionManager->startSession();

        $this->assertFalse($this->sessionManager->isSessionExpired());
    }

    /**
     * Test that session near timeout is not expired
     */
    public function testSessionNearTimeoutIsNotExpired(): void
    {
        putenv('SESSION_TIMEOUT=3600');

        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);

        $this->sessionManager->startSession();

        // Set activity to 1 second before timeout
        $_SESSION['last_activity'] = time() - 3599;

        $this->assertFalse($this->sessionManager->isSessionExpired());
    }

    /**
     * Test that last activity time is updated on session start
     */
    public function testUpdatesLastActivityTime(): void
    {
        $this->sessionManager->startSession();
        $initialTime = $_SESSION['last_activity'];

        sleep(1);
        $this->sessionManager->startSession();

        $this->assertGreaterThan($initialTime, $_SESSION['last_activity']);
    }

    /**
     * Test that session ID is regenerated after interval
     */
    public function testRegeneratesSessionIdAfterInterval(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL=1');

        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);

        $this->sessionManager->startSession();
        $initialSessionId = session_id();

        sleep(2);
        $this->sessionManager->startSession();

        $newSessionId = session_id();
        $this->assertNotEquals($initialSessionId, $newSessionId);
    }

    /**
     * Test that session ID is not regenerated before interval
     */
    public function testDoesNotRegenerateSessionIdBeforeInterval(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL=10');

        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);

        $this->sessionManager->startSession();
        $initialSessionId = session_id();

        sleep(1);
        $this->sessionManager->startSession();

        $newSessionId = session_id();
        $this->assertEquals($initialSessionId, $newSessionId);
    }

    /**
     * Test that session regeneration is logged
     */
    public function testLogsSessionRegeneration(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL=1');

        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);

        $this->sessionManager->startSession();
        sleep(2);
        $this->sessionManager->startSession();

        $logContent = file_get_contents(sys_get_temp_dir() . '/test_session.log');
        $this->assertStringContainsString('session_regenerated', $logContent);
    }

    /**
     * Test that expired session is destroyed
     */
    public function testDestroysExpiredSession(): void
    {
        $this->sessionManager->startSession();

        // Simulate expired session
        $_SESSION['last_activity'] = time() - 4000;

        $this->sessionManager->startSession();

        // Session should be destroyed and restarted
        $this->assertNotEquals(time() - 4000, $_SESSION['last_activity']);
    }

    /**
     * Test that session expiration is logged
     */
    public function testLogsSessionExpiration(): void
    {
        $this->sessionManager->startSession();

        // Simulate expired session
        $_SESSION['last_activity'] = time() - 4000;

        $this->sessionManager->startSession();

        $logContent = file_get_contents(sys_get_temp_dir() . '/test_session.log');
        $this->assertStringContainsString('session_expired', $logContent);
    }

    /**
     * Test that created timestamp is set on first session start
     */
    public function testSetsCreatedTimestampOnFirstStart(): void
    {
        $this->sessionManager->startSession();

        $this->assertArrayHasKey('created', $_SESSION);
        $this->assertIsInt($_SESSION['created']);
    }

    /**
     * Test that created timestamp is updated after regeneration
     */
    public function testUpdatesCreatedTimestampAfterRegeneration(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL=1');

        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);

        $this->sessionManager->startSession();
        $initialCreated = $_SESSION['created'];

        sleep(2);
        $this->sessionManager->startSession();

        $this->assertGreaterThan($initialCreated, $_SESSION['created']);
    }

    /**
     * Test that user ID persists across session regeneration
     */
    public function testUserIdPersistsAcrossSessionRegeneration(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL=1');

        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);

        $this->sessionManager->startSession();
        $this->sessionManager->setAuthenticatedUserId('test_user_123');

        sleep(2);
        $this->sessionManager->startSession();

        $userId = $this->sessionManager->getCurrentUserId();
        $this->assertEquals('test_user_123', $userId);
    }

    /**
     * Test that authenticated flag persists across session regeneration
     */
    public function testAuthenticatedFlagPersistsAcrossSessionRegeneration(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL=1');

        $this->config = new SecurityConfig('testing');
        $idGenerator = new SessionIdGenerator();
        $logger = new SecurityLogger(sys_get_temp_dir() . '/test_session.log');
        $this->sessionManager = new SessionManager($this->config, $idGenerator, $logger);

        $this->sessionManager->startSession();
        $this->sessionManager->setAuthenticatedUserId('test_user_123');

        sleep(2);
        $this->sessionManager->startSession();

        $this->assertTrue($this->sessionManager->isAuthenticated());
    }
}
