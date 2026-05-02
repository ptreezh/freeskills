<?php
/**
 * Delta投票系统单元测试（纯PHP版，无需PHPUnit）
 */

require_once __DIR__ . '/../../../includes/vote_system.php';

class VoteSystemTest
{
    private $voteSystem;
    private $passed = 0;
    private $failed = 0;

    public function __construct()
    {
        $this->voteSystem = new VoteSystem();
    }

    public function runAll()
    {
        echo "=== Delta投票系统TDD测试 ===\n\n";

        $this->testVoteDeltaMappingExists();
        $this->testCalculateNewUpvote();
        $this->testCalculateNewDownvote();
        $this->testCalculateCancelUpvote();
        $this->testCalculateChangeUpvoteToDownvote();
        $this->testInvalidVoteTypeThrowsException();
        $this->testTargetConfigMapping();

        $this->printSummary();
    }

    private function testVoteDeltaMappingExists()
    {
        $delta = VoteSystem::VOTE_DELTA;
        
        $this->assertEquals(['up' => 1, 'down' => 0, 'score' => 1], $delta['upvote:new'], 'upvote:new');
        $this->assertEquals(['up' => 0, 'down' => 1, 'score' => -1], $delta['downvote:new'], 'downvote:new');
        $this->assertEquals(['up' => -1, 'down' => 0, 'score' => -1], $delta['upvote:cancel'], 'upvote:cancel');
        $this->assertEquals(['up' => 0, 'down' => -1, 'score' => 1], $delta['downvote:cancel'], 'downvote:cancel');
        $this->assertEquals(['up' => -1, 'down' => 1, 'score' => -2], $delta['upvote:downvote'], 'upvote:downvote');
        $this->assertEquals(['up' => 1, 'down' => -1, 'score' => 2], $delta['downvote:upvote'], 'downvote:upvote');
        
        $this->recordPass('VOTE_DELTA映射表完整');
    }

    private function testCalculateNewUpvote()
    {
        $result = $this->voteSystem->calculateVoteDelta('none', 'upvote');
        
        $this->assertEquals(1, $result['up'], 'up增量');
        $this->assertEquals(0, $result['down'], 'down增量');
        $this->assertEquals(1, $result['score'], 'score增量');
        
        $this->recordPass('新upvote计算正确');
    }

    private function testCalculateNewDownvote()
    {
        $result = $this->voteSystem->calculateVoteDelta('none', 'downvote');
        
        $this->assertEquals(0, $result['up']);
        $this->assertEquals(1, $result['down']);
        $this->assertEquals(-1, $result['score']);
        
        $this->recordPass('新downvote计算正确');
    }

    private function testCalculateCancelUpvote()
    {
        $result = $this->voteSystem->calculateVoteDelta('upvote', 'cancel');
        
        $this->assertEquals(-1, $result['up']);
        $this->assertEquals(0, $result['down']);
        $this->assertEquals(-1, $result['score']);
        
        $this->recordPass('取消upvote计算正确');
    }

    private function testCalculateChangeUpvoteToDownvote()
    {
        $result = $this->voteSystem->calculateVoteDelta('upvote', 'downvote');
        
        $this->assertEquals(-1, $result['up']);
        $this->assertEquals(1, $result['down']);
        $this->assertEquals(-2, $result['score']);
        
        $this->recordPass('改投票up→down计算正确');
    }

    private function testInvalidVoteTypeThrowsException()
    {
        $exceptionThrown = false;
        try {
            $this->voteSystem->calculateVoteDelta('invalid', 'new');
        } catch (InvalidArgumentException $e) {
            $exceptionThrown = true;
        }
        
        if ($exceptionThrown) {
            $this->recordPass('无效投票类型抛出异常');
        } else {
            $this->recordFail('无效投票类型应抛出异常');
        }
    }

    private function testTargetConfigMapping()
    {
        $config = VoteSystem::TARGET_CONFIG;
        
        $this->assertTrue(isset($config['skill']), 'skill配置存在');
        $this->assertTrue(isset($config['comment']), 'comment配置存在');
        $this->assertEquals('skills', $config['skill']['table']);
        $this->assertEquals('skill_id', $config['skill']['id_column']);
        
        $this->recordPass('TARGET_CONFIG映射正确');
    }

    // ========== 断言辅助方法 ==========

    private function assertEquals($expected, $actual, $message = '')
    {
        if ($expected !== $actual) {
            throw new Exception("Expected " . json_encode($expected) . " but got " . json_encode($actual) . ($message ? " ({$message})" : ''));
        }
    }

    private function assertTrue($value, $message = '')
    {
        if ($value !== true) {
            throw new Exception("Expected true but got " . json_encode($value) . ($message ? " ({$message})" : ''));
        }
    }

    private function recordPass($testName)
    {
        echo "✅ {$testName}\n";
        $this->passed++;
    }

    private function recordFail($testName)
    {
        echo "❌ {$testName}\n";
        $this->failed++;
    }

    private function printSummary()
    {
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
$test = new VoteSystemTest();
$test->runAll();
