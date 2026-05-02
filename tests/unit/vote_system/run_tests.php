<?php
/**
 * 运行投票系统测试
 */

require_once __DIR__ . '/VoteSystemTest.php';

// 简单的测试运行器
$test = new VoteSystemTest();
$methods = get_class_methods($test);
$passed = 0;
$failed = 0;

echo "=== Delta投票系统测试 ===\n\n";

foreach ($methods as $method) {
    if (strpos($method, 'test') === 0) {
        try {
            $test->setUp();
            $test->$method();
            echo "✅ {$method}\n";
            $passed++;
        } catch (Exception $e) {
            echo "❌ {$method}: " . $e->getMessage() . "\n";
            $failed++;
        }
    }
}

echo "\n=== 测试结果 ===\n";
echo "通过: {$passed}\n";
echo "失败: {$failed}\n";
echo "总计: " . ($passed + $failed) . "\n";

if ($failed === 0) {
    echo "\n✅ 所有测试通过！\n";
} else {
    echo "\n❌ 有测试失败\n";
}
