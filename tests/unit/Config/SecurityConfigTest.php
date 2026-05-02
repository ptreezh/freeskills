<?php
declare(strict_types=1);

use CodeBuddy\Skills\Config\SecurityConfig;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for SecurityConfig class
 *
 * Tests verify that the configuration management class correctly
 * handles environment detection, configuration loading, and
 * environment variable overrides.
 */
class SecurityConfigTest extends TestCase
{
    private array $backupEnv = [];

    /**
     * Backup current environment variables before each test
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->backupEnv = [
            'APP_ENV' => getenv('APP_ENV'),
            'SESSION_TIMEOUT' => getenv('SESSION_TIMEOUT'),
            'SESSION_COOKIE_LIFETIME' => getenv('SESSION_COOKIE_LIFETIME'),
            'SESSION_REGENERATE_INTERVAL' => getenv('SESSION_REGENERATE_INTERVAL'),
            'CA_CERT_PATH' => getenv('CA_CERT_PATH'),
            'DISABLE_SSL_IN_DEV' => getenv('DISABLE_SSL_IN_DEV'),
        ];

        // Clear session array
        $_SESSION = [];
    }

    /**
     * Restore environment variables after each test
     */
    protected function tearDown(): void
    {
        foreach ($this->backupEnv as $key => $value) {
            if ($value === false) {
                putenv($key);
            } else {
                putenv("{$key}={$value}");
            }
        }
        $_SESSION = [];
        parent::tearDown();
    }

    /**
     * Test that SecurityConfig can be instantiated
     */
    public function testCanBeInstantiated(): void
    {
        $config = new SecurityConfig();
        $this->assertInstanceOf(SecurityConfig::class, $config);
    }

    /**
     * Test that environment is detected from APP_ENV variable
     */
    public function testDetectsEnvironmentFromEnvVar(): void
    {
        putenv('APP_ENV=development');
        $config = new SecurityConfig();
        $this->assertTrue($config->isDevelopment());
        $this->assertFalse($config->isProduction());
    }

    /**
     * Test that environment defaults to production when APP_ENV is not set
     */
    public function testDefaultsToProductionWhenNoEnvVar(): void
    {
        putenv('APP_ENV');
        $config = new SecurityConfig();
        $this->assertTrue($config->isProduction());
        $this->assertFalse($config->isDevelopment());
    }

    /**
     * Test that production environment is detected correctly
     */
    public function testDetectsProductionEnvironment(): void
    {
        putenv('APP_ENV=production');
        $config = new SecurityConfig();
        $this->assertTrue($config->isProduction());
        $this->assertFalse($config->isDevelopment());
    }

    /**
     * Test that HTTPS connection is detected correctly
     */
    public function testDetectsHttpsConnection(): void
    {
        $_SERVER['HTTPS'] = 'on';
        $config = new SecurityConfig();
        $this->assertTrue($config->isSecureConnection());
        unset($_SERVER['HTTPS']);
    }

    /**
     * Test that non-HTTPS connection is detected correctly
     */
    public function testDetectsNonHttpsConnection(): void
    {
        $_SERVER['HTTPS'] = 'off';
        $config = new SecurityConfig();
        $this->assertFalse($config->isSecureConnection());
        unset($_SERVER['HTTPS']);
    }

    /**
     * Test that missing HTTPS key is treated as non-secure
     */
    public function testTreatsMissingHttpsAsNonSecure(): void
    {
        unset($_SERVER['HTTPS']);
        $config = new SecurityConfig();
        $this->assertFalse($config->isSecureConnection());
    }

    /**
     * Test that session timeout is read from environment variable
     */
    public function testGetsSessionTimeoutFromEnvVar(): void
    {
        putenv('SESSION_TIMEOUT=7200');
        $config = new SecurityConfig();
        $this->assertEquals(7200, $config->getSessionTimeout());
    }

    /**
     * Test that default session timeout is used when env var is not set
     */
    public function testUsesDefaultSessionTimeout(): void
    {
        putenv('SESSION_TIMEOUT');
        $config = new SecurityConfig();
        $this->assertEquals(3600, $config->getSessionTimeout());
    }

    /**
     * Test that session cookie lifetime is read from environment variable
     */
    public function testGetsSessionCookieLifetimeFromEnvVar(): void
    {
        putenv('SESSION_COOKIE_LIFETIME=172800');
        $config = new SecurityConfig();
        $this->assertEquals(172800, $config->getSessionCookieLifetime());
    }

    /**
     * Test that default session cookie lifetime is used when env var is not set
     */
    public function testUsesDefaultSessionCookieLifetime(): void
    {
        putenv('SESSION_COOKIE_LIFETIME');
        $config = new SecurityConfig();
        $this->assertEquals(86400, $config->getSessionCookieLifetime());
    }

    /**
     * Test that session regenerate interval is read from environment variable
     */
    public function testGetsSessionRegenerateIntervalFromEnvVar(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL=900');
        $config = new SecurityConfig();
        $this->assertEquals(900, $config->getSessionRegenerateInterval());
    }

    /**
     * Test that default session regenerate interval is used when env var is not set
     */
    public function testUsesDefaultSessionRegenerateInterval(): void
    {
        putenv('SESSION_REGENERATE_INTERVAL');
        $config = new SecurityConfig();
        $this->assertEquals(600, $config->getSessionRegenerateInterval());
    }

    /**
     * Test that CA cert path is read from environment variable
     */
    public function testGetsCACertPathFromEnvVar(): void
    {
        putenv('CA_CERT_PATH=/path/to/cacert.pem');
        $config = new SecurityConfig();
        $this->assertEquals('/path/to/cacert.pem', $config->getCACertPath());
    }

    /**
     * Test that null is returned when CA cert path env var is not set
     */
    public function testReturnsNullWhenCACertPathNotSet(): void
    {
        putenv('CA_CERT_PATH');
        $config = new SecurityConfig();
        $this->assertNull($config->getCACertPath());
    }

    /**
     * Test that SSL verification should be enabled in production
     */
    public function testShouldVerifySSLInProduction(): void
    {
        putenv('APP_ENV=production');
        $config = new SecurityConfig();
        $this->assertTrue($config->shouldVerifySSL());
    }

    /**
     * Test that SSL verification should be enabled in development by default
     */
    public function testShouldVerifySSLInDevelopmentByDefault(): void
    {
        putenv('APP_ENV=development');
        putenv('DISABLE_SSL_IN_DEV=false');
        $config = new SecurityConfig();
        $this->assertTrue($config->shouldVerifySSL());
    }

    /**
     * Test that SSL verification can be disabled in development
     */
    public function testCanDisableSSLInDevelopment(): void
    {
        putenv('APP_ENV=development');
        putenv('DISABLE_SSL_IN_DEV=true');
        $config = new SecurityConfig();
        $this->assertFalse($config->shouldVerifySSL());
    }

    /**
     * Test that SSL verification cannot be disabled in production
     */
    public function testCannotDisableSSLInProduction(): void
    {
        putenv('APP_ENV=production');
        putenv('DISABLE_SSL_IN_DEV=true');
        $config = new SecurityConfig();
        $this->assertTrue($config->shouldVerifySSL());
    }

    /**
     * Test that empty env var string is treated as not set
     */
    public function testTreatsEmptyEnvVarAsNotSet(): void
    {
        putenv('SESSION_TIMEOUT=');
        $config = new SecurityConfig();
        $this->assertEquals(3600, $config->getSessionTimeout());
    }
}
