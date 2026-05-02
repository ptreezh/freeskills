<?php
declare(strict_types=1);

namespace Tests\Helpers;

/**
 * 测试辅助类
 * 
 * 提供通用的测试辅助函数，用于设置测试环境、创建测试数据、清理测试资源等
 */
class TestHelper
{
    /**
     * 测试数据目录
     */
    private static string $testDataDir;
    
    /**
     * 测试上传目录
     */
    private static string $testUploadsDir;
    
    /**
     * 测试缓存目录
     */
    private static string $testCacheDir;
    
    /**
     * 已创建的测试资源列表
     */
    private static array $createdResources = [];
    
    /**
     * 初始化测试环境
     */
    public static function setUpEnvironment(): void
    {
        self::$testDataDir = __DIR__ . '/../data';
        self::$testUploadsDir = __DIR__ . '/../uploads';
        self::$testCacheDir = __DIR__ . '/../cache';
        
        // 确保测试目录存在
        self::ensureDirectoriesExist();
        
        // 设置测试环境配置
        self::loadTestConfiguration();
    }
    
    /**
     * 确保所有测试目录存在
     */
    private static function ensureDirectoriesExist(): void
    {
        $directories = [
            self::$testDataDir,
            self::$testUploadsDir . '/skills',
            self::$testCacheDir . '/templates',
            self::$testCacheDir . '/sessions',
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }
    
    /**
     * 加载测试环境配置
     */
    private static function loadTestConfiguration(): void
    {
        $envFile = __DIR__ . '/../../.env.testing';
        
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) {
                    continue; // 跳过注释
                }
                
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    putenv(trim($key) . '=' . trim($value));
                }
            }
        }
    }
    
    /**
     * 创建测试用户
     * 
     * @param array $data 用户数据
     * @return string 用户 ID
     */
    public static function createTestUser(array $data = []): string
    {
        $usersFile = self::$testDataDir . '/users.json';
        
        // 读取现有用户数据
        $usersData = [];
        if (file_exists($usersFile)) {
            $usersData = json_decode(file_get_contents($usersFile), true);
        }
        
        // 生成用户 ID
        $userId = 'test_user_' . uniqid();
        
        // 创建用户数据
        $user = array_merge([
            'id' => $userId,
            'email' => 'test_' . uniqid() . '@example.com',
            'username' => 'testuser_' . uniqid(),
            'display_name' => 'Test User',
            'password_hash' => password_hash('TestPassword123!', PASSWORD_DEFAULT),
            'role' => 'user',
            'email_verified' => true,
            'created_at' => date('c'),
            'last_login' => null,
            'profile' => [
                'bio' => '测试用户',
                'avatar' => null,
                'website' => null,
            ],
            'preferences' => [
                'language' => 'en',
                'notifications' => true,
            ],
            'stats' => [
                'skills_uploaded' => 0,
                'comments_posted' => 0,
                'skills_downloaded' => 0,
            ],
        ], $data);
        
        // 添加用户到数据
        if (!isset($usersData['users'])) {
            $usersData['users'] = [];
        }
        $usersData['users'][] = $user;
        $usersData['metadata']['total'] = count($usersData['users']);
        $usersData['metadata']['last_updated'] = date('c');
        
        // 保存用户数据
        file_put_contents($usersFile, json_encode($usersData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // 记录创建的资源
        self::$createdResources['users'][] = $userId;
        
        return $userId;
    }
    
    /**
     * 创建测试技能
     * 
     * @param array $data 技能数据
     * @return string 技能 ID
     */
    public static function createTestSkill(array $data = []): string
    {
        $skillsFile = self::$testDataDir . '/skills.json';
        
        // 读取现有技能数据
        $skillsData = [];
        if (file_exists($skillsFile)) {
            $skillsData = json_decode(file_get_contents($skillsFile), true);
        }
        
        // 生成技能 ID
        $skillId = 'test_skill_' . uniqid();
        
        // 创建技能数据
        $skill = array_merge([
            'id' => $skillId,
            'name' => 'Test Skill ' . uniqid(),
            'description' => '这是一个测试技能包',
            'version' => '1.0.0',
            'author' => 'Test Author',
            'author_email' => 'test@example.com',
            'category' => 'testing',
            'tags' => ['test', 'automation'],
            'license' => 'MIT',
            'homepage' => 'https://example.com',
            'repository' => 'https://github.com/example/test-skill',
            'keywords' => ['test'],
            'requirements' => [
                'php' => '>=7.4',
                'packages' => [],
            ],
            'entry_point' => 'src/TestSkill.php',
            'configuration' => [
                'timeout' => 30,
                'memory_limit' => '128M',
            ],
            'metrics' => [
                'downloads' => 0,
                'rating' => 0,
                'likes' => 0,
                'comments' => 0,
            ],
            'created_at' => date('c'),
            'updated_at' => date('c'),
            'source' => 'local',
            'security_score' => 90,
            'quality_score' => 85,
            'compliance_level' => 'level_1',
        ], $data);
        
        // 添加技能到数据
        if (!isset($skillsData['data'])) {
            $skillsData['data'] = [];
        }
        $skillsData['data'][] = $skill;
        $skillsData['metadata']['total'] = count($skillsData['data']);
        $skillsData['metadata']['last_updated'] = date('c');
        
        // 保存技能数据
        file_put_contents($skillsFile, json_encode($skillsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // 记录创建的资源
        self::$createdResources['skills'][] = $skillId;
        
        return $skillId;
    }
    
    /**
     * 创建测试评论
     * 
     * @param string $skillId 技能 ID
     * @param string $userId 用户 ID
     * @param string $content 评论内容
     * @return string 评论 ID
     */
    public static function createTestComment(string $skillId, string $userId, string $content = '测试评论'): string
    {
        $commentsDir = self::$testDataDir . '/comments';
        
        if (!is_dir($commentsDir)) {
            mkdir($commentsDir, 0755, true);
        }
        
        $commentFile = $commentsDir . '/' . $skillId . '.json';
        
        // 读取现有评论数据
        $commentsData = [];
        if (file_exists($commentFile)) {
            $commentsData = json_decode(file_get_contents($commentFile), true);
        }
        
        // 生成评论 ID
        $commentId = 'test_comment_' . uniqid();
        
        // 创建评论数据
        $comment = [
            'id' => $commentId,
            'skill_id' => $skillId,
            'user_id' => $userId,
            'content' => $content,
            'parent_id' => null,
            'likes' => 0,
            'created_at' => date('c'),
            'updated_at' => date('c'),
        ];
        
        // 添加评论到数据
        if (!isset($commentsData['comments'])) {
            $commentsData['comments'] = [];
        }
        $commentsData['comments'][] = $comment;
        $commentsData['metadata']['total'] = count($commentsData['comments']);
        $commentsData['metadata']['last_updated'] = date('c');
        
        // 保存评论数据
        file_put_contents($commentFile, json_encode($commentsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // 记录创建的资源
        self::$createdResources['comments'][] = $commentId;
        
        return $commentId;
    }
    
    /**
     * 清理所有测试资源
     */
    public static function cleanup(): void
    {
        // 清理创建的资源
        if (isset(self::$createdResources['users'])) {
            // 清理测试用户
            $usersFile = self::$testDataDir . '/users.json';
            if (file_exists($usersFile)) {
                $usersData = json_decode(file_get_contents($usersFile), true);
                $usersData['users'] = array_filter($usersData['users'] ?? [], function($user) {
                    return !in_array($user['id'], self::$createdResources['users']);
                });
                $usersData['metadata']['total'] = count($usersData['users']);
                file_put_contents($usersFile, json_encode($usersData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }
        
        if (isset(self::$createdResources['skills'])) {
            // 清理测试技能
            $skillsFile = self::$testDataDir . '/skills.json';
            if (file_exists($skillsFile)) {
                $skillsData = json_decode(file_get_contents($skillsFile), true);
                $skillsData['data'] = array_filter($skillsData['data'] ?? [], function($skill) {
                    return !in_array($skill['id'], self::$createdResources['skills']);
                });
                $skillsData['metadata']['total'] = count($skillsData['data']);
                file_put_contents($skillsFile, json_encode($skillsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }
        
        // 清理评论
        if (isset(self::$createdResources['comments'])) {
            $commentsDir = self::$testDataDir . '/comments';
            if (is_dir($commentsDir)) {
                foreach (scandir($commentsDir) as $file) {
                    if ($file !== '.' && $file !== '..') {
                        unlink($commentsDir . '/' . $file);
                    }
                }
            }
        }
        
        // 清理上传文件
        $uploadsDir = self::$testUploadsDir . '/skills';
        if (is_dir($uploadsDir)) {
            foreach (scandir($uploadsDir) as $file) {
                if ($file !== '.' && $file !== '..') {
                    unlink($uploadsDir . '/' . $file);
                }
            }
        }
        
        // 清理缓存
        $cacheDir = self::$testCacheDir . '/templates';
        if (is_dir($cacheDir)) {
            foreach (scandir($cacheDir) as $file) {
                if ($file !== '.' && $file !== '..') {
                    unlink($cacheDir . '/' . $file);
                }
            }
        }
        
        // 重置资源列表
        self::$createdResources = [];
    }
    
    /**
     * 获取测试数据目录
     * 
     * @return string
     */
    public static function getTestDataDir(): string
    {
        return self::$testDataDir;
    }
    
    /**
     * 获取测试上传目录
     * 
     * @return string
     */
    public static function getTestUploadsDir(): string
    {
        return self::$testUploadsDir;
    }
    
    /**
     * 获取测试缓存目录
     * 
     * @return string
     */
    public static function getTestCacheDir(): string
    {
        return self::$testCacheDir;
    }
}
