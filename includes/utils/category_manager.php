<?php
/**
 * Category Management Service for FreeAgentSkills.com
 * 
 * This service handles the expanded skill classification system including
 * new categories like Social Sciences, Research & Writing, SEO, and Operations.
 */

class CategoryManagerService 
{
    private $categoriesFile;
    private $skillsFile;
    
    public function __construct() 
    {
        $this->categoriesFile = __DIR__ . '/../data/categories.json';
        $this->skillsFile = __DIR__ . '/../data/skills.json';
        
        // Ensure data files exist
        $this->ensureDataFilesExist();
    }
    
    /**
     * Ensure required data files exist with default content
     */
    private function ensureDataFilesExist() 
    {
        // Create categories file if it doesn't exist
        if (!file_exists($this->categoriesFile)) {
            $defaultCategories = [
                'categories' => [
                    [
                        'id' => 'category_tools',
                        'name' => 'Tools',
                        'parent_id' => null,
                        'description' => 'General tools and utilities',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_development',
                        'name' => 'Development',
                        'parent_id' => null,
                        'description' => 'Development tools and resources',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_data_ai',
                        'name' => 'Data & AI',
                        'parent_id' => null,
                        'description' => 'Data processing and artificial intelligence tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_business',
                        'name' => 'Business',
                        'parent_id' => null,
                        'description' => 'Business and productivity tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_devops',
                        'name' => 'DevOps',
                        'parent_id' => null,
                        'description' => 'Development operations tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_education',
                        'name' => 'Education',
                        'parent_id' => null,
                        'description' => 'Educational resources and tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_entertainment',
                        'name' => 'Entertainment',
                        'parent_id' => null,
                        'description' => 'Entertainment and media tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_health',
                        'name' => 'Health',
                        'parent_id' => null,
                        'description' => 'Health and wellness tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_finance',
                        'name' => 'Finance',
                        'parent_id' => null,
                        'description' => 'Financial tools and resources',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_creative',
                        'name' => 'Creative',
                        'parent_id' => null,
                        'description' => 'Creative and design tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_productivity',
                        'name' => 'Productivity',
                        'parent_id' => null,
                        'description' => 'Productivity and organization tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_social_sciences',
                        'name' => 'Social Sciences',
                        'parent_id' => null,
                        'description' => 'Social sciences and humanities tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_research_writing',
                        'name' => 'Research & Writing',
                        'parent_id' => null,
                        'description' => 'Research and academic writing tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_seo',
                        'name' => 'SEO',
                        'parent_id' => null,
                        'description' => 'Search engine optimization tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ],
                    [
                        'id' => 'category_operations',
                        'name' => 'Operations',
                        'parent_id' => null,
                        'description' => 'Business operations and management tools',
                        'skill_count' => 0,
                        'created_at' => date('c'),
                        'updated_at' => date('c')
                    ]
                ],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 15
                ]
            ];
            
            file_put_contents($this->categoriesFile, json_encode($defaultCategories, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        
        // Create skills file if it doesn't exist
        if (!file_exists($this->skillsFile)) {
            $defaultSkills = [
                'skills' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
            
            file_put_contents($this->skillsFile, json_encode($defaultSkills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    
    /**
     * Get all categories with their hierarchy
     */
    public function getAllCategories() 
    {
        $categoriesData = json_decode(file_get_contents($this->categoriesFile), true);
        return $categoriesData['categories'] ?? [];
    }
    
    /**
     * Get category by ID
     */
    public function getCategoryById($categoryId) 
    {
        $categories = $this->getAllCategories();
        
        foreach ($categories as $category) {
            if ($category['id'] === $categoryId) {
                return $category;
            }
        }
        
        return null;
    }
    
    /**
     * Create a new category
     */
    public function createCategory($name, $description, $parentId = null) 
    {
        $categoriesData = json_decode(file_get_contents($this->categoriesFile), true);
        $categories = &$categoriesData['categories'];
        
        // Generate a unique ID for the category
        $categoryId = 'category_' . strtolower(str_replace([' ', '&', ',', '.'], '_', $name)) . '_' . uniqid();
        
        // Check if category with this name already exists
        foreach ($categories as $category) {
            if (strtolower($category['name']) === strtolower($name)) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'CATEGORY_EXISTS',
                        'message' => 'A category with this name already exists'
                    ]
                ];
            }
        }
        
        // Create the new category
        $newCategory = [
            'id' => $categoryId,
            'name' => $name,
            'parent_id' => $parentId,
            'description' => $description,
            'skill_count' => 0,
            'created_at' => date('c'),
            'updated_at' => date('c')
        ];
        
        $categories[] = $newCategory;
        $categoriesData['metadata']['last_updated'] = date('c');
        $categoriesData['metadata']['total_count'] = count($categories);
        
        // Save the updated categories
        file_put_contents($this->categoriesFile, json_encode($categoriesData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'category' => $newCategory,
            'message' => 'Category created successfully'
        ];
    }
    
    /**
     * Update an existing category
     */
    public function updateCategory($categoryId, $name, $description, $parentId = null) 
    {
        $categoriesData = json_decode(file_get_contents($this->categoriesFile), true);
        $categories = &$categoriesData['categories'];
        
        $categoryIndex = null;
        foreach ($categories as $index => $category) {
            if ($category['id'] === $categoryId) {
                $categoryIndex = $index;
                break;
            }
        }
        
        if ($categoryIndex === null) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'CATEGORY_NOT_FOUND',
                    'message' => 'Category not found'
                ]
            ];
        }
        
        // Update the category
        $categories[$categoryIndex]['name'] = $name;
        $categories[$categoryIndex]['description'] = $description;
        $categories[$categoryIndex]['parent_id'] = $parentId;
        $categories[$categoryIndex]['updated_at'] = date('c');
        
        $categoriesData['metadata']['last_updated'] = date('c');
        
        // Save the updated categories
        file_put_contents($this->categoriesFile, json_encode($categoriesData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'category' => $categories[$categoryIndex],
            'message' => 'Category updated successfully'
        ];
    }
    
    /**
     * Delete a category
     */
    public function deleteCategory($categoryId) 
    {
        $categoriesData = json_decode(file_get_contents($this->categoriesFile), true);
        $categories = &$categoriesData['categories'];
        
        $categoryIndex = null;
        foreach ($categories as $index => $category) {
            if ($category['id'] === $categoryId) {
                $categoryIndex = $index;
                break;
            }
        }
        
        if ($categoryIndex === null) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'CATEGORY_NOT_FOUND',
                    'message' => 'Category not found'
                ]
            ];
        }
        
        // Check if category has subcategories or skills
        $hasSubcategories = false;
        $hasSkills = false;
        
        foreach ($categories as $category) {
            if ($category['parent_id'] === $categoryId) {
                $hasSubcategories = true;
            }
        }
        
        // Check if any skills belong to this category
        $skillsData = json_decode(file_get_contents($this->skillsFile), true);
        foreach ($skillsData['skills'] as $skill) {
            if (in_array($categoryId, $skill['categories'] ?? [])) {
                $hasSkills = true;
            }
        }
        
        if ($hasSubcategories || $hasSkills) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'CATEGORY_HAS_CHILDREN',
                    'message' => 'Cannot delete category with subcategories or skills'
                ]
            ];
        }
        
        // Remove the category
        unset($categories[$categoryIndex]);
        $categories = array_values($categories); // Re-index array
        
        $categoriesData['metadata']['last_updated'] = date('c');
        $categoriesData['metadata']['total_count'] = count($categories);
        
        // Save the updated categories
        file_put_contents($this->categoriesFile, json_encode($categoriesData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'message' => 'Category deleted successfully'
        ];
    }
    
    /**
     * Get skills by category
     */
    public function getSkillsByCategory($categoryId, $limit = 20, $offset = 0) 
    {
        $skillsData = json_decode(file_get_contents($this->skillsFile), true);
        $allSkills = $skillsData['skills'] ?? [];
        
        $filteredSkills = [];
        foreach ($allSkills as $skill) {
            if (in_array($categoryId, $skill['categories'] ?? [])) {
                $filteredSkills[] = $skill;
            }
        }
        
        // Apply pagination
        $paginatedSkills = array_slice($filteredSkills, $offset, $limit);
        
        return [
            'success' => true,
            'skills' => $paginatedSkills,
            'total_count' => count($filteredSkills),
            'returned_count' => count($paginatedSkills)
        ];
    }
    
    /**
     * Automatically categorize a skill based on its content
     */
    public function autoCategorizeSkill($skill) 
    {
        $skillText = strtolower($skill['name'] . ' ' . $skill['description'] . ' ' . implode(' ', $skill['tags'] ?? []));
        
        // Define category keywords
        $categoryKeywords = [
            'category_social_sciences' => [
                'social', 'psychology', 'sociology', 'anthropology', 'political', 'economics', 
                'humanities', 'behavior', 'culture', 'society', 'demographics', 'survey', 
                'poll', 'research', 'social science', 'ethnography', 'qualitative', 'quantitative'
            ],
            'category_research_writing' => [
                'research', 'writing', 'academic', 'scholarly', 'thesis', 'dissertation', 
                'bibliography', 'citation', 'literature', 'manuscript', 'editing', 'proofreading', 
                'publishing', 'journal', 'paper', 'study', 'methodology', 'analysis', 'data collection'
            ],
            'category_seo' => [
                'seo', 'search', 'optimization', 'keyword', 'ranking', 'algorithm', 'crawler', 
                'indexing', 'backlink', 'traffic', 'conversion', 'organic', 'ppc', 'sem', 
                'google', 'bing', 'search engine', 'visibility', 'page speed', 'meta tags'
            ],
            'category_operations' => [
                'operations', 'business', 'management', 'logistics', 'supply chain', 'inventory', 
                'procurement', 'hr', 'human resources', 'finance', 'accounting', 'strategy', 
                'planning', 'process', 'workflow', 'efficiency', 'productivity', 'organization'
            ],
            'category_data_ai' => [
                'data', 'ai', 'machine learning', 'ml', 'artificial intelligence', 'neural', 
                'algorithm', 'prediction', 'model', 'training', 'analytics', 'statistics', 
                'visualization', 'dashboard', 'big data', 'deep learning', 'nlp', 'computer vision'
            ],
            'category_development' => [
                'development', 'programming', 'code', 'software', 'app', 'api', 'framework', 
                'library', 'sdk', 'debug', 'test', 'deploy', 'devops', 'git', 'version control', 
                'database', 'backend', 'frontend', 'fullstack', 'mobile', 'web', 'cloud'
            ],
            'category_business' => [
                'business', 'marketing', 'sales', 'customer', 'crm', 'lead', 'prospect', 
                'revenue', 'profit', 'growth', 'strategy', 'consulting', 'enterprise', 
                'startup', 'pitch', 'presentation', 'meeting', 'negotiation', 'contract'
            ],
            'category_creative' => [
                'creative', 'design', 'graphic', 'ui', 'ux', 'art', 'illustration', 'animation', 
                'video', 'audio', 'music', 'photography', 'content', 'branding', 'logo', 
                'typography', 'color', 'layout', 'prototype', 'mockup', 'wireframe'
            ],
            'category_productivity' => [
                'productivity', 'task', 'calendar', 'schedule', 'time management', 'planning', 
                'organization', 'note', 'memo', 'reminder', 'focus', 'pomodoro', 'habit', 
                'goal', 'tracking', 'workflow', 'automation', 'tool', 'utility', 'efficiency'
            ]
        ];
        
        $assignedCategories = [];
        
        // Check for matches in each category
        foreach ($categoryKeywords as $categoryId => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($skillText, $keyword) !== false) {
                    if (!in_array($categoryId, $assignedCategories)) {
                        $assignedCategories[] = $categoryId;
                    }
                }
            }
        }
        
        // If no categories matched, assign to 'Tools' as default
        if (empty($assignedCategories)) {
            $assignedCategories[] = 'category_tools';
        }
        
        return $assignedCategories;
    }
    
    /**
     * Update category counts based on current skills
     */
    public function updateCategoryCounts() 
    {
        $categoriesData = json_decode(file_get_contents($this->categoriesFile), true);
        $categories = &$categoriesData['categories'];
        
        // Initialize all counts to 0
        foreach ($categories as &$category) {
            $category['skill_count'] = 0;
        }
        
        // Load skills
        $skillsData = json_decode(file_get_contents($this->skillsFile), true);
        $skills = $skillsData['skills'] ?? [];
        
        // Count skills for each category
        foreach ($skills as $skill) {
            $skillCategories = $skill['categories'] ?? [];
            foreach ($skillCategories as $categoryId) {
                foreach ($categories as &$category) {
                    if ($category['id'] === $categoryId) {
                        $category['skill_count']++;
                        break;
                    }
                }
            }
        }
        
        $categoriesData['metadata']['last_updated'] = date('c');
        
        // Save the updated categories
        file_put_contents($this->categoriesFile, json_encode($categoriesData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'message' => 'Category counts updated successfully'
        ];
    }
    
    /**
     * Get category hierarchy with skill counts
     */
    public function getCategoryHierarchy() 
    {
        $categories = $this->getAllCategories();
        
        // Build a tree structure
        $categoryTree = [];
        $categoryMap = [];
        
        // Create a map of categories by ID
        foreach ($categories as $category) {
            $categoryMap[$category['id']] = $category;
        }
        
        // Build the tree structure
        foreach ($categories as $category) {
            if ($category['parent_id'] === null) {
                // Top-level category
                $categoryTree[] = $this->buildCategoryNode($category, $categoryMap);
            }
        }
        
        return $categoryTree;
    }
    
    /**
     * Helper function to build a category node with its children
     */
    private function buildCategoryNode($category, $categoryMap) 
    {
        $node = $category;
        $node['children'] = [];
        
        // Find children of this category
        foreach ($categoryMap as $cat) {
            if ($cat['parent_id'] === $category['id']) {
                $node['children'][] = $this->buildCategoryNode($cat, $categoryMap);
            }
        }
        
        return $node;
    }
}

// Example usage:
/*
$categoryManager = new CategoryManagerService();

// Get all categories
$categories = $categoryManager->getAllCategories();
print_r($categories);

// Create a new category
$result = $categoryManager->createCategory("New Category", "Description of new category");
print_r($result);

// Auto-categorize a skill
$skill = [
    'name' => 'Social Media Analytics Tool',
    'description' => 'Analyze social media data and generate reports',
    'tags' => ['social', 'analytics', 'reporting']
];
$categories = $categoryManager->autoCategorizeSkill($skill);
print_r($categories);
*/
?>