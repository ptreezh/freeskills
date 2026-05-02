<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * SecurityScanner 安全扫描器单元测试
 */
class SecurityScannerTest extends TestCase
{
    private SecurityScanner $scanner;
    private string $testPackageDir;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->testPackageDir = __DIR__ . '/../../../tests/uploads/skills/test_package_' . uniqid();
        
        if (!is_dir($this->testPackageDir)) {
            mkdir($this->testPackageDir, 0755, true);
        }
        
        $this->scanner = new SecurityScanner();
    }

    protected function tearDown(): void
    {
        // Force cleanup
        $this->deleteDirectory($this->testPackageDir);
        
        // Ensure directory is cleaned
        if (is_dir($this->testPackageDir)) {
            $this->deleteDirectory($this->testPackageDir);
        }
        unset($this->scanner);
        parent::tearDown();
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }
        @rmdir($dir); // Suppress errors
    }

    /**
     * @test
     */
    public function testCanBeInstantiated(): void
    {
        $this->assertInstanceOf(SecurityScanner::class, $this->scanner);
    }

    /**
     * @test
     */
    public function testScanSafeCodeReturnsHighScore(): void
    {
        $safeFile = $this->testPackageDir . '/safe.php';
        file_put_contents($safeFile, '<?php class Safe { public function test() { return 1+2; } } ?>');
        
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        
        $this->assertArrayHasKey('score', $result);
        $this->assertGreaterThan(70, $result['score']);
    }

    /**
     * @test
     */
    public function testDetectsExecFunctions(): void
    {
        $dangerousFile = $this->testPackageDir . '/dangerous.php';
        file_put_contents($dangerousFile, '<?php exec($command); ?>');
        
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        
        $this->assertNotEmpty($result['issues']);
    }

    /**
     * @test
     */
    public function testDetectsEvalFunctions(): void
    {
        $dangerousFile = $this->testPackageDir . '/eval.php';
        file_put_contents($dangerousFile, '<?php eval($code); ?>');
        
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        
        $this->assertNotEmpty($result['issues']);
    }

    /**
     * @test
     */
    public function testDetectsDangerousFileExtensions(): void
    {
        $dangerousFile = $this->testPackageDir . '/malicious.exe';
        file_put_contents($dangerousFile, 'fake exe content');
        
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        
        $this->assertNotEmpty($result['issues']);
    }

    /**
     * @test
     */
    public function testScanReturnsIssuesArray(): void
    {
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        
        $this->assertArrayHasKey('issues', $result);
        $this->assertIsArray($result['issues']);
    }

    /**
     * @test
     */
    public function testScanReturnsScore(): void
    {
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        
        $this->assertArrayHasKey('score', $result);
        $this->assertIsNumeric($result['score']);
    }

    /**
     * @test
     */
    public function testScoreIsNumeric(): void
    {
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        $this->assertIsNumeric($result['score']);
    }

    /**
     * @test
     */
    public function testScoreInRange(): void
    {
        $result = $this->scanner->scanSkillPackage($this->testPackageDir);
        $this->assertGreaterThanOrEqual(0, $result['score']);
        $this->assertLessThanOrEqual(100, $result['score']);
    }
}
