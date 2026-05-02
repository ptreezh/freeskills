<?php
/**
 * Environment configuration management for the personalization feature
 * 
 * This implements environment configuration management as required by the project.
 */

class Config
{
    private static $instance = null;
    private $config = [];

    private function __construct()
    {
        $this->loadConfig();
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadConfig()
    {
        // Default configuration values
        $this->config = [
            'app_name' => 'FreeAgentSkills Personalization',
            'environment' => $_ENV['APP_ENV'] ?? 'production',
            'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'locale' => $_ENV['LOCALE'] ?? 'en',
            'timezone' => $_ENV['TIMEZONE'] ?? 'UTC',
            
            // Database-free architecture settings
            'data_dir' => $_ENV['DATA_DIR'] ?? __DIR__ . '/../data',
            'json_format' => JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE,
            
            // Personalization settings
            'max_recommendations' => (int) ($_ENV['MAX_RECOMMENDATIONS'] ?? 20),
            'recommendation_cache_ttl' => (int) ($_ENV['RECOMMENDATION_CACHE_TTL'] ?? 3600), // 1 hour
            'session_lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 86400), // 24 hours
            'min_interactions_for_collab' => (int) ($_ENV['MIN_INTERACTIONS_FOR_COLLAB'] ?? 5),
            
            // Performance settings
            'response_timeout' => (int) ($_ENV['RESPONSE_TIMEOUT'] ?? 500), // ms
            'max_concurrent_users' => (int) ($_ENV['MAX_CONCURRENT_USERS'] ?? 10000),
            
            // Security settings
            'enable_security_scanner' => filter_var($_ENV['ENABLE_SECURITY_SCANNER'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'enable_privacy_protection' => filter_var($_ENV['ENABLE_PRIVACY_PROTECTION'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'allow_data_merging' => filter_var($_ENV['ALLOW_DATA_MERGING'] ?? true, FILTER_VALIDATE_BOOLEAN),
            
            // Internationalization
            'supported_locales' => explode(',', $_ENV['SUPPORTED_LOCALES'] ?? 'en,zh,jp,ko'),
        ];

        // Ensure data directory exists
        if (!file_exists($this->config['data_dir'])) {
            mkdir($this->config['data_dir'], 0755, true);
        }

        // Create subdirectories for different data types
        $subdirs = [
            $this->config['data_dir'] . '/user_behaviors',
            $this->config['data_dir'] . '/personalization_settings',
            $this->config['data_dir'] . '/skill_attributes',
            $this->config['data_dir'] . '/user_similarities',
            $this->config['data_dir'] . '/item_similarities',
            $this->config['data_dir'] . '/user_skill_interactions',
            $this->config['data_dir'] . '/recommendation_cache',
            $this->config['data_dir'] . '/anonymous_sessions',
            $this->config['data_dir'] . '/user_profiles'
        ];

        foreach ($subdirs as $dir) {
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    public function get($key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    public function set($key, $value)
    {
        $this->config[$key] = $value;
    }

    public function all()
    {
        return $this->config;
    }
}

// Load environment variables from .env file if it exists
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments and empty lines
        if (strpos($line, '#') === 0 || trim($line) === '') {
            continue;
        }

        // Parse key=value pairs
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remove quotes if present
            if ((startsWith($value, '"') && endsWith($value, '"')) ||
                (startsWith($value, "'") && endsWith($value, "'"))) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$key] = $value;
        }
    }
}

// Helper functions
function startsWith($haystack, $needle) {
    return substr($haystack, 0, strlen($needle)) === $needle;
}

function endsWith($haystack, $needle) {
    return substr($haystack, -strlen($needle)) === $needle;
}

// Initialize the configuration
$config = Config::getInstance();

// Set the timezone from config
date_default_timezone_set($config->get('timezone'));

// Example usage:
// $config = Config::getInstance();
// $maxRecs = $config->get('max_recommendations');
// $dataDir = $config->get('data_dir');

echo "Environment configuration management set up.\n";
echo "Current environment: " . $config->get('environment') . "\n";
echo "Debug mode: " . ($config->get('debug') ? 'enabled' : 'disabled') . "\n";