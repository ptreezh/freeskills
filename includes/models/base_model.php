<?php
/**
 * Base model for JSON file-based storage
 * Implements the database-free architecture principle
 */
require_once __DIR__ . '/../security_validator.php';

class BaseModel
{
    protected $dataDir;
    protected $fileName;
    protected $securityValidator;

    public function __construct($fileName)
    {
        $this->dataDir = __DIR__ . '/../../data';
        $this->fileName = $fileName;
        $this->securityValidator = new SecurityValidator();
    }

    /**
     * Load data from JSON file
     */
    protected function loadData()
    {
        $filePath = $this->dataDir . '/' . $this->fileName;
        if (file_exists($filePath)) {
            $jsonContent = file_get_contents($filePath);
            if ($jsonContent === false) {
                error_log("Could not read file: {$filePath}");
                return [];
            }

            $decoded = json_decode($jsonContent, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("JSON decode error in {$filePath}: " . json_last_error_msg());
                return [];
            }

            return $decoded ?: [];
        }
        return [];
    }

    /**
     * Save data to JSON file
     */
    protected function saveData($data)
    {
        // Validate data before saving
        $data = $this->securityValidator->sanitizeData($data);

        $filePath = $this->dataDir . '/' . $this->fileName;
        $jsonContent = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if ($jsonContent === false) {
            error_log("JSON encode error: " . json_last_error_msg());
            return false;
        }

        $result = file_put_contents($filePath, $jsonContent, LOCK_EX);

        if ($result === false) {
            error_log("Could not write to file: {$filePath}");
        }

        return $result;
    }

    /**
     * Generate a unique ID
     */
    protected function generateId()
    {
        return uniqid('id_', true);
    }

    /**
     * Get the full file path
     */
    protected function getFilePath()
    {
        return $this->dataDir . '/' . $this->fileName;
    }
}