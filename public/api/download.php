<?php
// FreeAgentSkills.com - Skill Download Handler
// Handles skill package downloads with access control and tracking

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Check if request method is GET or POST
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('error.method_not_allowed')]);
    exit;
}

// Get skill ID from request
$skillId = $_GET['id'] ?? $_POST['id'] ?? null;

if (!$skillId) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('download.error.missing_skill_id')]);
    exit;
}

// Load skills from multiple sources
$skill = null;

// Source 1: skills_index.json (legacy local skills)
$indexPath = __DIR__ . '/../../data/skills_index.json';
if (file_exists($indexPath)) {
    $skillsIndex = json_decode(file_get_contents($indexPath), true);
    if ($skillsIndex && isset($skillsIndex['skills'])) {
        foreach ($skillsIndex['skills'] as $s) {
            if ($s['id'] === $skillId) {
                $skill = $s;
                break;
            }
        }
    }
}

// Source 2: skills.json (main registry with all skills)
if (!$skill) {
    $skillsPath = __DIR__ . '/../../data/skills.json';
    if (file_exists($skillsPath)) {
        $skillsData = json_decode(file_get_contents($skillsPath), true);
        if ($skillsData && isset($skillsData['data'])) {
            foreach ($skillsData['data'] as $s) {
                if (($s['id'] ?? '') === $skillId) {
                    $skill = $s;
                    break;
                }
            }
        }
    }
}

if (!$skill) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('download.error.skill_not_found')]);
    exit;
}

// Check if skill is available for download (status check)
if (($skill['status'] ?? 'verified') !== 'verified') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('download.error.skill_not_available')]);
    exit;
}

// If this is a GitHub skill, redirect to GitHub repository
if (!empty($skill['is_github_skill'])) {
    $githubUrl = $skill['github_url'] ?? $skill['url'] ?? $skill['repository'] ?? '';
    if ($githubUrl) {
        header('Location: ' . $githubUrl);
        exit;
    } else {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'GitHub URL not found for this skill']);
        exit;
    }
}

// Get the skill package path
$skillPackagePath = $skill['skill_package_path'] ?? null;

if (!$skillPackagePath || !file_exists($skillPackagePath)) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('download.error.skill_package_not_found')]);
    exit;
}

// Track download (update skills index)
$userId = $_SESSION['user_id'] ?? 'anonymous';
$skillsIndex['skills'] = array_map(function($s) use ($skillId) {
    if ($s['id'] === $skillId) {
        $s['downloads'] = ($s['downloads'] ?? 0) + 1;
        $s['last_downloaded'] = date('Y-m-d H:i:s');
        $s['last_downloaded_by'] = $_SESSION['user_id'] ?? 'anonymous';
    }
    return $s;
}, $skillsIndex['skills']);

// Save updated index
file_put_contents($indexPath, json_encode($skillsIndex, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Generate the download
$filename = basename($skillPackagePath);
$fileSize = filesize($skillPackagePath);

// Set headers for download
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $skill['name'] . '_v' . ($skill['version'] ?? '1.0.0') . '.zip"');
header('Content-Length: ' . $fileSize);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Clear any previous output
if (ob_get_level()) {
    ob_clean();
}
flush();

// Read and output the file
readfile($skillPackagePath);

// Exit to ensure no additional content is sent
exit;