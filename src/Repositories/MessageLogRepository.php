<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use PDO;

class MessageLogRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function log(array $data): int
    {
        $this->ensurePartitionExists();

        $stmt = $this->db->prepare('
            INSERT INTO message_logs
            (phone_number, sender_name, message_type, content, department_id, matched_keyword, auto_reply_sent, email_sent, media_id, media_url, direction)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['phone_number'],
            $data['sender_name'] ?? null,
            $data['message_type'] ?? 'text',
            $data['content'] ?? null,
            $data['department_id'] ?? null,
            $data['matched_keyword'] ?? null,
            !empty($data['auto_reply_sent']) ? 't' : 'f',
            !empty($data['email_sent']) ? 't' : 'f',
            $data['media_id'] ?? null,
            $data['media_url'] ?? null,
            $data['direction'] ?? 'incoming',
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Log an outgoing message (auto-reply)
     */
    public function logOutgoing(array $data): int
    {
        $this->ensurePartitionExists();

        $stmt = $this->db->prepare('
            INSERT INTO message_logs
            (phone_number, sender_name, message_type, content, department_id, direction)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['phone_number'],
            $data['sender_name'] ?? 'Sistem',
            $data['message_type'] ?? 'text',
            $data['content'],
            $data['department_id'] ?? null,
            'outgoing',
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Get conversation history for a specific phone number
     */
    public function getConversation(string $phoneNumber, int $limit = 100): array
    {
        $stmt = $this->db->prepare('
            SELECT m.*, d.name as department_name
            FROM message_logs m
            LEFT JOIN departments d ON m.department_id = d.id
            WHERE m.phone_number = ?
            ORDER BY m.created_at ASC
            LIMIT ?
        ');
        $stmt->execute([$phoneNumber, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get unique users with their latest message
     */
    public function getUniqueUsers(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare('
            SELECT DISTINCT ON (m.phone_number)
                m.phone_number,
                m.sender_name,
                m.content as last_message,
                m.created_at as last_message_at,
                m.direction,
                d.name as department_name,
                (SELECT COUNT(*) FROM message_logs WHERE phone_number = m.phone_number) as message_count
            FROM message_logs m
            LEFT JOIN departments d ON m.department_id = d.id
            ORDER BY m.phone_number, m.created_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$limit, $offset]);

        // Re-sort by last message time
        $results = $stmt->fetchAll();
        usort($results, fn($a, $b) => strtotime($b['last_message_at']) - strtotime($a['last_message_at']));

        return $results;
    }

    /**
     * Count unique users
     */
    public function countUniqueUsers(): int
    {
        $stmt = $this->db->query('SELECT COUNT(DISTINCT phone_number) FROM message_logs');
        return (int) $stmt->fetchColumn();
    }

    public function getRecent(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare('
            SELECT m.*, d.name as department_name
            FROM message_logs m
            LEFT JOIN departments d ON m.department_id = d.id
            ORDER BY m.created_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public function search(array $filters, int $limit = 50, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['phone'])) {
            $where[] = 'm.phone_number LIKE ?';
            $params[] = '%' . $filters['phone'] . '%';
        }

        if (!empty($filters['content'])) {
            $where[] = 'm.content ILIKE ?';
            $params[] = '%' . $filters['content'] . '%';
        }

        if (!empty($filters['department_id'])) {
            $where[] = 'm.department_id = ?';
            $params[] = $filters['department_id'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'm.created_at >= ?';
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'm.created_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['direction'])) {
            $where[] = 'm.direction = ?';
            $params[] = $filters['direction'];
        }

        $whereClause = implode(' AND ', $where);
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare("
            SELECT m.*, d.name as department_name
            FROM message_logs m
            LEFT JOIN departments d ON m.department_id = d.id
            WHERE {$whereClause}
            ORDER BY m.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(array $filters = []): int
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['phone'])) {
            $where[] = 'phone_number LIKE ?';
            $params[] = '%' . $filters['phone'] . '%';
        }

        if (!empty($filters['content'])) {
            $where[] = 'content ILIKE ?';
            $params[] = '%' . $filters['content'] . '%';
        }

        if (!empty($filters['department_id'])) {
            $where[] = 'department_id = ?';
            $params[] = $filters['department_id'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'created_at >= ?';
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'created_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['direction'])) {
            $where[] = 'direction = ?';
            $params[] = $filters['direction'];
        }

        $whereClause = implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM message_logs WHERE {$whereClause}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getStats(): array
    {
        $today = date('Y-m-d');
        $weekAgo = date('Y-m-d', strtotime('-7 days'));
        $monthAgo = date('Y-m-d', strtotime('-30 days'));

        return [
            'today' => $this->countByDateRange($today, $today),
            'week' => $this->countByDateRange($weekAgo, $today),
            'month' => $this->countByDateRange($monthAgo, $today),
            'by_department' => $this->countByDepartment(),
            'unique_users' => $this->countUniqueUsers(),
        ];
    }

    private function countByDateRange(string $from, string $to): int
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*) FROM message_logs
            WHERE created_at >= ? AND created_at <= ?
        ');
        $stmt->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
        return (int) $stmt->fetchColumn();
    }

    private function countByDepartment(): array
    {
        $stmt = $this->db->query('
            SELECT d.name, COUNT(m.id) as count
            FROM message_logs m
            JOIN departments d ON m.department_id = d.id
            WHERE m.created_at >= NOW() - INTERVAL \'30 days\'
            GROUP BY d.id, d.name
            ORDER BY count DESC
        ');
        return $stmt->fetchAll();
    }

    private function ensurePartitionExists(): void
    {
        $year = date('Y');
        $month = date('m');
        $nextMonth = date('m', strtotime('+1 month'));
        $nextYear = date('Y', strtotime('+1 month'));

        $partitionName = "message_logs_{$year}_{$month}";
        $nextPartitionName = "message_logs_{$nextYear}_{$nextMonth}";

        try {
            $this->db->exec("
                CREATE TABLE IF NOT EXISTS {$partitionName} PARTITION OF message_logs
                FOR VALUES FROM ('{$year}-{$month}-01') TO ('{$nextYear}-{$nextMonth}-01')
            ");
        } catch (\PDOException $e) {
            // Partition may already exist
        }
    }
}
