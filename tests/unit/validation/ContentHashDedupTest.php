<?php
/**
 * 内容哈希去重系统TDD测试
 */

require_once __DIR__ . '/../../../includes/content_hash_dedup.php';

class ContentHashDedupTest {
    private $dedup;
    private $passed = 0;
    private $failed = 0;

    public function runAll() {
        echo "=== 内容哈希去重TDD测试 ===\n\n";
        $this->dedup = new ContentHashDedup();

        $this->testHashCalculation();
        $this->testDuplicateDetection();
        $this->testThreeLevelRegistry();
        $this->testAutoUpvote();
        
        $this->printSummary();
    }

    private function testHashCalculation() {
        echo "--- 哈希计算 ---\n";
        
        $hash1 = $this->dedup->calculateHash(['code.php' => '<?php echo "hello";']);
        $hash2 = $this->dedup->calculateHash(['code.php' => '<?php echo "hello";']);
        $hash3 = $this->dedup->calculateHash(['code.php' => '<?php echo "world";']);
        
        $this->assertEquals($hash1, $hash2, '相同内容哈希相同');
        $this->assertNotEquals($hash1, $hash3, '不同内容哈希不同');
        $this->assertEquals(64, strlen($hash1), 'SHA-256哈希长度64');
        
        $this->recordPass('哈希计算正确');
    }

    private function testDuplicateDetection() {
        echo "\n--- 重复检测 ---\n";
        
        $this->dedup->register('skill_1', 'hash_abc', 'Skill One', 'author_1');
        
        $isDup = $this->dedup->isDuplicate('hash_abc');
        $this->assertTrue($isDup, '相同哈希标记重复');
        
        $isNotDup = $this->dedup->isDuplicate('hash_new');
        $this->assertFalse($isNotDup, '新哈希不重复');
        
        $original = $this->dedup->findOriginal('hash_abc');
        $this->assertEquals('skill_1', $original, '找到原版');
        
        $this->recordPass('重复检测');
    }

    private function testThreeLevelRegistry() {
        echo "\n--- 三级注册表 ---\n";
        
        $this->dedup->register('skill_2', 'hash_def', 'Skill Two', 'author_2');
        $this->dedup->register('skill_3', 'hash_ghi', 'Skill Two', 'author_2');  // 同名不同版本
        
        $byName = $this->dedup->findByName('Skill Two');
        $this->assertEquals(2, count($byName), '按名称找到2个');
        
        $byAuthor = $this->dedup->findByAuthor('author_2');
        $this->assertEquals(2, count($byAuthor), '按作者找到2个');
        
        $byHash = $this->dedup->findByHash('hash_def');
        $this->assertEquals('skill_2', $byHash, '按哈希找到');
        
        $this->recordPass('三级注册表');
    }

    private function testAutoUpvote() {
        echo "\n--- 重复上传处理 ---\n";
        
        $this->dedup->register('skill_orig', 'hash_xyz', 'Original', 'author_orig');
        
        $result = $this->dedup->handleDuplicate('skill_dup', 'hash_xyz', 'author_dup');
        
        $this->assertTrue($result['is_duplicate'], '标记重复');
        $this->assertEquals('skill_orig', $result['original_id'], '链接原版');
        $this->assertTrue($result['auto_upvote'], '自动投票');
        
        $this->recordPass('重复上传处理');
    }

    // 断言辅助
    private function assertEquals($a, $b, $msg) { 
        if ($a !== $b) {
            echo "❌ {$msg}: 期望={$a}, 实际={$b}\n";
            $this->failed++;
        }
    }
    private function assertNotEquals($a, $b, $msg) { 
        if ($a === $b) {
            echo "❌ {$msg}: 应不同\n";
            $this->failed++;
        }
    }
    private function assertTrue($v, $msg) { 
        if (!$v) {
            echo "❌ {$msg}\n";
            $this->failed++;
        }
    }
    private function assertFalse($v, $msg) { 
        if ($v) {
            echo "❌ {$msg}\n";
            $this->failed++;
        }
    }
    
    private function recordPass($n) { echo "✅ {$n}\n"; $this->passed++; }
    private function printSummary() { 
        echo "\n=== {$this->passed}通过, {$this->failed}失败 ===\n";
        if ($this->failed === 0) echo "\n✅ 所有测试通过！TDD GREEN阶段完成\n";
    }
}

$test = new ContentHashDedupTest();
$test->runAll();
