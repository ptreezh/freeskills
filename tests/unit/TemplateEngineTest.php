<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * TemplateEngine 模板引擎单元测试
 * 
 * 测试模板初始化、渲染、引擎切换等功能
 */
class TemplateEngineTest extends TestCase
{
    private TemplateEngine $templateEngine;
    private array $backupConstants = [];

    /**
     * 设置测试环境
     */
    protected function setUp(): void
    {
        
        // Initialize global i18n
        global $i18n;
        $i18n = new I18n();
    {
        parent::setUp();
        
        // 备份常量
        $this->backupConstants = [
            'TEMPLATE_ENGINE' => defined('TEMPLATE_ENGINE') ? TEMPLATE_ENGINE : null,
            'TEMPLATE_DIR' => defined('TEMPLATE_DIR') ? TEMPLATE_DIR : null,
            'TEMPLATE_CACHE_DIR' => defined('TEMPLATE_CACHE_DIR') ? TEMPLATE_CACHE_DIR : null,
            'TEMPLATE_AUTO_RELOAD' => defined('TEMPLATE_AUTO_RELOAD') ? TEMPLATE_AUTO_RELOAD : null,
            'APP_NAME' => defined('APP_NAME') ? APP_NAME : null,
            'APP_VERSION' => defined('APP_VERSION') ? APP_VERSION : null,
            'APP_URL' => defined('APP_URL') ? APP_URL : null,
        ];
        
        // 定义测试常量（如果未定义）
        if (!defined('TEMPLATE_ENGINE')) {
            define('TEMPLATE_ENGINE', 'native');
        }
        if (!defined('TEMPLATE_DIR')) {
            define('TEMPLATE_DIR', __DIR__ . '/../../templates/');
        }
        if (!defined('TEMPLATE_CACHE_DIR')) {
            define('TEMPLATE_CACHE_DIR', __DIR__ . '/../../cache/templates/');
        }
        if (!defined('TEMPLATE_AUTO_RELOAD')) {
            define('TEMPLATE_AUTO_RELOAD', true);
        }
        if (!defined('APP_NAME')) {
            define('APP_NAME', 'FreeAgentSkills');
        }
        if (!defined('APP_VERSION')) {
            define('APP_VERSION', '1.0.0');
        }
        if (!defined('APP_URL')) {
            define('APP_URL', 'http://localhost:8090');
        }
        
        // 确保缓存目录存在
        $cacheDir = TEMPLATE_CACHE_DIR;
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        // 创建模板引擎实例
        $this->templateEngine = new TemplateEngine();
    }

    /**
     * 清理测试环境
     */
    protected function tearDown(): void
    {
        unset($this->templateEngine);
        parent::tearDown();
    }

    /**
     * @test
     */
    public function testCanBeInstantiated(): void
    {
        $this->assertInstanceOf(TemplateEngine::class, $this->templateEngine);
    }

    /**
     * @test
     */
    public function testUsesNativeEngineByDefault(): void
    {
        $engine = $this->templateEngine->getEngine();
        $this->assertEquals('native', $engine);
    }

    /**
     * @test
     */
    public function testGetEngineReturnsValidEngine(): void
    {
        $engine = $this->templateEngine->getEngine();
        $this->assertContains($engine, ['native', 'twig']);
    }

    /**
     * @test
     */
    public function testRenderWithNativeEngine(): void
    {
        // 创建一个简单的测试模板
        $templateDir = TEMPLATE_DIR;
        if (!is_dir($templateDir)) {
            mkdir($templateDir, 0755, true);
        }
        
        $testTemplate = $templateDir . 'test_template.html.php';
        $templateContent = '<?php echo "Hello " . ($name ?? "World"); ?>';
        file_put_contents($testTemplate, $templateContent);
        
        try {
            $output = $this->templateEngine->render('test_template.html.php', ['name' => 'Test']);
            $this->assertStringContainsString('Hello Test', $output);
        } finally {
            // 清理测试模板
            if (file_exists($testTemplate)) {
                unlink($testTemplate);
            }
        }
    }

    /**
     * @test
     */
    public function testRenderWithGlobalVariables(): void
    {
        // 创建测试模板
        $templateDir = TEMPLATE_DIR;
        $testTemplate = $templateDir . 'test_globals.html.php';
        $templateContent = '<?php echo $app["name"] ?? "No App Name"; ?>';
        file_put_contents($testTemplate, $templateContent);
        
        try {
            $output = $this->templateEngine->render('test_globals.html.php', []);
            $this->assertStringContainsString('FreeAgentSkills', $output);
        } finally {
            if (file_exists($testTemplate)) {
                unlink($testTemplate);
            }
        }
    }

    /**
     * @test
     */
    public function testRenderReturnsString(): void
    {
        // 创建测试模板
        $templateDir = TEMPLATE_DIR;
        $testTemplate = $templateDir . 'test_return.html.php';
        $templateContent = '<?php echo "Test Output"; ?>';
        file_put_contents($testTemplate, $templateContent);
        
        try {
            $output = $this->templateEngine->render('test_return.html.php', []);
            $this->assertIsString($output);
        } finally {
            if (file_exists($testTemplate)) {
                unlink($testTemplate);
            }
        }
    }

    /**
     * @test
     */
    public function testRenderWithMissingTemplate(): void
    {
        // 测试不存在的模板
        $output = $this->templateEngine->render('nonexistent_template.html.php', []);
        $this->assertStringContainsString('Template not found', $output);
    }

    /**
     * @test
     */
    public function testRenderWithDataExtraction(): void
    {
        // 创建测试模板
        $templateDir = TEMPLATE_DIR;
        $testTemplate = $templateDir . 'test_data.html.php';
        $templateContent = '<?php echo $message ?? "No Message"; ?>';
        file_put_contents($testTemplate, $templateContent);
        
        try {
            $output = $this->templateEngine->render('test_data.html.php', ['message' => 'Hello World']);
            $this->assertStringContainsString('Hello World', $output);
        } finally {
            if (file_exists($testTemplate)) {
                unlink($testTemplate);
            }
        }
    }

    /**
     * @test
     */
    public function testRenderWithNestedData(): void
    {
        // 创建测试模板
        $templateDir = TEMPLATE_DIR;
        $testTemplate = $templateDir . 'test_nested.html.php';
        $templateContent = '<?php echo $user["name"] ?? "No User"; ?>';
        file_put_contents($testTemplate, $templateContent);
        
        try {
            $output = $this->templateEngine->render('test_nested.html.php', [
                'user' => ['name' => 'John Doe']
            ]);
            $this->assertStringContainsString('John Doe', $output);
        } finally {
            if (file_exists($testTemplate)) {
                unlink($testTemplate);
            }
        }
    }

    /**
     * @test
     */
    public function testRenderWithEmptyData(): void
    {
        // 创建测试模板
        $templateDir = TEMPLATE_DIR;
        $testTemplate = $templateDir . 'test_empty.html.php';
        $templateContent = '<?php echo "Empty Test"; ?>';
        file_put_contents($testTemplate, $templateContent);
        
        try {
            $output = $this->templateEngine->render('test_empty.html.php', []);
            $this->assertStringContainsString('Empty Test', $output);
        } finally {
            if (file_exists($testTemplate)) {
                unlink($testTemplate);
            }
        }
    }

    /**
     * @test
     */
    public function testHelperFunctionsExist(): void
    {
        // 测试辅助函数是否存在
        $this->assertTrue(function_exists('url'));
        $this->assertTrue(function_exists('asset'));
    }

    /**
     * @test
     */
    public function testUrlHelperFunction(): void
    {
        $url = url('test/path');
        $this->assertStringContainsString('http://localhost:8090/test/path', $url);
    }

    /**
     * @test
     */
    public function testAssetHelperFunction(): void
    {
        $asset = asset('css/style.css');
        $this->assertStringContainsString('http://localhost:8090/assets/css/style.css', $asset);
    }

    /**
     * @test
     */
    public function testUrlHelperWithLeadingSlash(): void
    {
        $url = url('/test/path');
        $this->assertStringContainsString('http://localhost:8090/test/path', $url);
    }

    /**
     * @test
     */
    public function testAssetHelperWithLeadingSlash(): void
    {
        $asset = asset('/js/app.js');
        $this->assertStringContainsString('http://localhost:8090/assets/js/app.js', $asset);
    }
}
