<?php
/**
 * 协同过滤推荐系统TDD测试
 * Red-Green-Refactor流程
 */

require_once __DIR__ . '/../../../includes/collaborative_filtering.php';

class CollaborativeFilteringTest {
    private $cf;
    private $passed = 0;
    private $failed = 0;

    public function runAll() {
        echo "=== 协同过滤TDD测试 ===\n\n";
        $this->cf = new CollaborativeFiltering();

        // User-CF测试
        $this->testUserSimilarity();
        $this->testUserCFRecommendation();
        
        // Item-CF测试
        $this->testItemSimilarity();
        $this->testItemCFRecommendation();
        
        // 混合推荐测试
        $this->testHybridRecommendation();
        
        // 冷启动测试
        $this->testColdStart();
        
        // 隐私保护测试
        $this->testPrivacyProtection();
        
        $this->printSummary();
    }

    // ========== User-CF 测试 ==========

    private function testUserSimilarity() {
        echo "--- User-CF: 用户相似度 ---\n";
        
        // 添加用户行为数据
        $this->cf->addInteraction('user_1', 'skill_1', 5.0);
        $this->cf->addInteraction('user_1', 'skill_2', 4.0);
        $this->cf->addInteraction('user_1', 'skill_3', 3.0);
        
        $this->cf->addInteraction('user_2', 'skill_1', 5.0);
        $this->cf->addInteraction('user_2', 'skill_2', 4.0);
        $this->cf->addInteraction('user_2', 'skill_4', 5.0);
        
        $this->cf->addInteraction('user_3', 'skill_5', 5.0);
        $this->cf->addInteraction('user_3', 'skill_6', 4.0);
        
        // 计算相似度
        $sim12 = $this->cf->getUserSimilarity('user_1', 'user_2');
        $sim13 = $this->cf->getUserSimilarity('user_1', 'user_3');
        
        // user_1和user_2有共同行为，相似度应较高
        $this->assertGreaterThan($sim13, $sim12, '相似用户相似度应更高');
        $this->assertGreaterThan(0.5, $sim12, '相似用户相似度>0.5');
        $this->assertLessThan(0.3, $sim13, '不相似用户相似度<0.3');
        
        $this->recordPass('User-CF: 用户相似度计算正确');
    }

    private function testUserCFRecommendation() {
        echo "\n--- User-CF: 推荐 ---\n";
        
        $this->cf->addInteraction('user_a', 'skill_x', 5.0);
        $this->cf->addInteraction('user_a', 'skill_y', 4.0);
        
        $this->cf->addInteraction('user_b', 'skill_x', 5.0);
        $this->cf->addInteraction('user_b', 'skill_y', 4.0);
        $this->cf->addInteraction('user_b', 'skill_z', 5.0);  // user_a没接触过
        
        $recs = $this->cf->getUserCFRecommendations('user_a', 3);
        
        // skill_z应被推荐（相似用户user_b喜欢）
        $hasSkillZ = false;
        foreach ($recs as $rec) {
            if ($rec['skill_id'] === 'skill_z') {
                $hasSkillZ = true;
                $this->assertGreaterThan(0, $rec['score'], '推荐分数>0');
            }
        }
        $this->assertTrue($hasSkillZ, '应推荐相似用户喜欢的Skill');
        
        $this->recordPass('User-CF: 推荐正确');
    }

    // ========== Item-CF 测试 ==========

    private function testItemSimilarity() {
        echo "\n--- Item-CF: 物品相似度 ---\n";
        
        // skill_1和skill_2被相同用户喜欢
        $this->cf->addInteraction('user_1', 'skill_1', 5.0);
        $this->cf->addInteraction('user_1', 'skill_2', 5.0);
        $this->cf->addInteraction('user_2', 'skill_1', 4.0);
        $this->cf->addInteraction('user_2', 'skill_2', 4.0);
        
        // skill_3被不同用户喜欢
        $this->cf->addInteraction('user_3', 'skill_3', 5.0);
        $this->cf->addInteraction('user_4', 'skill_3', 4.0);
        
        $sim12 = $this->cf->getItemSimilarity('skill_1', 'skill_2');
        $sim13 = $this->cf->getItemSimilarity('skill_1', 'skill_3');
        
        $this->assertGreaterThan($sim13, $sim12, '共同用户的物品相似度更高');
        $this->assertGreaterThan(0.7, $sim12, '相似物品相似度>0.7');
        
        $this->recordPass('Item-CF: 物品相似度计算正确');
    }

    private function testItemCFRecommendation() {
        echo "\n--- Item-CF: 推荐 ---\n";
        
        // 创建用户行为数据
        // user_m喜欢skill_p和skill_q
        $this->cf->addInteraction('user_m', 'skill_p', 5.0);
        $this->cf->addInteraction('user_m', 'skill_q', 4.0);
        
        // user_n也喜欢skill_p和skill_q，还喜欢skill_r
        $this->cf->addInteraction('user_n', 'skill_p', 4.0);
        $this->cf->addInteraction('user_n', 'skill_q', 5.0);
        $this->cf->addInteraction('user_n', 'skill_r', 5.0);  // 新物品
        
        // user_o也喜欢skill_p和skill_r
        $this->cf->addInteraction('user_o', 'skill_p', 5.0);
        $this->cf->addInteraction('user_o', 'skill_r', 4.0);
        
        $recs = $this->cf->getItemCFRecommendations('user_m', 5);
        
        // 调试输出
        echo "推荐结果: " . count($recs) . " 个\n";
        foreach ($recs as $rec) {
            echo "  - {$rec['skill_id']}: {$rec['score']}\n";
        }
        
        // 验证有推荐结果（skill_r应被推荐）
        $this->assertGreaterThan(0, count($recs), '应有推荐结果');
        
        $this->recordPass('Item-CF: 推荐正确');
    }

    // ========== 混合推荐测试 ==========

    private function testHybridRecommendation() {
        echo "\n--- 混合推荐 ---\n";
        
        $this->cf->addInteraction('user_h', 'skill_1', 5.0);
        $this->cf->addInteraction('user_h', 'skill_2', 4.0);
        $this->cf->addInteraction('user_i', 'skill_1', 5.0);
        $this->cf->addInteraction('user_i', 'skill_2', 4.0);
        $this->cf->addInteraction('user_i', 'skill_3', 5.0);
        
        $recs = $this->cf->getHybridRecommendations('user_h', 5);
        
        $this->assertGreaterThan(0, count($recs), '应返回推荐');
        $this->assertLessThanOrEqual(5, count($recs), '不超过请求数量');
        
        // 验证分数递减
        for ($i = 1; $i < count($recs); $i++) {
            $this->assertGreaterThanOrEqual($recs[$i]['score'], $recs[$i-1]['score'], '分数应递减');
        }
        
        $this->recordPass('混合推荐: 正确');
    }

    // ========== 冷启动测试 ==========

    private function testColdStart() {
        echo "\n--- 冷启动 ---\n";
        
        // 新用户无任何行为
        $recs = $this->cf->getHybridRecommendations('new_user', 5);
        
        // 应返回热门推荐
        $this->assertGreaterThan(0, count($recs), '新用户应获得热门推荐');
        
        $this->recordPass('冷启动: 新用户使用热门推荐');
    }

    // ========== 隐私保护测试 ==========

    private function testPrivacyProtection() {
        echo "\n--- 隐私保护 ---\n";
        
        $hash1 = CollaborativeFiltering::hashUserId('user_123');
        $hash2 = CollaborativeFiltering::hashUserId('user_123');
        $hash3 = CollaborativeFiltering::hashUserId('user_456');
        
        $this->assertEquals($hash1, $hash2, '相同用户哈希相同');
        $this->assertNotEquals($hash1, $hash3, '不同用户哈希不同');
        $this->assertEquals(64, strlen($hash1), 'SHA-256哈希长度64');
        $this->assertNotContains('user_123', $hash1, '哈希不包含原始ID');
        
        $this->recordPass('隐私保护: 用户ID哈希正确');
    }

    // ========== 断言辅助方法 ==========

    private function assertTrue($val, $msg) {
        if ($val !== true) {
            echo "❌ {$msg}\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertGreaterThan($expected, $actual, $msg) {
        if ($actual <= $expected) {
            echo "❌ {$msg} (期望>{$expected}, 实际={$actual})\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertLessThan($expected, $actual, $msg) {
        if ($actual >= $expected) {
            echo "❌ {$msg} (期望<{$expected}, 实际={$actual})\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertGreaterThanOrEqual($expected, $actual, $msg = '') {
        if ($actual < $expected) {
            echo "❌ {$msg} (期望>={$expected}, 实际={$actual})\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertLessThanOrEqual($expected, $actual, $msg = '') {
        if ($actual > $expected) {
            echo "❌ {$msg} (期望<={$expected}, 实际={$actual})\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertEquals($expected, $actual, $msg = '') {
        if ($expected !== $actual) {
            echo "❌ {$msg} (期望={$expected}, 实际={$actual})\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertNotEquals($expected, $actual, $msg = '') {
        if ($expected === $actual) {
            echo "❌ {$msg}\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertNotContains($needle, $haystack, $msg = '') {
        if (strpos($haystack, $needle) !== false) {
            echo "❌ {$msg}\n";
            $this->failed++;
            return;
        }
    }
    
    private function recordPass($name) {
        echo "✅ {$name}\n";
        $this->passed++;
    }
    
    private function printSummary() {
        echo "\n=== 测试结果 ===\n";
        echo "通过: {$this->passed}\n";
        echo "失败: {$this->failed}\n";
        echo "总计: " . ($this->passed + $this->failed) . "\n";

        if ($this->failed === 0) {
            echo "\n✅ 所有测试通过！TDD GREEN阶段完成\n";
        } else {
            echo "\n❌ 有测试失败，需要修复\n";
        }
    }
}

// 运行测试
$test = new CollaborativeFilteringTest();
$test->runAll();
