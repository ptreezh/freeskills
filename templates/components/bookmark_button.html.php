<?php
/**
 * Reusable bookmark button component
 * 
 * Usage: 
 * $isBookmarked = isset($userBookmarks) && in_array($skillId, array_column($userBookmarks, 'skill_id'));
 * include 'templates/components/bookmark_button.html.php';
 * 
 * Variables expected:
 * - $skillId: The ID of the skill
 * - $isBookmarked: Whether the skill is currently bookmarked
 * - $skillName: Name of the skill (optional, for accessibility)
 */
?>

<button 
    class="bookmark-btn <?php echo $isBookmarked ? 'bookmarked' : ''; ?>" 
    data-skill-id="<?php echo htmlspecialchars($skillId); ?>"
    aria-label="<?php echo $isBookmarked ? t('remove_bookmark_for', ['skill' => $skillName ?? $skillId]) : t('bookmark_skill', ['skill' => $skillName ?? $skillId]); ?>"
    onclick="toggleBookmark(this)"
>
    <span class="bookmark-icon"><?php echo $isBookmarked ? '★' : '☆'; ?></span>
    <span class="bookmark-text"><?php echo $isBookmarked ? t('bookmarked') : t('bookmark'); ?></span>
</button>

<script>
function toggleBookmark(element) {
    const skillId = element.getAttribute('data-skill-id');
    const isCurrentlyBookmarked = element.classList.contains('bookmarked');
    
    // Optimistically update UI
    updateBookmarkUI(element, !isCurrentlyBookmarked);
    
    // Make API call
    fetch('/api/bookmark.php', {
        method: isCurrentlyBookmarked ? 'DELETE' : 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            skill_id: skillId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // UI already updated optimistically
        } else {
            // Revert UI change on error
            updateBookmarkUI(element, isCurrentlyBookmarked);
            console.error('Bookmark operation failed:', data.error);
        }
    })
    .catch(error => {
        // Revert UI change on error
        updateBookmarkUI(element, isCurrentlyBookmarked);
        console.error('Error toggling bookmark:', error);
    });
}

function updateBookmarkUI(element, isBookmarked) {
    if (isBookmarked) {
        element.classList.add('bookmarked');
        element.querySelector('.bookmark-icon').textContent = '★';
        element.querySelector('.bookmark-text').textContent = '<?php echo t('bookmarked'); ?>';
    } else {
        element.classList.remove('bookmarked');
        element.querySelector('.bookmark-icon').textContent = '☆';
        element.querySelector('.bookmark-text').textContent = '<?php echo t('bookmark'); ?>';
    }
}
</script>

<style>
.bookmark-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    background-color: white;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s ease;
}

.bookmark-btn:hover {
    border-color: #999;
    background-color: #f5f5f5;
}

.bookmark-btn.bookmarked {
    background-color: #fff8e1;
    border-color: #ffc107;
}

.bookmark-btn.bookmarked:hover {
    background-color: #ffecb3;
}
</style>