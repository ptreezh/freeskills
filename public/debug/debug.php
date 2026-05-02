<!DOCTYPE html>
<html>
<head>
    <title>FreeAgentSkills.com - Debug Page</title>
</head>
<body>
    <h1>Debug Information</h1>
    <p>Current page: <?php echo $_SERVER['SCRIPT_NAME'] ?? 'Unknown'; ?></p>
    <p>Request URI: <?php echo $_SERVER['REQUEST_URI'] ?? 'Unknown'; ?></p>
    <p>PHP_SELF: <?php echo $_SERVER['PHP_SELF'] ?? 'Unknown'; ?></p>
    <p>Working directory: <?php echo getcwd(); ?></p>
    
    <h2>Available Pages</h2>
    <ul>
        <li><a href="/">Home</a></li>
        <li><a href="/browse.php">Browse</a></li>
        <li><a href="/search.php">Search</a></li>
        <li><a href="/login.php">Login</a></li>
        <li><a href="/api/user.php">API User</a></li>
        <li><a href="/api/download.php">API Download</a></li>
    </ul>
</body>
</html>