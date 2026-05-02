<?php
/**
 * Personalized homepage template
 * 
 * This template displays a personalized experience based on user behavior and preferences
 */

// Include necessary components and services
require_once __DIR__ . '/../../includes/services/personalization_service.php';
require_once __DIR__ . '/../../includes/i18n.php'; // For internationalization

// Initialize the personalization service
$personalizationService = new PersonalizationService();

// Get user ID (from session or cookie)
$userId = $_SESSION['user_id'] ?? $_COOKIE['session_id'] ?? null;

if (!$userId) {
    // Generate an anonymous session ID if none exists
    $userId = $_COOKIE['session_id'] ?? uniqid('anon_', true);
    setcookie('session_id', $userId, time() + (86400 * 30), "/"); // 30 days
}

// Get personalized recommendations
$recommendations = $personalizationService->getRecommendations($userId, 10, 'hybrid');

// Get user's recent bookmarks (if any)
$userBookmarks = $personalizationService->getUserBookmarks($userId);

// Get user's recent behavior (if any)
$userBehavior = $personalizationService->getUserBehavior($userId);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('personalized_homepage_title'); ?></title>
    
    <!-- Include necessary CSS -->
    <link rel="stylesheet" href="/assets/css/style.css">
    
    <!-- Include personalization tracking script -->
    <script src="/assets/js/personalization.js"></script>
    <script src="/assets/js/recommendation_tracker.js"></script>
</head>
<body>
    <!-- Include header -->
    <?php include 'templates/layout.html.php'; ?>
    
    <main class="personalized-home">
        <div class="container">
            <section class="welcome-section">
                <h1><?php echo t('welcome_to_personalized_experience'); ?></h1>
                <p><?php echo t('personalized_homepage_description'); ?></p>
            </section>
            
            <!-- Show data merge consent if applicable -->
            <?php 
            // This would check if the user has both anonymous and authenticated data
            // For now, we'll just include the component which will handle the logic
            $hasAnonymousData = false; // This would be determined by checking for anonymous session data
            $dataSummary = null; // This would contain the summary of anonymous data
            include 'templates/components/data_merge_consent.html.php'; 
            ?>
            
            <!-- User's recent activity -->
            <?php if (!empty($userBehavior)): ?>
                <section class="recent-activity">
                    <h2><?php echo t('your_recent_activity'); ?></h2>
                    <div class="activity-list">
                        <?php foreach (array_slice($userBehavior, 0, 5) as $activity): ?>
                            <div class="activity-item">
                                <span class="action-type"><?php echo htmlspecialchars($activity['action_type']); ?></span>
                                <span class="skill-id"><?php echo htmlspecialchars($activity['skill_id']); ?></span>
                                <span class="timestamp"><?php echo date('M j, Y', $activity['timestamp']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            
            <!-- Personalized recommendations -->
            <section class="recommendations-section">
                <h2><?php echo t('recommended_for_you'); ?></h2>
                
                <?php if (!empty($recommendations['recommendations'])): ?>
                    <!-- Use the carousel component for recommendations -->
                    <?php 
                    $carouselRecommendations = $recommendations['recommendations'];
                    $carouselTitle = t('skills_we_think_you_like');
                    $carouselId = 'homepage-recommendations';
                    include 'templates/components/recommendation_carousel.html.php'; 
                    ?>
                    
                    <!-- Also show as a feed below the carousel -->
                    <?php 
                    $feedRecommendations = $recommendations['recommendations'];
                    $feedTitle = t('more_recommendations');
                    $showReason = true;
                    include 'templates/components/personalized_feed.html.php'; 
                    ?>
                <?php else: ?>
                    <p><?php echo t('no_recommendations_yet'); ?></p>
                    <p><?php echo t('try_bookmarking_some_skills'); ?></p>
                <?php endif; ?>
            </section>
            
            <!-- User's bookmarks -->
            <?php if (!empty($userBookmarks)): ?>
                <section class="bookmarks-section">
                    <h2><?php echo t('your_bookmarks'); ?></h2>
                    <?php 
                    $bookmarksRecommendations = array_map(function($bookmark) {
                        return [
                            'skill_id' => $bookmark['skill_id'],
                            'skill_name' => 'Bookmarked Skill: ' . $bookmark['skill_id'],
                            'description' => 'Description for skill ' . $bookmark['skill_id'],
                            'category' => 'bookmarked',
                            'relevance_score' => 1.0,
                            'reason' => 'You bookmarked this skill'
                        ];
                    }, $userBookmarks);
                    
                    $feedRecommendations = $bookmarksRecommendations;
                    $feedTitle = '';
                    $showReason = false;
                    include 'templates/components/personalized_feed.html.php'; 
                    ?>
                </section>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Include footer -->
    <?php include 'templates/footer.html.php'; ?>
    
    <script>
        // Initialize personalization components when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Apply any personalization to the page
            if (window.personalizationTracker) {
                window.personalizationTracker.applyPersonalization();
            }
            
            // Get and display recommendations if needed
            if (window.recommendationTracker) {
                // Update the recommendation display if needed
            }
        });
    </script>
</body>
</html>