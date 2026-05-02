<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Skill Updates - FreeAgentSkills.com</title>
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
                        <a href="/upload.php" class="nav-link">Upload</a>
                    </li>
                    <li class="nav-item">
                        <a href="/updates.php" class="nav-link active">Updates</a>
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
        <div class="updates-container">
            <h1>Secure Skill Updates</h1>
            <p>All skill updates undergo rigorous security verification before deployment to protect you from vulnerabilities.</p>
            
            <div class="update-controls">
                <h2>Check for Updates</h2>
                <button id="check-updates-btn" class="btn btn-primary">Check for Skill Updates</button>
                
                <div id="update-results" class="update-results">
                    <!-- Update results will be displayed here -->
                </div>
            </div>
            
            <div class="update-history">
                <h2>Update History</h2>
                <div id="history-list">
                    <!-- Update history will be loaded here -->
                </div>
            </div>
            
            <div class="security-status">
                <h2>Security Status</h2>
                <div id="security-stats">
                    <!-- Security stats will be loaded here -->
                </div>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('check-updates-btn').addEventListener('click', checkForUpdates);
        
        async function checkForUpdates() {
            const resultsDiv = document.getElementById('update-results');
            resultsDiv.innerHTML = '<p>Checking for updates...</p>';
            
            try {
                const response = await fetch('/api/check_updates.php', {
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    displayUpdateResults(data.updates);
                } else {
                    resultsDiv.innerHTML = `<p class="error">Error checking for updates: ${data.error.message}</p>`;
                }
            } catch (error) {
                resultsDiv.innerHTML = `<p class="error">Error checking for updates: ${error.message}</p>`;
            }
        }
        
        function displayUpdateResults(updates) {
            const resultsDiv = document.getElementById('update-results');
            
            if (updates.length === 0) {
                resultsDiv.innerHTML = '<p>No updates available.</p>';
                return;
            }
            
            let html = '<h3>Available Updates</h3><ul>';
            
            updates.forEach(update => {
                html += `
                <li class="update-item">
                    <div class="update-info">
                        <h4>${update.skill_name} v${update.current_version} → v${update.new_version}</h4>
                        <p>${update.skill_description}</p>
                        <div class="update-meta">
                            <span>Security Status: ${update.security_status}</span>
                            <span>Release Date: ${update.release_date}</span>
                        </div>
                    </div>
                    <button class="btn btn-secondary" onclick="applyUpdate('${update.skill_id}', '${update.new_version}', '${update.download_url}')">
                        Apply Update
                    </button>
                </li>
                `;
            });
            
            html += '</ul>';
            resultsDiv.innerHTML = html;
        }
        
        async function applyUpdate(skillId, newVersion, downloadUrl) {
            if (!confirm(`Apply update for skill "${skillId}" to version ${newVersion}? This will run security checks before installation.`)) {
                return;
            }
            
            try {
                const response = await fetch('/api/update_skill.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    },
                    body: JSON.stringify({
                        skill_id: skillId,
                        new_version: newVersion,
                        update_source: downloadUrl
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(`Update for ${skillId} initiated successfully. Transaction ID: ${data.transaction_id}`);
                    
                    // Refresh update results
                    checkForUpdates();
                } else {
                    alert(`Update failed: ${data.error.message}`);
                }
            } catch (error) {
                alert(`Error applying update: ${error.message}`);
            }
        }
        
        // Load update history on page load
        window.addEventListener('DOMContentLoaded', function() {
            loadUpdateHistory();
            loadSecurityStats();
        });
        
        async function loadUpdateHistory() {
            const historyDiv = document.getElementById('history-list');
            historyDiv.innerHTML = '<p>Loading update history...</p>';
            
            try {
                const response = await fetch('/api/update_history.php', {
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    displayUpdateHistory(data.history);
                } else {
                    historyDiv.innerHTML = `<p class="error">Error loading history: ${data.error.message}</p>`;
                }
            } catch (error) {
                historyDiv.innerHTML = `<p class="error">Error loading history: ${error.message}</p>`;
            }
        }
        
        function displayUpdateHistory(history) {
            const historyDiv = document.getElementById('history-list');
            
            if (history.length === 0) {
                historyDiv.innerHTML = '<p>No update history available.</p>';
                return;
            }
            
            let html = '<table class="update-history-table"><thead><tr><th>Skill</th><th>From Version</th><th>To Version</th><th>Date</th><th>Status</th><th>Security Status</th></tr></thead><tbody>';
            
            history.forEach(record => {
                html += `
                <tr>
                    <td>${record.skill_name || record.skill_id}</td>
                    <td>${record.version_from}</td>
                    <td>${record.version_to}</td>
                    <td>${new Date(record.completed_at || record.initiated_at).toLocaleDateString()}</td>
                    <td>${record.deployment_status}</td>
                    <td>${record.security_status}</td>
                </tr>
                `;
            });
            
            html += '</tbody></table>';
            historyDiv.innerHTML = html;
        }
        
        async function loadSecurityStats() {
            const statsDiv = document.getElementById('security-stats');
            statsDiv.innerHTML = '<p>Loading security statistics...</p>';
            
            try {
                const response = await fetch('/api/security_stats.php', {
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    displaySecurityStats(data.stats);
                } else {
                    statsDiv.innerHTML = `<p class="error">Error loading security stats: ${data.error.message}</p>`;
                }
            } catch (error) {
                statsDiv.innerHTML = `<p class="error">Error loading security stats: ${error.message}</p>`;
            }
        }
        
        function displaySecurityStats(stats) {
            const statsDiv = document.getElementById('security-stats');
            
            statsDiv.innerHTML = `
                <div class="security-stats-grid">
                    <div class="stat-card">
                        <h3>${stats.total_updates}</h3>
                        <p>Total Updates</p>
                    </div>
                    <div class="stat-card">
                        <h3>${stats.verified_updates}</h3>
                        <p>Verified Updates</p>
                    </div>
                    <div class="stat-card">
                        <h3>${stats.rejected_updates}</h3>
                        <p>Rejected Updates</p>
                    </div>
                    <div class="stat-card">
                        <h3>${stats.successful_deployments}</h3>
                        <p>Successful Deployments</p>
                    </div>
                    <div class="stat-card">
                        <h3>${stats.failed_deployments}</h3>
                        <p>Failed Deployments</p>
                    </div>
                </div>
                <p><strong>Security Verification:</strong> All updates undergo comprehensive security scanning before deployment to prevent vulnerabilities.</p>
            `;
        }
    </script>
</body>
</html>