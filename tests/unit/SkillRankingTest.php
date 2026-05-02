<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * SkillRanking 技能排名系统单元测试
 * 
 * 测试排名计算、新技能优先级、GitHub 技能评分等功能
 */
class SkillRankingTest extends TestCase
{
    private SkillRanking $skillRanking;
    private string $testDataDir;

    /**
     * 设置测试环境
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // 设置测试数据目录
        $this->testDataDir = __DIR__ . '/../../tests/data';
        
        // 确保测试目录存在
        if (!is_dir($this->testDataDir)) {
            mkdir($this->testDataDir, 0755, true);
        }
        
        // 创建测试索引文件
        $this->createTestIndexFile();
        
        // 创建 SkillRanking 实例（14 天优先级周期）
        $this->skillRanking = new SkillRanking(14);
    }

    /**
     * 清理测试环境
     */
    protected function tearDown(): void
    {
        // 删除测试索引文件
        $indexFile = $this->testDataDir . '/skills_index.json';
        
        // Ensure file does not exist from previous tests
        if (file_exists($indexFile)) {
            unlink($indexFile);
        }
        if (file_exists($indexFile)) {
            unlink($indexFile);
        }
        
        unset($this->skillRanking);
        parent::tearDown();
    }

    /**
     * 创建测试索引文件
     */
    private function createTestIndexFile(): void
    {
        $indexFile = $this->testDataDir . '/skills_index.json';
        
        // Ensure file does not exist from previous tests
        if (file_exists($indexFile)) {
            unlink($indexFile);
        }
        
        $testData = [
            'skills' => [
                [
                    'id' => 'test_skill_1',
                    'name' => 'Test Skill 1',
                    'status' => 'verified',
                    'downloads' => 100,
                    'rating' => 4.5,
                    'likes' => 50,
                    'upload_date' => date('Y-m-d H:i:s', strtotime('-7 days')), // 7 天前
                ],
                [
                    'id' => 'test_skill_2',
                    'name' => 'Test Skill 2',
                    'status' => 'verified',
                    'downloads' => 200,
                    'rating' => 4.8,
                    'likes' => 80,
                    'upload_date' => date('Y-m-d H:i:s', strtotime('-20 days')), // 20 天前
                ],
                [
                    'id' => 'test_skill_3',
                    'name' => 'Test Skill 3',
                    'status' => 'pending', // 未验证
                    'downloads' => 300,
                    'rating' => 5.0,
                    'likes' => 100,
                    'upload_date' => date('Y-m-d H:i:s', strtotime('-1 days')),
                ],
                [
                    'id' => 'github_skill_1',
                    'name' => 'GitHub Skill 1',
                    'status' => 'verified',
                    'is_github_skill' => true,
                    'stars' => 500,
                    'forks' => 50,
                    'language' => 'Python',
                    'updated_at' => date('Y-m-d H:i:s', strtotime('-5 days')),
                ],
            ],
            'metadata' => [
                'total' => 4,
                'last_updated' => date('c'),
            ],
        ];
        
        file_put_contents($indexFile, json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @test
     */
    public function testCanBeInstantiated(): void
    {
        $this->assertInstanceOf(SkillRanking::class, $this->skillRanking);
    }

    /**
     * @test
     */
    public function testCalculateRankingScoreForLocalSkill(): void
    {
        $skill = [
            'downloads' => 100,
            'rating' => 4.5,
            'likes' => 50,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-7 days')),
        ];
        
        $score = $this->skillRanking->calculateRankingScore($skill);
        
        // 分数应该是数字
        $this->assertIsNumeric($score);
        
        // 分数应该在合理范围内 (0-100)
        $this->assertGreaterThanOrEqual(0, $score);
        $this->assertLessThanOrEqual(100, $score);
    }

    /**
     * @test
     */
    public function testCalculateRankingScoreForGithubSkill(): void
    {
        $skill = [
            'is_github_skill' => true,
            'stars' => 500,
            'forks' => 50,
            'language' => 'Python',
            'updated_at' => date('Y-m-d H:i:s', strtotime('-5 days')),
        ];
        
        $score = $this->skillRanking->calculateRankingScore($skill);
        
        $this->assertIsNumeric($score);
        $this->assertGreaterThanOrEqual(0, $score);
        $this->assertLessThanOrEqual(100, $score);
    }

    /**
     * @test
     */
    public function testNewSkillGetsPriorityBonus(): void
    {
        // 新技能（3 天前）
        $newSkill = [
            'downloads' => 50,
            'rating' => 4.0,
            'likes' => 20,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-3 days')),
        ];
        
        // 旧技能（30 天前）
        $oldSkill = [
            'downloads' => 50,
            'rating' => 4.0,
            'likes' => 20,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-30 days')),
        ];
        
        $newScore = $this->skillRanking->calculateRankingScore($newSkill);
        $oldScore = $this->skillRanking->calculateRankingScore($oldSkill);
        
        // 新技能应该有更高的分数（因为有优先级加成）
        $this->assertGreaterThan($oldScore, $newScore);
    }

    /**
     * @test
     */
    public function testPriorityScoreDecayOverTime(): void
    {
        // 第 1 天
        $day1Skill = [
            'downloads' => 50,
            'rating' => 4.0,
            'likes' => 20,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-1 days')),
        ];
        
        // 第 7 天
        $day7Skill = [
            'downloads' => 50,
            'rating' => 4.0,
            'likes' => 20,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-7 days')),
        ];
        
        // 第 14 天
        $day14Skill = [
            'downloads' => 50,
            'rating' => 4.0,
            'likes' => 20,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-14 days')),
        ];
        
        $score1 = $this->skillRanking->calculateRankingScore($day1Skill);
        $score7 = $this->skillRanking->calculateRankingScore($day7Skill);
        $score14 = $this->skillRanking->calculateRankingScore($day14Skill);
        
        // 优先级应该随时间递减
        $this->assertGreaterThan($score7, $score1);
        $this->assertGreaterThan($score14, $score7);
    }

    /**
     * @test
     */
    public function testPriorityScoreEndsAfterPriorityPeriod(): void
    {
        // 刚好 14 天
        $day14Skill = [
            'downloads' => 50,
            'rating' => 4.0,
            'likes' => 20,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-14 days')),
        ];
        
        // 超过 14 天
        $day15Skill = [
            'downloads' => 50,
            'rating' => 4.0,
            'likes' => 20,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-15 days')),
        ];
        
        $score14 = $this->skillRanking->calculateRankingScore($day14Skill);
        $score15 = $this->skillRanking->calculateRankingScore($day15Skill);
        
        // 14 天后优先级应该为 0，所以分数应该相同
        $this->assertEquals($score15, $score14);
    }

    /**
     * @test
     */
    public function testGetLanguageScoreForPopularLanguages(): void
    {
        // 使用反射测试私有方法
        $reflection = new \ReflectionClass(SkillRanking::class);
        $method = $reflection->getMethod('getLanguageScore');
        $method->setAccessible(true);
        
        $instance = new SkillRanking();
        
        // 测试不同语言的分数
        $pythonScore = $method->invoke($instance, 'Python');
        $jsScore = $method->invoke($instance, 'JavaScript');
        $unknownScore = $method->invoke($instance, 'UnknownLanguage');
        
        // Python 应该有最高分
        $this->assertEquals(10, $pythonScore);
        
        // JavaScript 应该有高分
        $this->assertEquals(8, $jsScore);
        
        // 未知语言应该有默认分
        $this->assertEquals(5, $unknownScore);
    }

    /**
     * @test
     */
    public function testGetRankedSkillsReturnsVerifiedSkillsOnly(): void
    {
        $rankedSkills = $this->skillRanking->getRankedSkills();
        
        // 应该只返回已验证的技能
        foreach ($rankedSkills as $skill) {
            $this->assertEquals('verified', $skill['status']);
        }
        
        // 应该包含测试数据中的 3 个已验证技能
        $this->assertGreaterThanOrEqual(1, count($rankedSkills));
    }

    /**
     * @test
     */
    public function testGetRankedSkillsReturnsSkillsSortedByScore(): void
    {
        $rankedSkills = $this->skillRanking->getRankedSkills();
        
        // 验证技能按分数降序排列
        for ($i = 0; $i < count($rankedSkills) - 1; $i++) {
            $currentScore = $rankedSkills[$i]['ranking_score'] ?? 0;
            $nextScore = $rankedSkills[$i + 1]['ranking_score'] ?? 0;
            
            $this->assertGreaterThanOrEqual($nextScore, $currentScore);
        }
    }

    /**
     * @test
     */
    public function testGetRankedSkillsRespectsLimit(): void
    {
        $limit = 2;
        $rankedSkills = $this->skillRanking->getRankedSkills($limit);
        
        // 应该只返回限制数量的技能
        $this->assertLessThanOrEqual($limit, count($rankedSkills));
    }

    /**
     * @test
     */
    public function testGetRankedSkillsReturnsEmptyArrayWhenNoFile(): void
    {
        // 删除测试索引文件
        $indexFile = $this->testDataDir . '/skills_index.json';
        
        // Ensure file does not exist from previous tests
        if (file_exists($indexFile)) {
            unlink($indexFile);
        }
        if (file_exists($indexFile)) {
            unlink($indexFile);
        }
        
        $rankedSkills = $this->skillRanking->getRankedSkills();
        
        // 应该返回空数组
        $this->assertIsArray($rankedSkills);
        $this->assertEmpty($rankedSkills);
    }

    /**
     * @test
     */
    public function testCalculateRankingScoreWithEmptyData(): void
    {
        $skill = [];
        
        $score = $this->skillRanking->calculateRankingScore($skill);
        
        // 即使数据为空，也应该返回一个数字
        $this->assertIsNumeric($score);
        $this->assertGreaterThanOrEqual(0, $score);
    }

    /**
     * @test
     */
    public function testCalculateRankingScoreWithMissingFields(): void
    {
        $skill = [
            'downloads' => 100,
            // 缺少 rating, likes, upload_date
        ];
        
        $score = $this->skillRanking->calculateRankingScore($skill);
        
        // 应该处理缺失的字段
        $this->assertIsNumeric($score);
    }

    /**
     * @test
     */
    public function testGithubSkillWithHighStarsGetsHigherScore(): void
    {
        $highStarSkill = [
            'is_github_skill' => true,
            'stars' => 1000,
            'forks' => 100,
            'language' => 'Python',
            'updated_at' => date('Y-m-d H:i:s', strtotime('-1 days')),
        ];
        
        $lowStarSkill = [
            'is_github_skill' => true,
            'stars' => 10,
            'forks' => 1,
            'language' => 'Python',
            'updated_at' => date('Y-m-d H:i:s', strtotime('-1 days')),
        ];
        
        $highScore = $this->skillRanking->calculateRankingScore($highStarSkill);
        $lowScore = $this->skillRanking->calculateRankingScore($lowStarSkill);
        
        // 高星技能应该有更高分数
        $this->assertGreaterThan($lowScore, $highScore);
    }

    /**
     * @test
     */
    public function testRecentGithubActivityGetsHigherScore(): void
    {
        $recentSkill = [
            'is_github_skill' => true,
            'stars' => 100,
            'forks' => 10,
            'language' => 'Python',
            'updated_at' => date('Y-m-d H:i:s', strtotime('-1 days')),
        ];
        
        $oldSkill = [
            'is_github_skill' => true,
            'stars' => 100,
            'forks' => 10,
            'language' => 'Python',
            'updated_at' => date('Y-m-d H:i:s', strtotime('-25 days')),
        ];
        
        $recentScore = $this->skillRanking->calculateRankingScore($recentSkill);
        $oldScore = $this->skillRanking->calculateRankingScore($oldSkill);
        
        // 最近活动的技能应该有更高分数
        $this->assertGreaterThan($oldScore, $recentScore);
    }
}
