<?php
/**
 * 5层评价防刷系统TDD测试
 * 遵循Red-Green-Refactor流程
 */

require_once __DIR__ . '/../../../includes/evaluation_anti_spam.php';

class AntiSpamTest {
    private $antiSpam;
    private $passed = 0;
    private $failed = 0;

    public function runAll() {
        echo "=== 5层防刷系统TDD测试 ===\n\n";
        $this->antiSpam = new EvaluationAntiSpam();

        // 第1层：使用门槛
        $this->testLayer1UsageThreshold();
        
        // 第2层：权重计算
        $this->testLayer2WeightByUsage();
        
        // 第3层：评分范围限制
        $this->testLayer3ScoreRangeLimit();
        
        // 第4层：唯一性
        $this->testLayer4Uniqueness();
        
        // 第5层：异常检测
        $this->testLayer5AnomalyDetection();
        
        $this->printSummary();
    }

    // ========== RED 测试 ==========

    private function testLayer1UsageThreshold() {
        echo "--- 第1层：使用门槛 ---\n";
        
        // 使用<5次不能评价
        $canVote = $this->antiSpam->canEvaluate('user_1', 'skill_1', 3);
        $this->assertFalse($canVote, '使用3次不能评价');
        
        // 使用>=5次可以评价
        $canVote = $this->antiSpam->canEvaluate('user_1', 'skill_1', 5);
        $this->assertTrue($canVote, '使用5次可以评价');
        
        $this->recordPass('第1层：使用门槛');
    }

    private function testLayer2WeightByUsage() {
        echo "\n--- 第2层：权重计算 ---\n";
        
        $this->assertEquals(1.0, $this->antiSpam->getWeight(10), '10次=1.0x');
        $this->assertEquals(1.5, $this->antiSpam->getWeight(30), '30次=1.5x');
        $this->assertEquals(2.0, $this->antiSpam->getWeight(75), '75次=2.0x');
        $this->assertEquals(3.0, $this->antiSpam->getWeight(150), '150次=3.0x');
        
        $this->recordPass('第2层：权重计算');
    }

    private function testLayer3ScoreRangeLimit() {
        echo "\n--- 第3层：评分范围限制 ---\n";
        
        // 连续2次极端评分不标记
        $this->antiSpam->recordEvaluation('user_1', 'skill_1', 95);
        $this->antiSpam->recordEvaluation('user_1', 'skill_2', 98);
        $suspicious = $this->antiSpam->isSuspicious('user_1');
        $this->assertFalse($suspicious, '2次极端不标记');
        
        // 连续3次极端评分标记可疑
        $this->antiSpam->recordEvaluation('user_1', 'skill_3', 99);
        $suspicious = $this->antiSpam->isSuspicious('user_1');
        $this->assertTrue($suspicious, '3次连续极端标记可疑');
        
        $this->recordPass('第3层：评分范围限制');
    }

    private function testLayer4Uniqueness() {
        echo "\n--- 第4层：唯一性 ---\n";
        
        // user_1已经评价了skill_1（在层3测试中）
        // 所以不能再次评价skill_1
        $canEval = $this->antiSpam->canEvaluate('user_1', 'skill_1');
        $this->assertFalse($canEval, '已评价不能再次评价');
        
        // 新用户评价新Skill
        $newUser = 'user_new';
        $result1 = $this->antiSpam->evaluate($newUser, 'skill_1', 80);
        $this->assertTrue($result1, '新用户可以评价skill_1');
        
        // 同一个用户不能再评价同一个Skill
        $canEvalAgain = $this->antiSpam->canEvaluate($newUser, 'skill_1');
        $this->assertFalse($canEvalAgain, '评价后不能再次评价同一Skill');
        
        // 但可以评价其他Skill
        $canEvalOther = $this->antiSpam->canEvaluate($newUser, 'skill_2');
        $this->assertTrue($canEvalOther, '可以评价新Skill');
        
        $this->recordPass('第4层：唯一性');
    }

    private function testLayer5AnomalyDetection() {
        echo "\n--- 第5层：异常检测 ---\n";
        
        $now = time();
        
        // 1分钟内3条评价
        $this->antiSpam->evaluate('user_fast', 'skill_1', 80, $now);
        $this->antiSpam->evaluate('user_fast', 'skill_2', 85, $now + 20);
        $this->antiSpam->evaluate('user_fast', 'skill_3', 90, $now + 40);
        
        $weight = $this->antiSpam->getUserWeight('user_fast');
        $this->assertEquals(0.1, $weight, '快速评价权重降至0.1');
        
        // 正常速度评价
        $this->antiSpam->evaluate('user_normal', 'skill_1', 80, $now);
        $this->antiSpam->evaluate('user_normal', 'skill_2', 85, $now + 120);
        
        $weight = $this->antiSpam->getUserWeight('user_normal');
        $this->assertEquals(1.0, $weight, '正常评价权重1.0');
        
        $this->recordPass('第5层：异常检测');
    }

    // ========== 断言辅助方法 ==========

    private function assertTrue($val, $msg) { 
        if ($val !== true) {
            echo "❌ 断言失败: {$msg}\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertFalse($val, $msg) { 
        if ($val !== false) {
            echo "❌ 断言失败: {$msg}\n";
            $this->failed++;
            return;
        }
    }
    
    private function assertEquals($exp, $act, $msg = '') { 
        if (abs($exp - $act) > 0.01) {
            echo "❌ 断言失败: {$msg} (期望={$exp}, 实际={$act})\n";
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
$test = new AntiSpamTest();
$test->runAll();
