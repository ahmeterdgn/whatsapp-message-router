<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use PDO;

class RoutingRuleRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function getAllActive(): array
    {
        $stmt = $this->db->query('
            SELECT r.*, d.name as department_name, d.slug as department_slug
            FROM routing_rules r
            JOIN departments d ON r.department_id = d.id
            WHERE r.is_active = true AND d.is_active = true
            ORDER BY r.priority DESC, r.id ASC
        ');
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('
            SELECT r.*, d.name as department_name, d.slug as department_slug
            FROM routing_rules r
            JOIN departments d ON r.department_id = d.id
            ORDER BY r.priority DESC, r.id ASC
        ');
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('
            SELECT r.*, d.name as department_name
            FROM routing_rules r
            JOIN departments d ON r.department_id = d.id
            WHERE r.id = ?
        ');
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getByDepartment(int $departmentId): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM routing_rules
            WHERE department_id = ?
            ORDER BY priority DESC
        ');
        $stmt->execute([$departmentId]);
        return $stmt->fetchAll();
    }

    public function findMatchingRule(string $content): ?array
    {
        $contentLower = mb_strtolower($content, 'UTF-8');
        $contentNormalized = $this->normalizeText($contentLower);

        $rules = $this->getAllActive();

        foreach ($rules as $rule) {
            $keyword = mb_strtolower($rule['keyword'], 'UTF-8');
            $keywordNormalized = $this->normalizeText($keyword);

            if (str_contains($contentNormalized, $keywordNormalized)) {
                return $rule;
            }
        }

        return null;
    }

    private function normalizeText(string $text): string
    {
        $replacements = [
            'ı' => 'i', 'İ' => 'i',
            'ğ' => 'g', 'Ğ' => 'g',
            'ü' => 'u', 'Ü' => 'u',
            'ş' => 's', 'Ş' => 's',
            'ö' => 'o', 'Ö' => 'o',
            'ç' => 'c', 'Ç' => 'c',
        ];
        return strtr($text, $replacements);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO routing_rules (department_id, keyword, auto_reply_template, priority, is_active)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['department_id'],
            $data['keyword'],
            $data['auto_reply_template'] ?? null,
            $data['priority'] ?? 0,
            $this->toBool($data['is_active'] ?? true) ? 't' : 'f',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $values = [];

        foreach (['department_id', 'keyword', 'auto_reply_template', 'priority', 'is_active'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                if ($field === 'is_active') {
                    $values[] = $this->toBool($data[$field]) ? 't' : 'f';
                } else {
                    $values[] = $data[$field];
                }
            }
        }

        if (empty($fields)) {
            return false;
        }

        $values[] = $id;
        $sql = 'UPDATE routing_rules SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM routing_rules WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function reorder(array $order): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE routing_rules SET priority = ? WHERE id = ?');
            foreach ($order as $priority => $id) {
                $stmt->execute([count($order) - $priority, $id]);
            }
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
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
