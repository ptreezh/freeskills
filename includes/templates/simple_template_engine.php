<?php
// FreeAgentSkills.com - Simple Template Engine
// A basic template engine that uses PHP syntax directly

class SimpleTemplateEngine {
    /**
     * Render a template with given data
     */
    public static function render($templateFile, $data = []) {
        $templatePath = __DIR__ . '/../templates/' . $templateFile;
        
        if (!file_exists($templatePath)) {
            return "Template not found: $templateFile";
        }
        
        // Extract data to variables
        extract($data);
        
        // Start output buffering
        ob_start();
        
        // Include the template
        include $templatePath;
        
        // Get the output
        $output = ob_get_clean();
        
        return $output;
    }
}