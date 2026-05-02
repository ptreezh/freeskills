<?php
// FreeAgentSkills.com - Simple Template Converter
// Converts Twig-like syntax to PHP syntax for native rendering

class SimpleTemplateConverter {
    /**
     * Convert Twig-like syntax to PHP syntax
     */
    public static function convert($templateContent) {
        $templateContent = self::replaceSimpleVars($templateContent);
        $templateContent = self::replaceRawVars($templateContent);
        $templateContent = self::replaceDefaultVars($templateContent);
        $templateContent = self::replaceOtherFilters($templateContent);
        $templateContent = self::replaceControlStructures($templateContent);
        return $templateContent;
    }

    private static function replaceSimpleVars($content) {
        $pattern = '/\{\{\s*([^\|\}]+?)\s*\}\}/';
        return preg_replace_callback($pattern, function($matches) {
            $var = $matches[1];
            $result = '<?php echo htmlspecialchars($' . $var . '); ?>';
            return $result;
        }, $content);
    }

    private static function replaceRawVars($content) {
        $pattern = '/\{\{\s*([^\|\}]+?)\s*\|\s*raw\s*\}\}/';
        return preg_replace_callback($pattern, function($matches) {
            $var = $matches[1];
            $result = '<?php echo $' . $var . '; ?>';
            return $result;
        }, $content);
    }

    private static function replaceDefaultVars($content) {
        $pattern = '/\{\{\s*([^\|\}]+?)\s*\|\s*default\(([^)]+)\)\s*\}\}/';
        return preg_replace_callback($pattern, function($matches) {
            $var = $matches[1];
            $default = $matches[2];
            $result = '<?php echo $' . $var . ' ?? ' . $default . '; ?>';
            return $result;
        }, $content);
    }

    private static function replaceOtherFilters($content) {
        $content = preg_replace_callback('/\{\{\s*([^\|\}]+?)\s*\|\s*number_format\((\d+)\)\s*\}\}/', function($matches) {
            $var = $matches[1];
            $param = $matches[2];
            $result = '<?php echo number_format($' . $var . ', ' . $param . '); ?>';
            return $result;
        }, $content);

        $content = preg_replace_callback('/\{\{\s*([^\|\}]+?)\s*\|\s*slice\((\d+)\s*,\s*(\d+)\)\s*\}\}/', function($matches) {
            $var = $matches[1];
            $start = $matches[2];
            $length = $matches[3];
            $result = '<?php echo substr($' . $var . ', ' . $start . ', ' . $length . '); ?>';
            return $result;
        }, $content);

        return $content;
    }

    private static function replaceControlStructures($content) {
        $content = preg_replace_callback('/\{\%\s*for\s+([^\s]+?)\s+in\s+([^\s]+?)\s*\%\}/', function($matches) {
            $item = $matches[1];
            $array = $matches[2];
            $result = '<?php foreach ($' . $array . ' as $' . $item . ') { ?>';
            return $result;
        }, $content);

        $content = preg_replace_callback('/\{\%\s*if\s+([^\s].*?[^\s])\s*\%\}/', function($matches) {
            $condition = $matches[1];
            $result = '<?php if ($' . $condition . ') { ?>';
            return $result;
        }, $content);

        $content = preg_replace_callback('/\{\%\s*elseif\s+([^\s].*?[^\s])\s*\%\}/', function($matches) {
            $condition = $matches[1];
            $result = '<?php } elseif ($' . $condition . ') { ?>';
            return $result;
        }, $content);

        $replacements = [
            '{% endfor %}' => '<?php } ?>',
            '{% endif %}' => '<?php } ?>',
            '{% else %}' => '<?php } else { ?>',
        ];

        foreach ($replacements as $search => $replace) {
            $content = str_replace($search, $replace, $content);
        }

        return $content;
    }
}
