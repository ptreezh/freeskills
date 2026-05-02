<?php
/**
 * User consent UI for data merge
 * 
 * Usage:
 * include 'templates/components/data_merge_consent.html.php';
 * 
 * Variables expected:
 * - $hasAnonymousData: Whether there's anonymous data to merge
 * - $dataSummary: Summary of anonymous data (if $hasAnonymousData is true)
 */
?>

<?php if ($hasAnonymousData && $dataSummary): ?>
<div id="data-merge-consent" class="data-merge-consent">
    <div class="consent-modal">
        <h3><?php echo t('merge_anonymous_data_title'); ?></h3>
        <p><?php echo t('merge_anonymous_data_description'); ?></p>
        
        <div class="data-summary">
            <h4><?php echo t('your_anonymous_data'); ?></h4>
            <ul>
                <li><?php echo t('bookmarks_count', ['count' => $dataSummary['bookmarks_count']]); ?></li>
                <li><?php echo t('likes_count', ['count' => $dataSummary['likes_count']]); ?></li>
                <li><?php echo t('viewed_skills_count', ['count' => $dataSummary['viewed_skills_count']]); ?></li>
                <li><?php echo t('last_activity', ['date' => date('Y-m-d H:i:s', $dataSummary['last_activity'])]); ?></li>
            </ul>
        </div>
        
        <div class="consent-actions">
            <button id="merge-accept" class="btn btn-primary" onclick="confirmMerge()">
                <?php echo t('yes_merge_data'); ?>
            </button>
            <button id="merge-decline" class="btn btn-secondary" onclick="declineMerge()">
                <?php echo t('no_keep_separate'); ?>
            </button>
        </div>
    </div>
</div>

<script>
function confirmMerge() {
    fetch('/api/data_merge.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            anonymous_session_id: '<?php echo $dataSummary['session_id']; ?>',
            consent: true
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('data-merge-consent').style.display = 'none';
            // Optionally show a success message
            showMessage('<?php echo t('data_merged_successfully'); ?>', 'success');
        } else {
            console.error('Error merging data:', data.error);
            showMessage('<?php echo t('error_merging_data'); ?>: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error merging data:', error);
        showMessage('<?php echo t('error_merging_data'); ?>', 'error');
    });
}

function declineMerge() {
    fetch('/api/data_merge.php', {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            anonymous_session_id: '<?php echo $dataSummary['session_id']; ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('data-merge-consent').style.display = 'none';
            // Optionally show a message
            showMessage('<?php echo t('data_merge_declined'); ?>', 'info');
        } else {
            console.error('Error declining merge:', data.error);
            showMessage('<?php echo t('error_declining_merge'); ?>: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error declining merge:', error);
        showMessage('<?php echo t('error_declining_merge'); ?>', 'error');
    });
}

function showMessage(message, type) {
    // Create a simple message element
    const messageEl = document.createElement('div');
    messageEl.className = `message message-${type}`;
    messageEl.textContent = message;
    messageEl.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 10px 15px;
        border-radius: 4px;
        color: white;
        z-index: 10000;
        ${type === 'success' ? 'background-color: #28a745;' : 
          type === 'error' ? 'background-color: #dc3545;' : 
          'background-color: #17a2b8;'}
    `;
    
    document.body.appendChild(messageEl);
    
    // Remove message after 5 seconds
    setTimeout(() => {
        document.body.removeChild(messageEl);
    }, 5000);
}
</script>

<style>
.data-merge-consent {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.consent-modal {
    background-color: white;
    padding: 20px;
    border-radius: 8px;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.data-summary ul {
    list-style-type: none;
    padding: 0;
}

.data-summary li {
    padding: 5px 0;
    border-bottom: 1px solid #eee;
}

.consent-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.btn-primary {
    background-color: #007bff;
    color: white;
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
}
</style>

<?php endif; ?>