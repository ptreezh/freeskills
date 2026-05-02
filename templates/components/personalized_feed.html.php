<?php
/**
 * Personalized skill feed component
 * 
 * Usage:
 * include 'templates/components/personalized_feed.html.php';
 * 
 * Variables expected:
 * - $recommendations: Array of recommended skills
 * - $title: Title for the feed (optional)
 * - $showReason: Whether to show why each skill was recommended (optional, default true)
 */
?>

<div class="personalized-feed">
    <?php if (isset($title)): ?>
        <h3 class="feed-title"><?php echo htmlspecialchars($title); ?></h3>
    <?php endif; ?>
    
    <div class="recommendations-container">
        <?php if (!empty($recommendations)): ?>
            <?php foreach ($recommendations as $rec): ?>
                <div class="recommendation-item" data-skill-id="<?php echo htmlspecialchars($rec['skill_id']); ?>">
                    <div class="recommendation-content">
                        <h4 class="skill-name">
                            <a href="/skill/<?php echo htmlspecialchars($rec['skill_id']); ?>">
                                <?php echo htmlspecialchars($rec['skill_name']); ?>
                            </a>
                        </h4>
                        <p class="skill-description"><?php echo htmlspecialchars($rec['description']); ?></p>
                        <div class="skill-meta">
                            <span class="skill-category"><?php echo htmlspecialchars($rec['category']); ?></span>
                            <span class="relevance-score">Relevance: <?php echo round($rec['relevance_score'] * 100, 1); ?>%</span>
                        </div>
                        
                        <?php if ($showReason ?? true): ?>
                            <div class="recommendation-reason">
                                <small>Recommended because: <?php echo htmlspecialchars($rec['reason']); ?></small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="recommendation-actions">
                        <?php 
                        // Include the bookmark button component for this skill
                        $skillId = $rec['skill_id'];
                        $skillName = $rec['skill_name'];
                        $isBookmarked = false; // This would be determined based on user's bookmarks
                        include 'templates/components/bookmark_button.html.php';
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-recommendations">No personalized recommendations available. Try bookmarking some skills!</p>
        <?php endif; ?>
    </div>
</div>

<script>
// Add event tracking for recommendation clicks
document.addEventListener('DOMContentLoaded', function() {
    const recommendationItems = document.querySelectorAll('.recommendation-item');
    
    recommendationItems.forEach(item => {
        const skillId = item.getAttribute('data-skill-id');
        
        // Track clicks on recommendation items
        item.addEventListener('click', function(event) {
            // Don't track clicks on links or buttons inside the item
            if (event.target.tagName === 'A' || event.target.tagName === 'BUTTON') {
                return;
            }
            
            // Record the click interaction
            if (window.personalizationTracker) {
                window.personalizationTracker.recordInteraction('click_on_recommendation', skillId);
            }
        });
    });
});
</script>

<style>
.personalized-feed {
    margin: 20px 0;
}

.feed-title {
    margin-bottom: 15px;
    color: #333;
}

.recommendations-container {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.recommendation-item {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 15px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background-color: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    cursor: pointer;
    transition: box-shadow 0.2s ease;
}

.recommendation-item:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.recommendation-content {
    flex: 1;
}

.skill-name {
    margin: 0 0 8px 0;
    font-size: 1.2em;
}

.skill-name a {
    color: #007bff;
    text-decoration: none;
}

.skill-name a:hover {
    text-decoration: underline;
}

.skill-description {
    margin: 0 0 10px 0;
    color: #666;
}

.skill-meta {
    display: flex;
    gap: 15px;
    font-size: 0.9em;
    color: #888;
}

.recommendation-reason {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed #e0e0e0;
}

.no-recommendations {
    text-align: center;
    color: #888;
    font-style: italic;
    padding: 20px;
}

.recommendation-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: space-between;
    margin-left: 15px;
}
</style>