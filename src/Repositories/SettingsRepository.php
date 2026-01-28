<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use PDO;

class SettingsRepository
{
    private PDO $db;
    private static array $cache = [];

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function get(string $key, ?string $default = null): ?string
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        $stmt = $this->db->prepare('SELECT value FROM settings WHERE key = ?');
        $stmt->execute([$key]);
        $result = $stmt->fetchColumn();

        if ($result !== false) {
            self::$cache[$key] = $result;
            return $result;
        }

        return $default;
    }

    public function set(string $key, string $value): bool
    {
        $stmt = $this->db->prepare('
            INSERT INTO settings (key, value, updated_at)
            VALUES (?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT (key) DO UPDATE SET value = ?, updated_at = CURRENT_TIMESTAMP
        ');
        $result = $stmt->execute([$key, $value, $value]);

        if ($result) {
            self::$cache[$key] = $value;
        }

        return $result;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT key, value FROM settings ORDER BY key');
        $results = $stmt->fetchAll();

        $settings = [];
        foreach ($results as $row) {
            $settings[$row['key']] = $row['value'];
            self::$cache[$row['key']] = $row['value'];
        }

        return $settings;
    }

    public function delete(string $key): bool
    {
        $stmt = $this->db->prepare('DELETE FROM settings WHERE key = ?');
        $result = $stmt->execute([$key]);

        if ($result) {
            unset(self::$cache[$key]);
        }

        return $result;
    }

    public function clearCache(): void
    {
        self::$cache = [];
    }

    public function getGlobalAutoReply(): string
    {
        return $this->get('global_auto_reply', 'Mesajiniz alindi. Tesekkurler.');
    }

    public function isAutoReplyEnabled(): bool
    {
        return $this->get('auto_reply_enabled', 'true') === 'true';
    }
}
