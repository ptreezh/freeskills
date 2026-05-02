<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FreeAgentSkills.com - Install Skills</title>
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
                        <a href="/install.php" class="nav-link active">Install Skills</a>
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
        <div class="install-container">
            <h1>Install Skills from Marketplace</h1>
            <p>Install skills with a single command using marketplace.json format.</p>
            
            <div class="install-options">
                <h2>Installation Methods</h2>
                
                <div class="install-method">
                    <h3>Upload marketplace.json file</h3>
                    <form id="upload-form" class="install-form">
                        <div class="form-group">
                            <label for="marketplace-file">Select marketplace.json file:</label>
                            <input type="file" id="marketplace-file" name="marketplace_json" accept=".json" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Install Skills</button>
                    </form>
                </div>
                
                <div class="install-method">
                    <h3>Enter marketplace.json URL</h3>
                    <form id="url-form" class="install-form">
                        <div class="form-group">
                            <label for="marketplace-url">Marketplace.json URL:</label>
                            <input type="url" id="marketplace-url" name="marketplace_url" placeholder="https://example.com/marketplace.json" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Install Skills</button>
                    </form>
                </div>
                
                <div class="install-method">
                    <h3>Paste marketplace.json content</h3>
                    <form id="content-form" class="install-form">
                        <div class="form-group">
                            <label for="marketplace-content">Marketplace.json content:</label>
                            <textarea id="marketplace-content" name="marketplace_content" rows="10" cols="50" placeholder='Paste your marketplace.json content here...' required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Install Skills</button>
                    </form>
                </div>
            </div>
            
            <div id="install-progress" class="progress-container" style="display: none;">
                <h3>Installation Progress</h3>
                <div class="progress-bar">
                    <div id="progress-fill" class="progress-fill"></div>
                </div>
                <p id="progress-status">Initializing...</p>
            </div>
            
            <div id="install-results" class="install-results">
                <!-- Results will be populated here -->
            </div>
        </div>
    </main>

    <script>
        // Handle file upload form
        document.getElementById('upload-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const fileInput = document.getElementById('marketplace-file');
            const file = fileInput.files[0];
            
            if (!file) {
                alert('Please select a marketplace.json file');
                return;
            }
            
            const formData = new FormData();
            formData.append('file', file);
            
            await performInstallation('upload', formData);
        });

        // Handle URL form
        document.getElementById('url-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const url = document.getElementById('marketplace-url').value;
            
            if (!url) {
                alert('Please enter a marketplace.json URL');
                return;
            }
            
            await performInstallation('url', { marketplace_json_path: url });
        });

        // Handle content form
        document.getElementById('content-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const content = document.getElementById('marketplace-content').value;
            
            if (!content) {
                alert('Please paste marketplace.json content');
                return;
            }
            
            // Create a temporary file from the content
            try {
                const blob = new Blob([content], { type: 'application/json' });
                const file = new File([blob], 'marketplace.json', { type: 'application/json' });
                
                const formData = new FormData();
                formData.append('file', file);
                
                await performInstallation('content', formData);
            } catch (error) {
                document.getElementById('install-results').innerHTML = 
                    `<p class="error">Error creating temporary file: ${error.message}</p>`;
            }
        });

        async function performInstallation(method, data) {
            const progressContainer = document.getElementById('install-progress');
            const resultsContainer = document.getElementById('install-results');
            
            // Show progress container
            progressContainer.style.display = 'block';
            resultsContainer.innerHTML = '';
            
            try {
                let response;
                
                if (method === 'upload' || method === 'content') {
                    // For file uploads, we need to send form data
                    response = await fetch('/api/install.php', {
                        method: 'POST',
                        body: data
                    });
                } else {
                    // For URL, send JSON
                    response = await fetch('/api/install.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    });
                }
                
                const result = await response.json();
                
                // Hide progress container
                progressContainer.style.display = 'none';
                
                if (result.success) {
                    displaySuccess(result);
                } else {
                    displayError(result.error);
                }
            } catch (error) {
                // Hide progress container
                progressContainer.style.display = 'none';
                
                displayError({ message: error.message });
            }
        }

        function displaySuccess(result) {
            const resultsContainer = document.getElementById('install-results');
            
            let html = `<div class="success-message"><h3>✅ Installation Successful!</h3>`;
            html += `<p>Total skills processed: ${result.total_processed}</p>`;
            html += `<p>Successful installations: ${result.successful_installs}</p>`;
            html += `<p>Execution time: ${result.execution_time_ms} ms</p>`;
            
            if (result.results && result.results.length > 0) {
                html += '<h4>Detailed Results:</h4><ul>';
                result.results.forEach(res => {
                    if (res.success) {
                        html += `<li class="success">✅ ${res.skill_id}: ${res.message}</li>`;
                    } else {
                        html += `<li class="error">❌ ${res.skill_id}: ${res.error.message}</li>`;
                    }
                });
                html += '</ul>';
            }
            
            html += '</div>';
            resultsContainer.innerHTML = html;
        }

        function displayError(error) {
            const resultsContainer = document.getElementById('install-results');
            resultsContainer.innerHTML = `<div class="error-message"><h3>❌ Installation Failed</h3><p>${error.message}</p></div>`;
        }
    </script>
</body>
</html>