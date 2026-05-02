<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Context-Aware Skill Suggestions - FreeAgentSkills.com</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="/" class="nav-logo">FreeAgentSkills</a>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="/" class="nav-link">Home</a>
                    </li>
                    <li class="nav-item">
                        <a href="/browse.php" class="nav-link">Browse</a>
                    </li>
                    <li class="nav-item">
                        <a href="/search.php" class="nav-link">Search</a>
                    </li>
                    <li class="nav-item">
                        <a href="/context-suggestions.php" class="nav-link active">Context Suggestions</a>
                    </li>
                    <li class="nav-item">
                        <a href="/upload.php" class="nav-link">Upload</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a href="/profile.php" class="nav-link">Profile</a>
                        </li>
                        <li class="nav-item">
                            <a href="/logout.php" class="nav-link">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a href="/login.php" class="nav-link">Login</a>
                        </li>
                        <li class="nav-item">
                            <a href="/register.php" class="nav-link">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>

    <main class="main-content">
        <div class="context-suggestions-container">
            <h1>Context-Aware Skill Suggestions</h1>
            <p>Our AI analyzes your conversation to suggest relevant skills automatically.</p>
            
            <div class="context-input-section">
                <h2>Analyze Conversation Context</h2>
                <form id="context-analysis-form">
                    <div class="form-group">
                        <label for="conversation-history">Conversation History:</label>
                        <textarea 
                            id="conversation-history" 
                            name="conversation_history" 
                            rows="10" 
                            cols="50" 
                            placeholder="Enter conversation history in JSON format or plain text..."
                            required
                        ></textarea>
                        <small>Enter your conversation history. You can provide it as plain text or in JSON format with speaker and message fields.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="suggestion-limit">Number of Suggestions:</label>
                        <input 
                            type="number" 
                            id="suggestion-limit" 
                            name="limit" 
                            min="1" 
                            max="10" 
                            value="5"
                        >
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Analyze Context & Get Suggestions</button>
                </form>
            </div>
            
            <div id="analysis-results" class="analysis-results" style="display: none;">
                <h2>Analysis Results</h2>
                <div id="topics-section" class="analysis-section">
                    <h3>Identified Topics</h3>
                    <div id="topics-list"></div>
                </div>
                
                <div id="intents-section" class="analysis-section">
                    <h3>Detected Intents</h3>
                    <div id="intents-list"></div>
                </div>
                
                <div id="suggestions-section" class="analysis-section">
                    <h3>Recommended Skills</h3>
                    <div id="suggestions-list"></div>
                </div>
            </div>
            
            <div id="loading-indicator" class="loading-indicator" style="display: none;">
                <p>Analyzing conversation context and finding relevant skills...</p>
            </div>
            
            <div id="error-message" class="error-message" style="display: none;"></div>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-content">
            <p>&copy; 2026 FreeAgentSkills.com. All rights reserved.</p>
            <ul class="footer-links">
                <li><a href="/about.php">About Us</a></li>
                <li><a href="/contact.php">Contact</a></li>
                <li><a href="/privacy.php">Privacy Policy</a></li>
                <li><a href="/terms.php">Terms of Service</a></li>
            </ul>
        </div>
    </footer>

    <script>
        document.getElementById('context-analysis-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const conversationHistory = document.getElementById('conversation-history').value;
            const limit = document.getElementById('suggestion-limit').value;
            
            // Show loading indicator
            document.getElementById('loading-indicator').style.display = 'block';
            document.getElementById('analysis-results').style.display = 'none';
            document.getElementById('error-message').style.display = 'none';
            
            try {
                const response = await fetch('/api/context_suggestions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token') // Assuming token-based auth
                    },
                    body: JSON.stringify({
                        conversation_history: conversationHistory,
                        limit: parseInt(limit)
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    displayAnalysisResults(data);
                } else {
                    showError(data.error.message);
                }
            } catch (error) {
                showError('Error analyzing conversation: ' + error.message);
            } finally {
                document.getElementById('loading-indicator').style.display = 'none';
            }
        });
        
        function displayAnalysisResults(data) {
            // Display topics
            const topicsList = document.getElementById('topics-list');
            topicsList.innerHTML = '';
            
            if (data.analysis.topics && data.analysis.topics.length > 0) {
                data.analysis.topics.forEach(topic => {
                    const topicElement = document.createElement('div');
                    topicElement.className = 'topic-item';
                    topicElement.innerHTML = `
                        <span class="topic-name">${topic.name}</span>
                        <span class="relevance-score">(${(topic.relevance_score * 100).toFixed(1)}% relevance)</span>
                    `;
                    topicsList.appendChild(topicElement);
                });
            } else {
                topicsList.innerHTML = '<p>No specific topics identified in the conversation.</p>';
            }
            
            // Display intents
            const intentsList = document.getElementById('intents-list');
            intentsList.innerHTML = '';
            
            if (data.analysis.intents && data.analysis.intents.length > 0) {
                data.analysis.intents.forEach(intent => {
                    const intentElement = document.createElement('div');
                    intentElement.className = 'intent-item';
                    intentElement.innerHTML = `
                        <span class="intent-name">${intent.name}</span>
                        <span class="confidence-score">(${(intent.confidence * 100).toFixed(1)}% confidence)</span>
                    `;
                    intentsList.appendChild(intentElement);
                });
            } else {
                intentsList.innerHTML = '<p>No specific intents identified in the conversation.</p>';
            }
            
            // Display skill suggestions
            const suggestionsList = document.getElementById('suggestions-list');
            suggestionsList.innerHTML = '';
            
            if (data.suggestions && data.suggestions.length > 0) {
                const suggestionsGrid = document.createElement('div');
                suggestionsGrid.className = 'skills-grid';
                
                data.suggestions.forEach(skill => {
                    const skillCard = document.createElement('div');
                    skillCard.className = 'skill-card';
                    skillCard.innerHTML = `
                        <h3>${skill.name}</h3>
                        <p>${skill.description}</p>
                        <div class="skill-meta">
                            <span class="skill-author">By: ${skill.author}</span>
                            <span class="skill-rating">Rating: ${skill.rating}/5</span>
                            <span class="skill-downloads">${skill.downloads} downloads</span>
                        </div>
                        <div class="skill-tags">
                            ${skill.tags.map(tag => `<span class="tag">${tag}</span>`).join('')}
                        </div>
                        <div class="skill-categories">
                            ${skill.categories.map(cat => `<span class="category">${cat}</span>`).join('')}
                        </div>
                        <div class="suggestion-reason">
                            Suggested because: ${skill.suggestion_reason || 'Matches conversation context'}
                        </div>
                        <button class="btn btn-secondary install-skill-btn" data-skill-id="${skill.id}">
                            Install Skill
                        </button>
                    `;
                    suggestionsGrid.appendChild(skillCard);
                });
                
                suggestionsList.appendChild(suggestionsGrid);
                
                // Add event listeners to install buttons
                document.querySelectorAll('.install-skill-btn').forEach(button => {
                    button.addEventListener('click', function() {
                        const skillId = this.getAttribute('data-skill-id');
                        installSkill(skillId);
                    });
                });
            } else {
                suggestionsList.innerHTML = '<p>No relevant skills found for this conversation context.</p>';
            }
            
            // Show the results section
            document.getElementById('analysis-results').style.display = 'block';
        }
        
        function showError(message) {
            const errorDiv = document.getElementById('error-message');
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
        }
        
        async function installSkill(skillId) {
            // Show a confirmation dialog
            if (!confirm(`Are you sure you want to install the skill "${skillId}"?`)) {
                return;
            }
            
            try {
                const response = await fetch('/api/install.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    },
                    body: JSON.stringify({
                        skill_id: skillId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert(`Skill "${skillId}" installed successfully!`);
                } else {
                    alert(`Failed to install skill: ${result.error.message}`);
                }
            } catch (error) {
                alert('Error installing skill: ' + error.message);
            }
        }
    </script>
</body>
</html>