<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FreeAgentSkills.com - Search</title>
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
                        <a href="/search.php" class="nav-link active">Search</a>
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
        <div class="search-container">
            <h1>Find AI Skills</h1>
            <p>Search for skills using natural language. Our semantic search understands what you're looking for.</p>
            
            <form id="search-form" class="search-form">
                <div class="search-input-group">
                    <input 
                        type="text" 
                        id="search-query" 
                        name="query" 
                        placeholder="Describe what you're looking for (e.g. 'analyze social media data and generate reports')" 
                        required
                    >
                    <button type="submit" class="search-button">Search</button>
                </div>
                
                <div class="search-options">
                    <label>
                        <input type="checkbox" id="use-semantic" name="use_semantic" checked> 
                        Use semantic search (understands meaning)
                    </label>
                    <label>
                        <input type="number" id="result-limit" name="limit" min="1" max="50" value="10"> 
                        Max results: <span id="limit-value">10</span>
                    </label>
                </div>
            </form>
            
            <div id="search-results" class="search-results">
                <!-- Results will be populated here -->
            </div>
        </div>
    </main>

    <script>
        document.getElementById('result-limit').addEventListener('input', function() {
            document.getElementById('limit-value').textContent = this.value;
        });

        document.getElementById('search-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const query = document.getElementById('search-query').value;
            const useSemantic = document.getElementById('use-semantic').checked;
            const limit = document.getElementById('result-limit').value;
            
            const resultsDiv = document.getElementById('search-results');
            resultsDiv.innerHTML = '<p>Searching...</p>';
            
            try {
                const response = await fetch('/api/semantic_search.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        query: query,
                        limit: parseInt(limit),
                        use_reasoning: useSemantic
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    let html = `<h2>Search Results (${data.total_results})</h2>`;
                    
                    if (data.results.length > 0) {
                        html += '<div class="skills-grid">';
                        
                        data.results.forEach(skill => {
                            html += `
                            <div class="skill-card">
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
                                ${data.semantic_match ? 
                                    `<div class="search-type">Semantic match: ${(skill.similarity_score || 0.95 * 100).toFixed(1)}%</div>` : 
                                    ''}
                            </div>
                            `;
                        });
                        
                        html += '</div>';
                    } else {
                        html += '<p>No skills found matching your query.</p>';
                    }
                    
                    resultsDiv.innerHTML = html;
                } else {
                    resultsDiv.innerHTML = `<p>Error: ${data.error?.message || 'Unknown error'}</p>`;
                }
            } catch (error) {
                resultsDiv.innerHTML = `<p>Error performing search: ${error.message}</p>`;
            }
        });
    </script>
</body>
</html>