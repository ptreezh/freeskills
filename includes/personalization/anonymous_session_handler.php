<?php
/**
 * AnonymousSessionHandler - Manages anonymous user sessions
 */
require_once __DIR__ . '/../models/anonymous_session.php';
require_once __DIR__ . '/../models/personalization_settings.php';

class AnonymousSessionHandler
{
    private $anonymousSessionModel;
    private $personalizationSettingsModel;

    public function __construct()
    {
        $this->anonymousSessionModel = new AnonymousSession();
        $this->personalizationSettingsModel = new PersonalizationSettings();
    }

    /**
     * Create a new anonymous session
     */
    public function createSession($sessionId = null)
    {
        return $this->anonymousSessionModel->create($sessionId);
    }

    /**
     * Get an anonymous session by ID
     */
    public function getSession($sessionId)
    {
        return $this->anonymousSessionModel->getById($sessionId);
    }

    /**
     * Add behavior to an anonymous session
     */
    public function addBehaviorToSession($sessionId, $behavior)
    {
        return $this->anonymousSessionModel->addBehavior($sessionId, $behavior);
    }

    /**
     * Update an anonymous session
     */
    public function updateSession($sessionId, $updates)
    {
        return $this->anonymousSessionModel->update($sessionId, $updates);
    }

    /**
     * Get or create personalization settings for an anonymous session
     */
    public function getOrCreatePersonalizationSettings($sessionId)
    {
        return $this->personalizationSettingsModel->getOrCreate($sessionId);
    }

    /**
     * Update personalization settings for an anonymous session
     */
    public function updatePersonalizationSettings($sessionId, $settings)
    {
        return $this->personalizationSettingsModel->update($sessionId, $settings);
    }
}