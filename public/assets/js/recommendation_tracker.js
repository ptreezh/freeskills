/**
 * Recommendation tracker - tracks user interactions specifically for recommendations
 */

class RecommendationTracker {
    constructor() {
        this.sessionId = this.getSessionId();
        this.initSkillInteractionTracking();
    }

    // Get or create a session ID
    getSessionId() {
        let sessionId = localStorage.getItem('recommendation_session_id');
        if (!sessionId) {
            sessionId = this.generateSessionId();
            localStorage.setItem('recommendation_session_id', sessionId);
        }
        return sessionId;
    }

    // Generate a new session ID
    generateSessionId() {
        return 'rec_sess_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    // Initialize tracking of skill interactions
    initSkillInteractionTracking() {
        // Track when user views a skill
        this.trackSkillViews();

        // Track when user interacts with recommendation elements
        this.trackRecommendationInteractions();
    }

    // Track when user views a skill page
    trackSkillViews() {
        // Check if we're on a skill page
        if (document.querySelector('[data-skill-id]')) {
            const skillElement = document.querySelector('[data-skill-id]');
            const skillId = skillElement.getAttribute('data-skill-id');
            
            // Record view after a delay to ensure the user actually viewed the content
            setTimeout(() => {
                this.recordSkillInteraction('view', skillId);
            }, 2000); // 2 seconds
        }
    }

    // Track interactions with recommendation elements
    trackRecommendationInteractions() {
        // Track clicks on recommended skills
        document.addEventListener('click', (event) => {
            const recommendedSkill = event.target.closest('[data-recommendation-skill-id]');
            if (recommendedSkill) {
                const skillId = recommendedSkill.getAttribute('data-recommendation-skill-id');
                const reason = recommendedSkill.getAttribute('data-recommendation-reason') || 'unknown';
                
                this.recordSkillInteraction('click_on_recommendation', skillId, { reason: reason });
            }
        });

        // Track when user hovers over recommended skills (potential interest)
        document.addEventListener('mouseenter', (event) => {
            const recommendedSkill = event.target.closest('[data-recommendation-skill-id]');
            if (recommendedSkill) {
                const skillId = recommendedSkill.getAttribute('data-recommendation-skill-id');
                
                this.recordSkillInteraction('hover_on_recommendation', skillId);
            }
        });
    }

    // Record a skill interaction
    recordSkillInteraction(actionType, skillId, metadata = {}) {
        const interaction = {
            session_id: this.sessionId,
            skill_id: skillId,
            action_type: actionType,
            timestamp: Date.now(),
            metadata: metadata
        };

        // Store locally
        this.storeInteraction(interaction);

        // Send to server
        this.sendInteraction(interaction);
    }

    // Store interaction locally
    storeInteraction(interaction) {
        const key = 'recommendation_interactions';
        let interactions = JSON.parse(localStorage.getItem(key) || '[]');
        interactions.push(interaction);
        localStorage.setItem(key, JSON.stringify(interactions));
    }

    // Send interaction to server
    sendInteraction(interaction) {
        // Send to personalization API
        fetch('/api/recommendations/track.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(interaction)
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                console.error('Error tracking recommendation interaction:', data.error);
            }
        })
        .catch(error => {
            console.error('Error sending recommendation interaction:', error);
        });
    }

    // Get recommendations from server
    async getRecommendations(params = {}) {
        const queryParams = new URLSearchParams(params);
        try {
            const response = await fetch(`/api/recommendations.php?${queryParams}`);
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

    // Render recommendations to a specific container
    renderRecommendations(containerId, recommendations) {
        const container = document.getElementById(containerId);
        if (!container || !recommendations || recommendations.length === 0) {
            return;
        }

        // Clear container
        container.innerHTML = '';

        // Create recommendation elements
        recommendations.forEach(rec => {
            const recElement = document.createElement('div');
            recElement.className = 'recommendation-item';
            recElement.setAttribute('data-recommendation-skill-id', rec.skill_id);
            recElement.setAttribute('data-recommendation-reason', rec.reason || 'unknown');
            
            recElement.innerHTML = `
                <h4>${rec.skill_name}</h4>
                <p>${rec.description}</p>
                <small>Recommended because: ${rec.reason}</small>
            `;
            
            container.appendChild(recElement);
        });
    }
}

// Initialize recommendation tracker when the page loads
document.addEventListener('DOMContentLoaded', () => {
    window.recommendationTracker = new RecommendationTracker();
});