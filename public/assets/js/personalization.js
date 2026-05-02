/**
 * Client-side personalization logic
 * Handles tracking user interactions and updating UI based on personalization
 */

class PersonalizationTracker {
    constructor() {
        this.sessionId = this.getSessionId();
        this.initInteractionTracking();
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

    // Initialize tracking of user interactions
    initInteractionTracking() {
        // Track clicks on skills
        document.addEventListener('click', (event) => {
            const skillElement = event.target.closest('[data-skill-id]');
            if (skillElement) {
                const skillId = skillElement.getAttribute('data-skill-id');
                this.recordInteraction('click', skillId);
            }
        });

        // Track time spent on skills (simplified)
        this.trackTimeSpent();
    }

    // Record a user interaction
    recordInteraction(actionType, skillId, value = null) {
        const interaction = {
            session_id: this.sessionId,
            skill_id: skillId,
            action_type: actionType,
            action_value: value,
            timestamp: Date.now(),
            url: window.location.href
        };

        // Store locally for later sync
        this.storeLocalInteraction(interaction);

        // Optionally send immediately to server (for real-time personalization)
        this.sendInteractionToServer(interaction);
    }

    // Store interaction locally
    storeLocalInteraction(interaction) {
        const key = 'personalization_interactions';
        let interactions = JSON.parse(localStorage.getItem(key) || '[]');
        interactions.push(interaction);
        localStorage.setItem(key, JSON.stringify(interactions));
    }

    // Send interaction to server
    sendInteractionToServer(interaction) {
        // In a real implementation, we would send this to the server
        // For now, we'll just log it
        console.log('Sending interaction to server:', interaction);
        
        fetch('/api/user-behavior.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(interaction)
        })
        .catch(error => {
            console.error('Error sending interaction to server:', error);
            // If server request fails, interaction remains in local storage for later sync
        });
    }

    // Track time spent on the page
    trackTimeSpent() {
        let startTime = Date.now();
        
        // When user leaves the page, record time spent
        window.addEventListener('beforeunload', () => {
            const timeSpent = Date.now() - startTime;
            if (timeSpent > 1000) { // Only record if spent more than 1 second
                // Find the main skill on the page
                const skillElement = document.querySelector('[data-skill-id]');
                if (skillElement) {
                    const skillId = skillElement.getAttribute('data-skill-id');
                    this.recordInteraction('time_spent', skillId, timeSpent);
                }
            }
        });
    }

    // Get personalized recommendations from server
    async getRecommendations(limit = 10, type = 'homepage') {
        try {
            const response = await fetch(`/api/recommendations.php?limit=${limit}&type=${type}`);
            const data = await response.json();
            
            if (data.success) {
                return data.recommendations;
            } else {
                console.error('Error getting recommendations:', data.error);
                return [];
            }
        } catch (error) {
            console.error('Error fetching recommendations:', error);
            return [];
        }
    }

    // Apply personalization to the page
    applyPersonalization() {
        // This would be called after getting recommendations
        // to update the UI with personalized content
        console.log('Applying personalization to the page');
    }
}

// Initialize personalization tracker when the page loads
document.addEventListener('DOMContentLoaded', () => {
    window.personalizationTracker = new PersonalizationTracker();
});