// FreeAgentSkills.com - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initLanguageSwitcher();
    initSkillInteractions();
    initSearchForm();
    initUploadForm();
});

// Language Switcher
function initLanguageSwitcher() {
    const languageSelect = document.getElementById('languageSelect');
    if (languageSelect) {
        languageSelect.addEventListener('change', function() {
            const selectedLang = this.value;
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('lang', selectedLang);
            window.location.href = currentUrl.toString();
        });
    }
}

// Skill Interactions (Like, Favorite, Share)
function initSkillInteractions() {
    // Like buttons
    document.querySelectorAll('.like-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const skillId = this.dataset.skillId;
            toggleLike(skillId, this);
        });
    });
    
    // Favorite buttons
    document.querySelectorAll('.favorite-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const skillId = this.dataset.skillId;
            toggleFavorite(skillId, this);
        });
    });
    
    // Share buttons
    document.querySelectorAll('.share-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            shareSkill();
        });
    });
}

async function toggleLike(skillId, button) {
    try {
        const response = await fetch('api/rating.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                skill_id: skillId,
                action: 'like'
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            const likeCount = result.count;
            button.setAttribute('data-count', likeCount);
            
            if (button.classList.contains('liked')) {
                button.classList.remove('liked');
                button.innerHTML = `♡ Like (${likeCount})`;
            } else {
                button.classList.add('liked');
                button.innerHTML = `❤️ Liked (${likeCount})`;
            }
        }
    } catch (error) {
        console.error('Error toggling like:', error);
        showAlert('error', 'Operation failed. Please try again.');
    }
}

async function toggleFavorite(skillId, button) {
    try {
        const response = await fetch('api/rating.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                skill_id: skillId,
                action: 'favorite'
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            if (result.is_favorite) {
                button.classList.add('favorited');
                button.innerHTML = '⭐ Favorited';
            } else {
                button.classList.remove('favorited');
                button.innerHTML = '☆ Favorite';
            }
        }
    } catch (error) {
        console.error('Error toggling favorite:', error);
        showAlert('error', 'Operation failed. Please try again.');
    }
}

function shareSkill() {
    const currentUrl = window.location.href;
    
    if (navigator.share) {
        navigator.share({
            title: document.title,
            url: currentUrl
        }).catch(console.error);
    } else {
        // Fallback: copy to clipboard
        navigator.clipboard.writeText(currentUrl)
            .then(() => {
                showAlert('success', 'Link copied to clipboard!');
            })
            .catch(err => {
                console.error('Failed to copy:', err);
                showAlert('error', 'Failed to copy link');
            });
    }
}

// Search Form
function initSearchForm() {
    const searchForm = document.querySelector('.search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const searchInput = this.querySelector('input[type="text"]');
            if (!searchInput.value.trim()) {
                e.preventDefault();
                showAlert('error', 'Please enter search keywords');
            }
        });
    }
}

// Upload Form
function initUploadForm() {
    const uploadForm = document.getElementById('uploadForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const resultDiv = document.getElementById('uploadResult');
            
            // Show loading state
            resultDiv.innerHTML = '<div class="alert alert-info">Uploading and validating skill...</div>';
            
            fetch('api/upload_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = `
                        <div class="alert alert-success">
                            <h4>Upload Successful!</h4>
                            <p>Skill ID: ${data.skill_id}</p>
                            <p>${data.message}</p>
                            ${data.security_issues && data.security_issues.length > 0 ? 
                                `<p>Security scan found issues: ${data.security_issues.join(', ')}</p>` : ''}
                        </div>
                    `;
                    uploadForm.reset();
                } else {
                    resultDiv.innerHTML = `
                        <div class="alert alert-danger">
                            <h4>Upload Failed</h4>
                            <p>${data.error}</p>
                            ${data.details ? `<p>Details: ${JSON.stringify(data.details)}</p>` : ''}
                        </div>
                    `;
                }
            })
            .catch(error => {
                resultDiv.innerHTML = `<div class="alert alert-danger"><p>Upload error: ${error.message}</p></div>`;
            });
        });
    }
}

// Alert System
function showAlert(type, message) {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.alert');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create new alert
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 5px;
        z-index: 10000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
    `;
    alert.innerHTML = message;
    
    document.body.appendChild(alert);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        alert.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => alert.remove(), 300);
    }, 5000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Rating System
function submitRating(skillId, rating) {
    fetch('api/rating.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            skill_id: skillId,
            action: 'rate',
            rating: rating
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Rating successful!');
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error submitting rating:', error);
        showAlert('error', 'Operation failed. Please try again.');
    });
}

// Star Rating Interaction
document.querySelectorAll('.star-rating .star').forEach(star => {
    star.addEventListener('click', function() {
        const rating = this.dataset.rating;
        const skillId = this.dataset.skillId;
        submitRating(skillId, rating);
    });
    
    star.addEventListener('mouseenter', function() {
        const rating = this.dataset.rating;
        highlightStars(rating);
    });
});

document.querySelectorAll('.star-rating').forEach(container => {
    container.addEventListener('mouseleave', function() {
        const currentRating = this.dataset.currentRating || 0;
        highlightStars(currentRating, container);
    });
});

function highlightStars(rating, container = null) {
    const targetContainer = container || document.querySelector('.star-rating');
    const stars = targetContainer.querySelectorAll('.star');
    
    stars.forEach(star => {
        const starRating = parseInt(star.dataset.rating);
        if (starRating <= rating) {
            star.classList.add('filled');
        } else {
            star.classList.remove('filled');
        }
    });
}