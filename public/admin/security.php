<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Dashboard - FreeAgentSkills.com</title>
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
                        <a href="/admin/dashboard.php" class="nav-link">Admin</a>
                    </li>
                    <li class="nav-item">
                        <a href="/profile.php" class="nav-link">Profile</a>
                    </li>
                    <li class="nav-item">
                        <a href="/logout.php" class="nav-link">Logout</a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="main-content">
        <div class="admin-container">
            <h1>Security Dashboard</h1>
            <p>Monitor and manage security aspects of skills on FreeAgentSkills.com</p>
            
            <div class="security-overview">
                <h2>Security Overview</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3 id="total-skills">0</h3>
                        <p>Total Skills</p>
                    </div>
                    <div class="stat-card">
                        <h3 id="verified-skills">0</h3>
                        <p>Security Verified</p>
                    </div>
                    <div class="stat-card">
                        <h3 id="flagged-skills">0</h3>
                        <p>Flagged for Review</p>
                    </div>
                    <div class="stat-card">
                        <h3 id="rejected-skills">0</h3>
                        <p>Rejected Skills</p>
                    </div>
                </div>
            </div>
            
            <div class="security-actions">
                <h2>Security Actions</h2>
                <div class="actions-grid">
                    <div class="action-card">
                        <h3>Run Security Scan</h3>
                        <p>Perform comprehensive security scan on all skills</p>
                        <button id="run-full-scan" class="btn btn-primary">Run Full Scan</button>
                    </div>
                    <div class="action-card">
                        <h3>Review Flagged Skills</h3>
                        <p>Review skills that have been flagged for security issues</p>
                        <button id="review-flagged" class="btn btn-secondary">Review Skills</button>
                    </div>
                    <div class="action-card">
                        <h3>Security Reports</h3>
                        <p>View detailed security reports and analytics</p>
                        <button id="view-reports" class="btn btn-secondary">View Reports</button>
                    </div>
                    <div class="action-card">
                        <h3>Update Security Policies</h3>
                        <p>Manage security validation rules and policies</p>
                        <button id="update-policies" class="btn btn-secondary">Update Policies</button>
                    </div>
                </div>
            </div>
            
            <div class="security-details">
                <h2>Recent Security Events</h2>
                <div id="security-events">
                    <table class="security-events-table">
                        <thead>
                            <tr>
                                <th>Skill ID</th>
                                <th>Event Type</th>
                                <th>Risk Level</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="security-events-body">
                            <!-- Security events will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div id="scan-progress" class="progress-container" style="display: none;">
                <h3>Security Scan in Progress</h3>
                <div class="progress-bar">
                    <div id="progress-fill" class="progress-fill"></div>
                </div>
                <p id="progress-status">Initializing scan...</p>
            </div>
            
            <div id="security-modal" class="modal" style="display: none;">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <h2 id="modal-title">Security Details</h2>
                    <div id="modal-body">
                        <!-- Modal content will be populated dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Load security statistics on page load
        window.addEventListener('DOMContentLoaded', function() {
            loadSecurityStats();
            loadRecentEvents();
        });
        
        // Load security statistics
        async function loadSecurityStats() {
            try {
                const response = await fetch('/api/security_stats.php', {
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('total-skills').textContent = data.stats.total_skills;
                    document.getElementById('verified-skills').textContent = data.stats.verified_skills;
                    document.getElementById('flagged-skills').textContent = data.stats.flagged_skills;
                    document.getElementById('rejected-skills').textContent = data.stats.rejected_skills;
                } else {
                    console.error('Error loading security stats:', data.error.message);
                }
            } catch (error) {
                console.error('Error loading security stats:', error);
            }
        }
        
        // Load recent security events
        async function loadRecentEvents() {
            try {
                const response = await fetch('/api/security_events.php', {
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    const tbody = document.getElementById('security-events-body');
                    tbody.innerHTML = '';
                    
                    data.events.forEach(event => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${event.skill_id}</td>
                            <td>${event.event_type}</td>
                            <td><span class="risk-${event.risk_level}">${event.risk_level}</span></td>
                            <td>${new Date(event.timestamp).toLocaleString()}</td>
                            <td>${event.status}</td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="viewDetails('${event.skill_id}')">View</button>
                                <button class="btn btn-sm btn-warning" onclick="takeAction('${event.skill_id}', '${event.event_type}')">Act</button>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                } else {
                    console.error('Error loading security events:', data.error.message);
                }
            } catch (error) {
                console.error('Error loading security events:', error);
            }
        }
        
        // Event listeners for security actions
        document.getElementById('run-full-scan').addEventListener('click', runFullSecurityScan);
        document.getElementById('review-flagged').addEventListener('click', reviewFlaggedSkills);
        document.getElementById('view-reports').addEventListener('click', viewSecurityReports);
        document.getElementById('update-policies').addEventListener('click', updateSecurityPolicies);
        
        // Close modal when clicking on close button
        document.querySelector('.close').addEventListener('click', function() {
            document.getElementById('security-modal').style.display = 'none';
        });
        
        // Close modal when clicking outside of it
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('security-modal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        async function runFullSecurityScan() {
            const progressContainer = document.getElementById('scan-progress');
            const progressFill = document.getElementById('progress-fill');
            const progressStatus = document.getElementById('progress-status');
            
            progressContainer.style.display = 'block';
            progressStatus.textContent = 'Starting security scan...';
            
            try {
                const response = await fetch('/api/run_security_scan.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    },
                    body: JSON.stringify({
                        scan_type: 'full',
                        target: 'all_skills'
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    progressStatus.textContent = 'Scan completed successfully';
                    setTimeout(() => {
                        progressContainer.style.display = 'none';
                        loadSecurityStats();
                        loadRecentEvents();
                    }, 2000);
                } else {
                    progressStatus.textContent = 'Scan failed: ' + data.error.message;
                    setTimeout(() => {
                        progressContainer.style.display = 'none';
                    }, 3000);
                }
            } catch (error) {
                progressStatus.textContent = 'Scan failed: ' + error.message;
                setTimeout(() => {
                    progressContainer.style.display = 'none';
                }, 3000);
            }
        }
        
        function reviewFlaggedSkills() {
            window.location.href = '/admin/review_flagged_skills.php';
        }
        
        function viewSecurityReports() {
            window.location.href = '/admin/security_reports.php';
        }
        
        function updateSecurityPolicies() {
            window.location.href = '/admin/security_policies.php';
        }
        
        function viewDetails(skillId) {
            // Show modal with skill details
            document.getElementById('modal-title').textContent = `Security Details: ${skillId}`;
            document.getElementById('modal-body').innerHTML = `
                <div class="skill-details">
                    <h3>Security Information for ${skillId}</h3>
                    <div id="skill-security-info">
                        <p>Loading security information...</p>
                    </div>
                </div>
            `;
            
            // Load skill security info
            loadSkillSecurityInfo(skillId);
            
            document.getElementById('security-modal').style.display = 'block';
        }
        
        async function loadSkillSecurityInfo(skillId) {
            try {
                const response = await fetch(`/api/skill_security_info.php?skill_id=${skillId}`, {
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    const securityInfoDiv = document.getElementById('skill-security-info');
                    securityInfoDiv.innerHTML = `
                        <h4>Security Status: <span class="${data.info.security_status}">${data.info.security_status}</span></h4>
                        <h4>Scan Date: ${data.info.last_scan_date}</h4>
                        <h4>Issues Found: ${data.info.issues_found.length}</h4>
                        <div class="issues-list">
                            <h5>Security Issues:</h5>
                            <ul>
                                ${data.info.issues_found.map(issue => `
                                    <li>
                                        <strong>${issue.type}</strong>: ${issue.description} 
                                        <span class="severity-${issue.severity}">(${issue.severity})</span>
                                    </li>
                                `).join('')}
                            </ul>
                        </div>
                        <div class="security-actions">
                            <button class="btn btn-sm btn-danger" onclick="rejectSkill('${skillId}')">Reject Skill</button>
                            <button class="btn btn-sm btn-success" onclick="approveSkill('${skillId}')">Approve Skill</button>
                        </div>
                    `;
                } else {
                    document.getElementById('skill-security-info').innerHTML = `<p>Error loading security info: ${data.error.message}</p>`;
                }
            } catch (error) {
                document.getElementById('skill-security-info').innerHTML = `<p>Error loading security info: ${error.message}</p>`;
            }
        }
        
        async function takeAction(skillId, eventType) {
            if (eventType === 'security_issue') {
                viewDetails(skillId);
            } else {
                alert(`Taking action for ${skillId} - ${eventType}`);
            }
        }
        
        async function rejectSkill(skillId) {
            if (!confirm(`Are you sure you want to reject skill ${skillId}?`)) {
                return;
            }
            
            try {
                const response = await fetch('/api/moderate_skill.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    },
                    body: JSON.stringify({
                        skill_id: skillId,
                        action: 'reject',
                        reason: 'Security concerns'
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(`Skill ${skillId} has been rejected`);
                    document.getElementById('security-modal').style.display = 'none';
                    loadRecentEvents();
                } else {
                    alert(`Error rejecting skill: ${data.error.message}`);
                }
            } catch (error) {
                alert(`Error rejecting skill: ${error.message}`);
            }
        }
        
        async function approveSkill(skillId) {
            if (!confirm(`Are you sure you want to approve skill ${skillId}?`)) {
                return;
            }
            
            try {
                const response = await fetch('/api/moderate_skill.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    },
                    body: JSON.stringify({
                        skill_id: skillId,
                        action: 'approve',
                        reason: 'Manual approval after review'
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(`Skill ${skillId} has been approved`);
                    document.getElementById('security-modal').style.display = 'none';
                    loadRecentEvents();
                } else {
                    alert(`Error approving skill: ${data.error.message}`);
                }
            } catch (error) {
                alert(`Error approving skill: ${error.message}`);
            }
        }
    </script>
</body>
</html>