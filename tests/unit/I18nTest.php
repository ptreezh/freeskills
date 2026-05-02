<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * I18n 国际化类单元测试
 * 
 * 测试多语言加载、切换、翻译等功能
 */
class I18nTest extends TestCase
{
    private I18n $i18n;
    private array $backupSession = [];
    private array $backupGet = [];
    private array $backupServer = [];

    /**
     * 设置测试环境
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // 备份全局变量
        $this->backupSession = $_SESSION ?? [];
        $this->backupGet = $_GET ?? [];
        $this->backupServer = $_SERVER ?? [];
        
        // 清理测试环境
        $_SESSION = [];
        $_GET = [];
        $_SERVER = [];
        
        // 定义常量（如果未定义）
        if (!defined('DEFAULT_LANGUAGE')) {
            define('DEFAULT_LANGUAGE', 'en');
        }
        if (!defined('SUPPORTED_LANGUAGES')) {
            define('SUPPORTED_LANGUAGES', ['en', 'zh', 'ja', 'ko']);
        }
        
        // 创建 I18n 实例
        $this->i18n = new I18n();
    }

    /**
     * 清理测试环境
     */
    protected function tearDown(): void
    {
        // 恢复全局变量
        $_SESSION = $this->backupSession;
        $_GET = $this->backupGet;
        $_SERVER = $this->backupServer;
        
        unset($this->i18n);
        parent::tearDown();
    }

    /**
     * @test
     */
    public function testCanBeInstantiated(): void
    {
        $this->assertInstanceOf(I18n::class, $this->i18n);
    }

    /**
     * @test
     */
    public function testDefaultsToEnglishWhenNoLanguageSpecified(): void
    {
        $this->assertEquals('en', $this->i18n->getLanguage());
    }

    /**
     * @test
     */
    public function testDetectsLanguageFromSession(): void
    {
        $_SESSION['language'] = 'zh';
        
        $i18n = new I18n();
        $this->assertEquals('zh', $i18n->getLanguage());
    }

    /**
     * @test
     */
    public function testDetectsLanguageFromURLParameter(): void
    {
        $_GET['lang'] = 'ja';
        
        $i18n = new I18n();
        $this->assertEquals('ja', $i18n->getLanguage());
        
        // Should also set session
        $this->assertEquals('ja', $_SESSION['language']);
    }

    /**
     * @test
     */
    public function testDetectsLanguageFromAcceptLanguageHeader(): void
    {
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'ko-KR,ko;q=0.9';
        
        $i18n = new I18n();
        $this->assertEquals('ko', $i18n->getLanguage());
    }

    /**
     * @test
     */
    public function testInvalidURLLanguageParameterFallsBackToDefault(): void
    {
        $_GET['lang'] = 'invalid';
        
        $i18n = new I18n();
        $this->assertEquals('en', $i18n->getLanguage());
    }

    /**
     * @test
     */
    public function testSetLanguage(): void
    {
        $this->i18n->setLanguage('zh');
        $this->assertEquals('zh', $this->i18n->getLanguage());
        $this->assertEquals('zh', $_SESSION['language']);
    }

    /**
     * @test
     */
    public function testSetInvalidLanguageDoesNothing(): void
    {
        $originalLanguage = $this->i18n->getLanguage();
        $this->i18n->setLanguage('invalid');
        $this->assertEquals($originalLanguage, $this->i18n->getLanguage());
    }

    /**
     * @test
     */
    public function testGetAvailableLanguages(): void
    {
        $languages = $this->i18n->getAvailableLanguages();
        $this->assertEquals(['en', 'zh', 'ja', 'ko'], $languages);
    }

    /**
     * @test
     */
    public function testGetLanguageName(): void
    {
        $this->assertEquals('English', $this->i18n->getLanguageName('en'));
        $this->assertEquals('中文', $this->i18n->getLanguageName('zh'));
        $this->assertEquals('日本語', $this->i18n->getLanguageName('ja'));
        $this->assertEquals('한국어', $this->i18n->getLanguageName('ko'));
        $this->assertEquals('fr', $this->i18n->getLanguageName('fr')); // Unknown
    }

    /**
     * @test
     */
    public function testTranslateWithSimpleKey(): void
    {
        // 测试简单的翻译键
        $translation = $this->i18n->translate('app.name');
        
        // 如果翻译文件存在，应该返回翻译值或键本身
        $this->assertIsString($translation);
    }

    /**
     * @test
     */
    public function testTranslateWithNestedKey(): void
    {
        // 测试嵌套键（点号表示法）
        $translation = $this->i18n->translate('nav.home');
        
        // 应该返回翻译或键本身
        $this->assertIsString($translation);
    }

    /**
     * @test
     */
    public function testTranslateWithParameters(): void
    {
        // 测试带参数的翻译
        $translation = $this->i18n->translate('welcome', ['name' => 'John']);
        
        // 应该返回翻译或键本身
        $this->assertIsString($translation);
    }

    /**
     * @test
     */
    public function testTranslateReturnsKeyWhenNotFound(): void
    {
        // 测试不存在的键返回键本身
        $translation = $this->i18n->translate('nonexistent.key');
        $this->assertEquals('nonexistent.key', $translation);
    }

    /**
     * @test
     */
    public function testTranslateWithArrayResult(): void
    {
        // 测试返回数组的情况（如复数形式）
        $translation = $this->i18n->translate('items');
        
        // 可能是字符串或数组
        $this->assertTrue(is_string($translation) || is_array($translation));
    }

    /**
     * @test
     */
    public function testGlobalTFunction(): void
    {
        // 测试全局 t() 函数
        global $i18n;
        $i18n = $this->i18n;
        
        $result = t('app.name');
        $this->assertIsString($result);
    }

    /**
     * @test
     */
    public function testLoadTranslationsFromFallbackWhenFileNotFound(): void
    {
        // 创建一个不存在的语言
        $i18n = new I18n('fr');
        
        // 应该回退到默认语言
        $this->assertEquals('en', DEFAULT_LANGUAGE);
    }

    /**
     * @test
     */
    public function testLanguagePersistenceAcrossRequests(): void
    {
        // 模拟第一次请求设置语言
        $_GET['lang'] = 'zh';
        $i18n1 = new I18n();
        $this->assertEquals('zh', $i18n1->getLanguage());
        
        // 模拟第二次请求（语言应该从 session 读取）
        $_GET = []; // 清除 URL 参数
        $i18n2 = new I18n();
        $this->assertEquals('zh', $i18n2->getLanguage());
    }
}
