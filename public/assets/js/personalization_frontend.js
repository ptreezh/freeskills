/**
 * Frontend functionality for personalization features
 * Handles bookmarking, rating, commenting, and download tracking
 */

class PersonalizationFrontend {
    constructor() {
        this.sessionId = this.getSessionId();
        this.initEventListeners();
    }

    // Get or create a session ID
    getSessionId() {
        let sessionId = localStorage.getItem('personalization_session_id');
        if (!sessionId) {
            sessionId = this.generateSessionId();
            localStorage.setItem('personalization_session_id', sessionId);
        }
        return sessionId;
    }

    // Generate a new session ID
    generateSessionId() {
        return 'sess_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    // Initialize event listeners for personalization features
    initEventListeners() {
        // Initialize all personalization features when DOM is loaded
        document.addEventListener('DOMContentLoaded', () => {
            this.initBookmarkButtons();
            this.initRatingSystems();
            this.initDownloadTracking();
            this.initCommentForms();
        });
    }

    // Initialize bookmark buttons
    initBookmarkButtons() {
        const bookmarkButtons = document.querySelectorAll('.bookmark-btn');
        bookmarkButtons.forEach(button => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                this.toggleBookmark(button);
            });
        });
    }

    // Toggle bookmark status
    async toggleBookmark(button) {
        const skillId = button.getAttribute('data-skill-id');
        const isBookmarked = button.classList.contains('bookmarked');
        
        // Optimistically update UI
        this.updateBookmarkUI(button, !isBookmarked);
        
        try {
            const response = await fetch('/api/bookmark.php', {
                method: isBookmarked ? 'DELETE' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    skill_id: skillId
                })
            });
            
            const data = await response.json();
            
            if (!data.success) {
                // Revert UI change on error
                this.updateBookmarkUI(button, isBookmarked);
                console.error('Bookmark operation failed:', data.error);
                this.showMessage(data.error || 'Bookmark operation failed', 'error');
            } else {
                this.showMessage(isBookmarked ? 'Bookmark removed' : 'Skill bookmarked', 'success');
            }
        } catch (error) {
            // Revert UI change on error
            this.updateBookmarkUI(button, isBookmarked);
            console.error('Error toggling bookmark:', error);
            this.showMessage('Network error occurred', 'error');
        }
    }

    // Update bookmark UI
    updateBookmarkUI(button, isBookmarked) {
        if (isBookmarked) {
            button.classList.add('bookmarked');
            button.querySelector('.bookmark-icon').textContent = '★';
            button.querySelector('.bookmark-text').textContent = 'Bookmarked';
        } else {
            button.classList.remove('bookmarked');
            button.querySelector('.bookmark-icon').textContent = '☆';
            button.querySelector('.bookmark-text').textContent = 'Bookmark';
        }
    }

    // Initialize rating systems
    initRatingSystems() {
        const ratingElements = document.querySelectorAll('.rating-widget');
        ratingElements.forEach(ratingWidget => {
            this.initRatingWidget(ratingWidget);
        });
    }

    // Initialize a single rating widget
    initRatingWidget(ratingWidget) {
        const skillId = ratingWidget.getAttribute('data-skill-id');
        const ratingStars = ratingWidget.querySelectorAll('.rating-star');
        
        ratingStars.forEach(star => {
            star.addEventListener('click', () => {
                const ratingValue = parseInt(star.getAttribute('data-rating-value'));
                this.submitRating(skillId, ratingValue, ratingWidget);
            });
            
            // Add hover effects
            star.addEventListener('mouseover', () => {
                this.highlightRating(ratingWidget, ratingValue);
            });
        });
        
        // Reset highlights when mouse leaves the widget
        ratingWidget.addEventListener('mouseleave', () => {
            this.resetRatingHighlight(ratingWidget);
        });
    }

    // Highlight rating stars up to the selected value
    highlightRating(ratingWidget, ratingValue) {
        const stars = ratingWidget.querySelectorAll('.rating-star');
        stars.forEach((star, index) => {
            if (index < ratingValue) {
                star.classList.add('highlighted');
            } else {
                star.classList.remove('highlighted');
            }
        });
    }

    // Reset rating star highlights
    resetRatingHighlight(ratingWidget) {
        const stars = ratingWidget.querySelectorAll('.rating-star');
        stars.forEach(star => {
            star.classList.remove('highlighted');
        });
    }

    // Submit rating to server
    async submitRating(skillId, ratingValue, ratingWidget) {
        try {
            const response = await fetch('/api/rating.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    skill_id: skillId,
                    rating: ratingValue
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update the displayed rating
                const avgRatingDisplay = ratingWidget.querySelector('.avg-rating-display');
                if (avgRatingDisplay) {
                    avgRatingDisplay.textContent = data.average_rating;
                }
                
                const ratingCountDisplay = ratingWidget.querySelector('.rating-count-display');
                if (ratingCountDisplay) {
                    ratingCountDisplay.textContent = data.rating_count;
                }
                
                this.showMessage('Rating submitted successfully', 'success');
            } else {
                console.error('Rating submission failed:', data.error);
                this.showMessage(data.error || 'Rating submission failed', 'error');
            }
        } catch (error) {
            console.error('Error submitting rating:', error);
            this.showMessage('Network error occurred', 'error');
        }
    }

    // Initialize download tracking
    initDownloadTracking() {
        const downloadButtons = document.querySelectorAll('.btn-download');
        downloadButtons.forEach(button => {
            button.addEventListener('click', (event) => {
                const skillId = button.getAttribute('data-skill-id');
                if (skillId) {
                    this.trackDownload(skillId);
                }
            });
        });
    }

    // Track download event
    async trackDownload(skillId) {
        try {
            // Track the download event for analytics purposes
            await fetch('/api/download.php', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                },
                params: {
                    id: skillId
                }
            });
        } catch (error) {
            console.error('Error tracking download:', error);
        }
    }

    // Initialize comment forms
    initCommentForms() {
        const commentForms = document.querySelectorAll('.comment-form');
        commentForms.forEach(form => {
            this.initCommentForm(form);
        });
    }

    // Initialize a single comment form
    initCommentForm(form) {
        const submitButton = form.querySelector('#submitComment');
        const commentTextarea = form.querySelector('#commentContent');
        const charCountDisplay = form.querySelector('#charCount');
        
        if (commentTextarea && charCountDisplay) {
            // Update character count as user types
            commentTextarea.addEventListener('input', () => {
                const currentLength = commentTextarea.value.length;
                charCountDisplay.textContent = currentLength;
                
                // Change color if approaching limit
                if (currentLength > 900) {
                    charCountDisplay.style.color = 'red';
                } else if (currentLength > 800) {
                    charCountDisplay.style.color = 'orange';
                } else {
                    charCountDisplay.style.color = 'black';
                }
            });
        }
        
        if (submitButton) {
            submitButton.addEventListener('click', (event) => {
                event.preventDefault();
                this.submitComment(form);
            });
        }
    }

    // Submit comment to server
    async submitComment(form) {
        const skillId = form.querySelector('#submitComment').getAttribute('data-skill-id');
        const commentContent = form.querySelector('#commentContent').value.trim();
        
        if (!commentContent || commentContent.length < 5) {
            this.showMessage('Comment must be at least 5 characters', 'error');
            return;
        }
        
        if (commentContent.length > 1000) {
            this.showMessage('Comment must be less than 1000 characters', 'error');
            return;
        }
        
        try {
            const response = await fetch('/api/comment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    skill_id: skillId,
                    comment: commentContent
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Clear the comment form
                form.querySelector('#commentContent').value = '';
                form.querySelector('#charCount').textContent = '0';
                
                // Add the new comment to the list (optimistically)
                this.addCommentToList(skillId, data.comment);
                
                this.showMessage('Comment submitted successfully', 'success');
            } else {
                console.error('Comment submission failed:', data.error);
                this.showMessage(data.error || 'Comment submission failed', 'error');
            }
        } catch (error) {
            console.error('Error submitting comment:', error);
            this.showMessage('Network error occurred', 'error');
        }
    }

    // Add comment to the list (optimistically)
    addCommentToList(skillId, comment) {
        const commentsList = document.querySelector('#commentsList');
        if (!commentsList) return;
        
        const commentElement = document.createElement('div');
        commentElement.className = 'comment-item';
        commentElement.setAttribute('data-comment-id', comment.id);
        
        commentElement.innerHTML = `
            <div class="comment-header">
                <div class="comment-author">
                    <div class="user-avatar default-avatar">
                        ${comment.user_name.charAt(0).toUpperCase()}
                    </div>
                    <div class="author-info">
                        <span class="author-name">${comment.user_name}</span>
                        <span class="comment-date">${new Date(comment.timestamp * 1000).toLocaleDateString()}</span>
                    </div>
                </div>
            </div>
            <div class="comment-content">${comment.comment}</div>
            <div class="comment-footer">
                <button class="btn-like" data-comment-id="${comment.id}">
                    <span class="icon">👍</span>
                    <span class="count">0</span>
                </button>
            </div>
        `;
        
        // Add to the beginning of the list
        commentsList.insertBefore(commentElement, commentsList.firstChild);
        
        // Update comment count
        const commentCountElement = document.querySelector('.comments-section h2');
        if (commentCountElement) {
            const currentCount = parseInt(commentCountElement.textContent.match(/\((\d+)\)/)?.[1] || 0);
            commentCountElement.innerHTML = `Comments (${currentCount + 1})`;
        }
    }

    // Show message to user
    showMessage(message, type) {
        // Create a message element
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
            if (document.body.contains(messageEl)) {
                document.body.removeChild(messageEl);
            }
        }, 5000);
    }
}

// Initialize the personalization frontend when the page loads
document.addEventListener('DOMContentLoaded', () => {
    window.personalizationFrontend = new PersonalizationFrontend();
});

// Export for use in other modules if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = PersonalizationFrontend;
}