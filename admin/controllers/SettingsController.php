<?php
/**
 * Settings Controller
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class SettingsController {
    private $settings;
    private $activityLog;

    public function __construct() {
        $this->settings = new Settings();
        $this->activityLog = new ActivityLog();
    }

    /**
     * Get all settings
     */
    public function getAll() {
        return $this->settings->getAll();
    }

    /**
     * Update settings
     */
    public function update($data) {
        $updated = 0;
        $userId = $_SESSION['user_id'] ?? null;

        foreach ($data as $key => $value) {
            if ($this->settings->set($key, $value, 'text', null, $userId)) {
                $updated++;
            }
        }

        if ($updated > 0) {
            $this->activityLog->create(
                $userId,
                'update_settings',
                'settings',
                'Mengupdate pengaturan website'
            );
        }

        return $updated > 0;
    }

    /**
     * Get setting value
     */
    public function get($key, $default = null) {
        return $this->settings->get($key, $default);
    }
}

