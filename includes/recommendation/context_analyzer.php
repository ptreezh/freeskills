<?php
/**
 * Context Analyzer Service for FreeAgentSkills.com
 * 
 * This service analyzes conversation context to suggest relevant skills automatically.
 */

require_once __DIR__ . '/semantic_search.php';

class ContextAnalyzerService 
{
    private $semanticSearchService;
    
    public function __construct() 
    {
        $this->semanticSearchService = new SemanticSearchService();
    }

    /**
     * Analyze conversation context to identify relevant topics and skills
     */
    public function analyzeContext($conversationHistory, $userId = null) 
    {
        // Normalize the conversation history to ensure it's in the expected format
        $normalizedHistory = $this->normalizeConversationHistory($conversationHistory);
        
        // Extract key topics and intents from the conversation
        $topics = $this->extractTopics($normalizedHistory);
        $intents = $this->extractIntents($normalizedHistory);
        
        // Identify relevant skills based on topics and intents
        $relevantSkills = $this->findRelevantSkills($topics, $intents);
        
        // Filter skills based on user preferences and history if user ID is provided
        if ($userId) {
            $relevantSkills = $this->filterForUser($relevantSkills, $userId);
        }
        
        return [
            'success' => true,
            'analysis' => [
                'topics' => $topics,
                'intents' => $intents,
                'relevant_skills' => $relevantSkills,
                'confidence_score' => $this->calculateConfidenceScore($topics, $intents)
            ]
        ];
    }

    /**
     * Normalize conversation history to ensure consistent format
     */
    private function normalizeConversationHistory($conversationHistory) 
    {
        $normalized = [];
        
        // If it's a string, treat it as a single message
        if (is_string($conversationHistory)) {
            $normalized[] = [
                'speaker' => 'user',
                'message' => $conversationHistory,
                'timestamp' => time()
            ];
        } 
        // If it's an array of messages, normalize each
        elseif (is_array($conversationHistory)) {
            foreach ($conversationHistory as $index => $message) {
                if (is_string($message)) {
                    $normalized[] = [
                        'speaker' => ($index % 2 === 0) ? 'user' : 'assistant',
                        'message' => $message,
                        'timestamp' => time() - (count($conversationHistory) - $index) // Approximate timestamps
                    ];
                } elseif (is_array($message)) {
                    $normalized[] = [
                        'speaker' => $message['speaker'] ?? 'unknown',
                        'message' => $message['message'] ?? $message['text'] ?? '',
                        'timestamp' => $message['timestamp'] ?? time()
                    ];
                }
            }
        }
        
        return $normalized;
    }

    /**
     * Extract topics from conversation history using semantic analysis
     */
    private function extractTopics($conversationHistory) 
    {
        $allText = '';
        foreach ($conversationHistory as $message) {
            $allText .= ' ' . $message['message'];
        }
        
        // Simple keyword-based topic extraction
        // In a production system, this would use more sophisticated NLP techniques
        $topicPatterns = [
            'data_analysis' => ['analyze', 'data', 'dataset', 'visualization', 'chart', 'graph', 'statistic', 'metric', 'report'],
            'finance' => ['finance', 'financial', 'investment', 'budget', 'accounting', 'tax', 'expense', 'revenue', 'profit'],
            'research' => ['research', 'study', 'academic', 'scholarly', 'thesis', 'paper', 'citation', 'bibliography', 'literature'],
            'social_media' => ['social', 'media', 'facebook', 'twitter', 'instagram', 'linkedin', 'tiktok', 'post', 'share', 'engagement'],
            'seo' => ['seo', 'search', 'optimization', 'keyword', 'traffic', 'ranking', 'algorithm', 'content'],
            'programming' => ['code', 'program', 'develop', 'software', 'app', 'api', 'debug', 'function', 'script'],
            'writing' => ['write', 'article', 'blog', 'content', 'copy', 'draft', 'edit', 'proofread', 'grammar'],
            'marketing' => ['marketing', 'campaign', 'audience', 'brand', 'promotion', 'advertising', 'conversion', 'leads'],
            'operations' => ['operation', 'process', 'workflow', 'efficiency', 'productivity', 'management', 'organization', 'system'],
            'science' => ['science', 'scientific', 'experiment', 'hypothesis', 'research', 'lab', 'study', 'theory']
        ];
        
        $topics = [];
        $allTextLower = strtolower($allText);
        
        foreach ($topicPatterns as $topic => $patterns) {
            $count = 0;
            foreach ($patterns as $pattern) {
                $count += substr_count($allTextLower, $pattern);
            }
            
            if ($count > 0) {
                $topics[] = [
                    'name' => $topic,
                    'relevance_score' => min($count * 0.1, 1.0), // Normalize to 0-1 range
                    'mentions' => $count
                ];
            }
        }
        
        // Sort topics by relevance score
        usort($topics, function($a, $b) {
            return $b['relevance_score'] <=> $a['relevance_score'];
        });
        
        return $topics;
    }

    /**
     * Extract intents from conversation history
     */
    private function extractIntents($conversationHistory) 
    {
        $allText = '';
        foreach ($conversationHistory as $message) {
            $allText .= ' ' . $message['message'];
        }
        
        $intents = [];
        $allTextLower = strtolower($allText);
        
        // Intent patterns
        $intentPatterns = [
            'question' => ['what', 'how', 'why', 'when', 'where', 'who', '?'],
            'request_help' => ['help', 'assist', 'can you', 'could you', 'please', 'want to', 'need to'],
            'compare' => ['compare', 'difference', 'versus', 'vs', 'between', 'similar', 'different'],
            'generate' => ['create', 'make', 'generate', 'produce', 'build', 'write', 'draft', 'develop'],
            'analyze' => ['analyze', 'examine', 'evaluate', 'review', 'assess', 'study', 'break down'],
            'summarize' => ['summarize', 'summary', 'summarise', 'overview', 'outline', 'recap', 'brief'],
            'calculate' => ['calculate', 'compute', 'math', 'formula', 'equation', 'add', 'subtract', 'multiply', 'divide', 'count'],
            'recommend' => ['recommend', 'suggest', 'advise', 'propose', 'advocate', 'endorse'],
            'search_find' => ['find', 'search', 'locate', 'discover', 'look for', 'seek', 'hunt for'],
            'automate' => ['automate', 'automatic', 'schedule', 'routine', 'repeat', 'batch', 'streamline']
        ];
        
        foreach ($intentPatterns as $intent => $patterns) {
            $count = 0;
            foreach ($patterns as $pattern) {
                $count += substr_count($allTextLower, $pattern);
            }
            
            if ($count > 0) {
                $intents[] = [
                    'name' => $intent,
                    'confidence' => min($count * 0.15, 1.0), // Normalize to 0-1 range
                    'frequency' => $count
                ];
            }
        }
        
        // Sort intents by confidence
        usort($intents, function($a, $b) {
            return $b['confidence'] <=> $a['confidence'];
        });
        
        return $intents;
    }

    /**
     * Find relevant skills based on topics and intents
     */
    private function findRelevantSkills($topics, $intents) 
    {
        $relevantSkills = [];
        
        // Combine topics and intents for a more comprehensive search query
        $searchTerms = [];
        foreach ($topics as $topic) {
            if ($topic['relevance_score'] > 0.3) { // Only include topics with significant relevance
                $searchTerms[] = $topic['name'];
            }
        }
        
        foreach ($intents as $intent) {
            if ($intent['confidence'] > 0.3) { // Only include intents with significant confidence
                $searchTerms[] = $intent['name'];
            }
        }
        
        if (empty($searchTerms)) {
            // If no specific topics/intents identified, return popular skills
            return $this->getPopularSkills(10);
        }
        
        // Create a combined search query
        $searchQuery = implode(' ', $searchTerms);
        
        // Use semantic search to find relevant skills
        $searchResults = $this->semanticSearchService->searchSkills($searchQuery, 20, true);
        
        if ($searchResults['success']) {
            foreach ($searchResults['results'] as $skill) {
                // Calculate relevance score based on how well the skill matches the identified topics/intents
                $relevanceScore = $this->calculateRelevanceScore($skill, $topics, $intents);
                
                $skill['relevance_score'] = $relevanceScore;
                $relevantSkills[] = $skill;
            }
            
            // Sort by relevance score
            usort($relevantSkills, function($a, $b) {
                return $b['relevance_score'] <=> $a['relevance_score'];
            });
        }
        
        return array_slice($relevantSkills, 0, 10); // Return top 10 most relevant skills
    }

    /**
     * Calculate relevance score for a skill based on topics and intents
     */
    private function calculateRelevanceScore($skill, $topics, $intents) 
    {
        $score = 0;
        
        // Boost score based on topic matches
        foreach ($topics as $topic) {
            if ($topic['relevance_score'] > 0.3) {
                // Check if skill name, description, or categories match the topic
                $skillText = strtolower($skill['name'] . ' ' . $skill['description'] . ' ' . implode(' ', $skill['categories'] ?? []));
                
                if (strpos($skillText, $topic['name']) !== false) {
                    $score += $topic['relevance_score'] * 0.4; // 40% weight for topic match
                }
            }
        }
        
        // Boost score based on intent matches
        foreach ($intents as $intent) {
            if ($intent['confidence'] > 0.3) {
                // Check if skill functionality matches the intent
                $skillText = strtolower($skill['name'] . ' ' . $skill['description'] . ' ' . implode(' ', $skill['tags'] ?? []));
                
                if (strpos($skillText, $intent['name']) !== false) {
                    $score += $intent['confidence'] * 0.3; // 30% weight for intent match
                }
            }
        }
        
        // Boost score based on skill popularity/rating
        $popularityBoost = min(($skill['rating'] / 5.0) * 0.15, 0.15); // Up to 15% boost for high ratings
        $popularityBoost += min(log($skill['downloads'] + 1) * 0.02, 0.15); // Up to 15% boost for downloads
        $score += $popularityBoost;
        
        // Ensure score doesn't exceed 1.0
        return min($score, 1.0);
    }

    /**
     * Get popular skills as fallback
     */
    private function getPopularSkills($limit) 
    {
        $skillsFile = __DIR__ . '/../data/skills.json';
        
        if (!file_exists($skillsFile)) {
            return [];
        }
        
        $allSkills = json_decode(file_get_contents($skillsFile), true);
        $skills = $allSkills['skills'] ?? [];
        
        // Sort by a combination of rating and downloads
        usort($skills, function($a, $b) {
            $aScore = ($a['rating'] * 0.7) + (log($a['downloads'] + 1) * 0.3);
            $bScore = ($b['rating'] * 0.7) + (log($b['downloads'] + 1) * 0.3);
            return $bScore <=> $aScore;
        });
        
        return array_slice($skills, 0, $limit);
    }

    /**
     * Filter skills based on user preferences and history
     */
    private function filterForUser($skills, $userId) 
    {
        // In a real implementation, this would load user preferences and history
        // For now, we'll just return the skills as is
        return $skills;
    }

    /**
     * Calculate confidence score for the context analysis
     */
    private function calculateConfidenceScore($topics, $intents) 
    {
        $topicCount = count($topics);
        $intentCount = count($intents);
        
        // Confidence increases with more identified topics and intents
        $confidence = min(($topicCount * 0.3) + ($intentCount * 0.2), 1.0);
        
        return $confidence;
    }

    /**
     * Suggest skills based on conversation context
     */
    public function suggestSkills($conversationHistory, $userId = null, $limit = 5) 
    {
        $analysis = $this->analyzeContext($conversationHistory, $userId);
        
        if (!$analysis['success']) {
            return $analysis;
        }
        
        $suggestions = array_slice($analysis['analysis']['relevant_skills'], 0, $limit);
        
        return [
            'success' => true,
            'suggestions' => $suggestions,
            'analysis' => $analysis['analysis']
        ];
    }

    /**
     * Invoke a skill automatically based on context (with user permission)
     */
    public function invokeSkillWithContext($skillId, $conversationContext, $userPermission = false) 
    {
        if (!$userPermission) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'PERMISSION_DENIED',
                    'message' => 'User permission required to automatically invoke skill'
                ]
            ];
        }
        
        // In a real implementation, this would execute the skill with the provided context
        // For now, we'll return a mock response
        return [
            'success' => true,
            'skill_invoked' => $skillId,
            'context_applied' => true,
            'result' => 'Mock result - skill would be executed in real implementation'
        ];
    }
}

// Example usage:
/*
$contextAnalyzer = new ContextAnalyzerService();

$conversation = [
    ['speaker' => 'user', 'message' => 'I need to analyze my social media engagement metrics'],
    ['speaker' => 'assistant', 'message' => 'Sure, what specific metrics are you interested in?'],
    ['speaker' => 'user', 'message' => 'Likes, shares, comments, and reach would be great']
];

$analysis = $contextAnalyzer->analyzeContext($conversation);
print_r($analysis);

$suggestions = $contextAnalyzer->suggestSkills($conversation);
print_r($suggestions);
*/
?>