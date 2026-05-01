<?php
/**
 * Migration - Schema version migration for call records
 * Handles v1.0 → v2.0 upgrades
 */
class Migration
{
    private string $callsPath;

    public function __construct(string $callsPath = '.planning/skill-runtime/calls/')
    {
        $this->callsPath = rtrim($callsPath, '/') . '/';
    }

    /**
     * Run all pending migrations
     * @return array{migrated: int, errors: string[]}
     */
    public function run(): array
    {
        $result = ['migrated' => 0, 'errors' => []];

        $files = glob($this->callsPath . '*.json');
        foreach ($files as $file) {
            try {
                $record = json_decode(file_get_contents($file), true);
                if (!is_array($record)) {
                    $result['errors'][] = "Invalid JSON in $file";
                    continue;
                }

                $version = $record['schema_version'] ?? '1.0';

                if ($version === '1.0') {
                    $migrated = $this->migrateV1ToV2($record);
                    if ($migrated) {
                        file_put_contents($file, json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                        $result['migrated']++;
                    }
                }
            } catch (Exception $e) {
                $result['errors'][] = "Error processing $file: " . $e->getMessage();
            }
        }

        return $result;
    }

    /**
     * Migrate v1.0 → v2.0
     * @param array &$record
     * @return bool True if modified
     */
    private function migrateV1ToV2(array &$record): bool
    {
        $modified = false;

        // Example: Add new field in v2.0
        if (!isset($record['migrated_at'])) {
            $record['migrated_at'] = gmdate('c');
            $record['schema_version'] = '2.0';
            $modified = true;
        }

        return $modified;
    }

    /**
     * Get migration script path
     * @param string $fromVersion
     * @param string $toVersion
     * @return string
     */
    public static function getScriptPath(string $fromVersion, string $toVersion): string
    {
        $scriptName = "v{$fromVersion}_to_v{$toVersion}.php";
        return '.planning/skill-runtime/migrations/' . $scriptName;
    }
}
?>
