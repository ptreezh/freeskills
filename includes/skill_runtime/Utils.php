<?php
/**
 * Utils - Common utility functions for SRW
 */
class SRW_Utils
{
    /**
     * Generate UUID v4
     * @return string UUID v4 format
     */
    public static function generateUuid(): string
    {
        // Try ext-uuid if available
        if (function_exists('uuid_create')) {
            return uuid_create(UUID_TYPE_RANDOM);
        }

        // Fallback: RFC 4122 v4 compliant
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // version 4
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variant 10
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Calculate SHA-256 hash
     * @param mixed $data Data to hash
     * @return string Hex hash
     */
    public static function sha256($data): string
    {
        if (is_array($data) || is_object($data)) {
            $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        } elseif (!is_string($data)) {
            $data = (string) $data;
        }
        return hash('sha256', $data);
    }

    /**
     * Safe JSON encode (handles UTF-8)
     * @param mixed $data
     * @return string JSON string
     */
    public static function jsonEncode($data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Safe JSON decode
     * @param string $json
     * @return array|null
     */
    public static function jsonDecode(string $json): ?array
    {
        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }
}
?>
