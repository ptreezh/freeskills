<?php
// FreeAgentSkills.com - i18n Internationalization Class

class I18n {
    private $language;
    private $translations = [];
    private $localeDir;

    public function __construct($language = null) {
        $this->localeDir = __DIR__ . '/../../locales/';
        $this->language = $language ?: $this->detectLanguage();
        $this->loadTranslations();
    }

    /**
     * Detect user's preferred language
     */
    private function detectLanguage() {
        // Check session first
        if (isset($_SESSION['language'])) {
            return $_SESSION['language'];
        }

        // Check URL parameter
        if (isset($_GET['lang'])) {
            $lang = $_GET['lang'];
            if (in_array($lang, SUPPORTED_LANGUAGES)) {
                $_SESSION['language'] = $lang;
                return $lang;
            }
        }

        // Check Accept-Language header
        if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
            if (in_array($browserLang, SUPPORTED_LANGUAGES)) {
                return $browserLang;
            }
        }

        // Default to English
        return DEFAULT_LANGUAGE;
    }

    /**
     * Load translation file
     */
    private function loadTranslations() {
        $translationFile = $this->localeDir . $this->language . '/messages.json';

        if (file_exists($translationFile)) {
            $this->translations = json_decode(file_get_contents($translationFile), true);
        } else {
            // Fallback to English
            $fallbackFile = $this->localeDir . DEFAULT_LANGUAGE . '/messages.json';
            if (file_exists($fallbackFile)) {
                $this->translations = json_decode(file_get_contents($fallbackFile), true);
            }
        }
    }

    /**
     * Translate a key
     * Supports dot notation for nested keys (e.g., 'app.name')
     * Can return both strings and arrays
     */
    public function translate($key, $params = []) {
        // Support dot notation for nested keys
        $keys = explode('.', $key);
        $translation = $this->translations;

        foreach ($keys as $k) {
            if (is_array($translation) && isset($translation[$k])) {
                $translation = $translation[$k];
            } else {
                // Key not found, return the key itself
                $translation = $key;
                break;
            }
        }

        // If translation is an array, return it directly
        if (is_array($translation)) {
            return $translation;
        }

        // Replace parameters (only for string translations)
        if (!empty($params) && is_string($translation)) {
            foreach ($params as $placeholder => $value) {
                $translation = str_replace(':' . $placeholder, $value, $translation);
            }
        }

        return $translation;
    }

    /**
     * Get current language
     */
    public function getLanguage() {
        return $this->language;
    }

    /**
     * Set language
     */
    public function setLanguage($language) {
        if (in_array($language, SUPPORTED_LANGUAGES)) {
            $this->language = $language;
            $_SESSION['language'] = $language;
            $this->loadTranslations();
        }
    }

    /**
     * Get available languages
     */
    public function getAvailableLanguages() {
        return SUPPORTED_LANGUAGES;
    }

    /**
     * Get language name
     */
    public function getLanguageName($code) {
        $names = [
            'en' => 'English',
            'zh' => '中文',
            'ja' => '日本語',
            'ko' => '한국어'
        ];

        return $names[$code] ?? $code;
    }
}

// Global translation function
function t($key, $params = []) {
    global $i18n;
    return $i18n->translate($key, $params);
}