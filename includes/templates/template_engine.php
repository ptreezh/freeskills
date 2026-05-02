<?php
// FreeAgentSkills.com - Template Engine Manager

class TemplateEngine {
    private $engine;
    private $environment;
    private $templateDir;
    private $cacheDir;
    
    public function __construct() {
        $this->templateDir = TEMPLATE_DIR;
        $this->cacheDir = TEMPLATE_CACHE_DIR;
        
        switch (TEMPLATE_ENGINE) {
            case 'twig':
                $this->initTwig();
                break;
            case 'native':
                $this->initNative();
                break;
            default:
                $this->initNative();
        }
    }
    
    /**
     * Initialize Twig template engine
     */
    private function initTwig() {
        // Check if Twig is installed via Composer
        $twigAutoloader = __DIR__ . '/../vendor/autoload.php';
        
        if (file_exists($twigAutoloader)) {
            require_once $twigAutoloader;
            
            $loader = new \Twig\Loader\FilesystemLoader($this->templateDir);
            $this->environment = new \Twig\Environment($loader, [
                'cache' => TEMPLATE_CACHE_DIR,
                'auto_reload' => TEMPLATE_AUTO_RELOAD,
                'debug' => defined('DEBUG') && DEBUG,
            ]);
            
            // Add custom functions
            $this->environment->addFunction(new \Twig\TwigFunction('t', function($key, $params = []) {
                return t($key, $params);
            }));
            
            $this->environment->addFunction(new \Twig\TwigFunction('url', function($path) {
                return APP_URL . '/' . ltrim($path, '/');
            }));
            
            $this->environment->addFunction(new \Twig\TwigFunction('asset', function($path) {
                return APP_URL . '/public/assets/' . ltrim($path, '/');
            }));
            
            $this->engine = 'twig';
        } else {
            // Fallback to native PHP templates
            $this->initNative();
        }
    }
    
    /**
     * Initialize native PHP template engine
     */
    private function initNative() {
        $this->engine = 'native';
    }
    
    /**
     * Render a template
     */
    public function render($template, $data = []) {
        global $i18n;
        
        // Add global variables
        $data['app'] = [
            'name' => APP_NAME,
            'version' => APP_VERSION,
            'url' => APP_URL,
            'language' => $i18n->getLanguage(),
            'languages' => $i18n->getAvailableLanguages(),
            'current_language_name' => $i18n->getLanguageName($i18n->getLanguage())
        ];
        
        $data['user'] = $_SESSION['user'] ?? null;
        $data['flash'] = $_SESSION['flash'] ?? null;
        
        // Clear flash messages
        unset($_SESSION['flash']);
        
        if ($this->engine === 'twig') {
            return $this->renderTwig($template, $data);
        } else {
            return $this->renderNative($template, $data);
        }
    }
    
    /**
     * Render with Twig
     */
    private function renderTwig($template, $data) {
        try {
            return $this->environment->render($template, $data);
        } catch (Exception $e) {
            error_log("Template error: " . $e->getMessage());
            return "Error rendering template: " . $e->getMessage();
        }
    }
    
    /**
     * Render with native PHP
     */
    private function renderNative($template, $data) {
        $templatePath = $this->templateDir . $template;

        if (!file_exists($templatePath)) {
            error_log("Template not found: " . $templatePath);
            return "Template not found: " . $template;
        }

        // Extract data to local variables
        extract($data);

        // Make sure global variables are available in the template
        global $i18n;

        // Start output buffering
        ob_start();

        try {
            // Include the PHP template file directly
            include $templatePath;
            $output = ob_get_clean();
            return $output;
        } catch (Exception $e) {
            ob_end_clean();
            error_log("Template error: " . $e->getMessage());
            return "Error rendering template: " . $e->getMessage();
        }
    }
    
    /**
     * Get current engine type
     */
    public function getEngine() {
        return $this->engine;
    }
}

// Helper functions for native templates
// Note: t() function is already defined in i18n.php, so we don't redefine it here
function url($path) {
    // Since public/ is the document root, don't add /public/ prefix
    return APP_URL . '/' . ltrim($path, '/');
}

function asset($path) {
    // For static assets, don't add /public/ prefix as they're served directly
    return APP_URL . '/assets/' . ltrim($path, '/');
}