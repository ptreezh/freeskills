<?php
/**
 * Unit tests for the personalization feature
 * 
 * These tests verify the core functionality of the personalization system
 */

// Mock classes for testing
class MockBaseModel extends BaseModel
{
    private $mockData = [];
    
    public function __construct($data = []) {
        $this->mockData = $data;
    }
    
    protected function loadData() {
        return $this->mockData;
    }
    
    protected function saveData($data) {
        $this->mockData = $data;
        return true;
    }
}

// Test suite
class PersonalizationTestSuite
{
    private $results = [];
    
    public function runAllTests()
    {
        echo "Running Personalization Feature Unit Tests...\n\n";
        
        $this->testBaseModel();
        $this->testUserBehaviorModel();
        $this->testRecommendationEngine();
        $this->testSecurityValidator();
        $this->testMatrixOperations();
        
        $this->printResults();
    }
    
    private function testBaseModel()
    {
        echo "Testing BaseModel...\n";
        
        try {
            $model = new MockBaseModel(['test' => 'data']);
            $data = $model->loadData();
            
            if ($data['test'] === 'data') {
                $this->pass('BaseModel loadData works correctly');
            } else {
                $this->fail('BaseModel loadData failed');
            }
        } catch (Exception $e) {
            $this->fail('BaseModel test threw exception: ' . $e->getMessage());
        }
    }
    
    private function testUserBehaviorModel()
    {
        echo "Testing UserBehaviorModel...\n";
        
        try {
            // Test creating a new behavior
            $behaviorModel = new UserBehavior();
            $behavior = $behaviorModel->recordAction('user123', 'skill456', 'like', 1, ['source' => 'homepage']);
            
            if ($behavior && isset($behavior['id']) && $behavior['user_id'] === 'user123') {
                $this->pass('UserBehaviorModel recordAction works correctly');
            } else {
                $this->fail('UserBehaviorModel recordAction failed');
            }
        } catch (Exception $e) {
            $this->fail('UserBehaviorModel test threw exception: ' . $e->getMessage());
        }
    }
    
    private function testRecommendationEngine()
    {
        echo "Testing RecommendationEngine...\n";
        
        try {
            $engine = new RecommendationEngine();
            
            // Test that the engine can be instantiated
            if ($engine instanceof RecommendationEngine) {
                $this->pass('RecommendationEngine instantiation works correctly');
            } else {
                $this->fail('RecommendationEngine instantiation failed');
            }
        } catch (Exception $e) {
            $this->fail('RecommendationEngine test threw exception: ' . $e->getMessage());
        }
    }
    
    private function testSecurityValidator()
    {
        echo "Testing SecurityValidator...\n";
        
        try {
            $validator = new SecurityValidator();
            
            // Test input validation
            $cleanInput = $validator->validateInput('<script>alert("test")</script>Hello', 'string');
            
            if (strpos($cleanInput, '<script>') === false && strpos($cleanInput, 'Hello') !== false) {
                $this->pass('SecurityValidator input sanitization works correctly');
            } else {
                $this->fail('SecurityValidator input sanitization failed');
            }
        } catch (Exception $e) {
            $this->fail('SecurityValidator test threw exception: ' . $e->getMessage());
        }
    }
    
    private function testMatrixOperations()
    {
        echo "Testing MatrixOperations...\n";
        
        try {
            // Test cosine similarity
            $vecA = [1, 2, 3];
            $vecB = [4, 5, 6];
            $similarity = MatrixOperations::cosineSimilarity($vecA, $vecB);
            
            if (is_float($similarity) && $similarity >= -1 && $similarity <= 1) {
                $this->pass('MatrixOperations cosineSimilarity works correctly');
            } else {
                $this->fail('MatrixOperations cosineSimilarity failed');
            }
        } catch (Exception $e) {
            $this->fail('MatrixOperations test threw exception: ' . $e->getMessage());
        }
    }
    
    private function pass($message)
    {
        echo "  ✓ PASS: {$message}\n";
        $this->results[] = ['status' => 'PASS', 'message' => $message];
    }
    
    private function fail($message)
    {
        echo "  ✗ FAIL: {$message}\n";
        $this->results[] = ['status' => 'FAIL', 'message' => $message];
    }
    
    private function printResults()
    {
        echo "\n" . str_repeat("-", 50) . "\n";
        echo "Test Results Summary:\n";
        
        $passed = 0;
        $failed = 0;
        
        foreach ($this->results as $result) {
            if ($result['status'] === 'PASS') {
                $passed++;
            } else {
                $failed++;
            }
        }
        
        echo "Passed: {$passed}\n";
        echo "Failed: {$failed}\n";
        echo "Total: " . ($passed + $failed) . "\n";
        
        if ($failed > 0) {
            echo "\nFailed tests:\n";
            foreach ($this->results as $result) {
                if ($result['status'] === 'FAIL') {
                    echo "  - {$result['message']}\n";
                }
            }
        }
    }
}

// Run the tests if this file is executed directly
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $suite = new PersonalizationTestSuite();
    $suite->runAllTests();
}