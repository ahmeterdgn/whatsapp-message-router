<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use App\Models\Department;
use PDO;

class DepartmentRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function getAll(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM departments';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = true';
        }
        $sql .= ' ORDER BY name ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM departments WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM departments WHERE slug = ?');
        $stmt->execute([$slug]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getDefault(): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM departments WHERE is_default = true AND is_active = true LIMIT 1');
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO departments (slug, name, email, auto_reply_enabled, auto_reply_template, is_default, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['slug'],
            $data['name'],
            $data['email'],
            $this->toBool($data['auto_reply_enabled'] ?? true) ? 't' : 'f',
            $data['auto_reply_template'] ?? null,
            $this->toBool($data['is_default'] ?? false) ? 't' : 'f',
            $this->toBool($data['is_active'] ?? true) ? 't' : 'f',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $values = [];
        $boolFields = ['auto_reply_enabled', 'is_default', 'is_active'];

        foreach (['slug', 'name', 'email', 'auto_reply_enabled', 'auto_reply_template', 'is_default', 'is_active'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                if (in_array($field, $boolFields)) {
                    $values[] = $this->toBool($data[$field]) ? 't' : 'f';
                } else {
                    $values[] = $data[$field];
                }
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = CURRENT_TIMESTAMP';
        $values[] = $id;

        $sql = 'UPDATE departments SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM departments WHERE id = ? AND is_default = false');
        return $stmt->execute([$id]);
    }

    public function setDefault(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->exec('UPDATE departments SET is_default = false');
            $stmt = $this->db->prepare('UPDATE departments SET is_default = true WHERE id = ?');
            $stmt->execute([$id]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function toModel(array $data): Department
    {
        return new Department(
            id: (string) $data['id'],
            name: $data['name'],
            email: $data['email']
        );
    }

    private function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 't', 'yes', 'on'], true);
        }
        return (bool) $value;
    }
}
