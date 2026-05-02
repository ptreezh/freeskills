<?php
// Simple test for Comment class
require_once __DIR__ . '/../includes/comment.php';

echo "Testing Comment System...\n\n";

$comment = new Comment();

// Test 1: Add comment
echo "Test 1: Add comment\n";
$result = $comment->addComment(
    'test_skill_001',
    'user_test_001',
    'Test User',
    null,
    'This is a test comment'
);
var_dump($result);
echo "\n";

// Test 2: Get comments
echo "Test 2: Get comments\n";
$result = $comment->getComments('test_skill_001');
var_dump($result);
echo "\n";

// Test 3: Get comment count
echo "Test 3: Get comment count\n";
$count = $comment->getCommentCount('test_skill_001');
echo "Comment count: $count\n\n";

echo "Comment system tests completed.\n";
?>