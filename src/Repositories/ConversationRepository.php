<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use PDO;

class ConversationRepository
{
    private PDO $db;
    private const SESSION_TIMEOUT_HOURS = 24;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    /**
     * Get or create conversation for a phone number
     */
    public function getOrCreate(string $phoneNumber): array
    {
        // First check if conversation exists and is still valid
        $stmt = $this->db->prepare("
            SELECT * FROM conversations
            WHERE phone_number = :phone
        ");
        $stmt->execute(['phone' => $phoneNumber]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($conversation) {
            // Check if session expired (24 hours)
            $lastMessage = strtotime($conversation['last_message_at']);
            $hoursAgo = (time() - $lastMessage) / 3600;

            if ($hoursAgo >= self::SESSION_TIMEOUT_HOURS) {
                // Reset conversation state
                $this->resetState($phoneNumber);
                $conversation['state'] = 'new';
                $conversation['current_department_id'] = null;
            }

            return $conversation;
        }

        // Create new conversation
        $stmt = $this->db->prepare("
            INSERT INTO conversations (phone_number, state)
            VALUES (:phone, 'new')
            RETURNING *
        ");
        $stmt->execute(['phone' => $phoneNumber]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update conversation state
     */
    public function updateState(string $phoneNumber, string $state, ?int $departmentId = null): void
    {
        $stmt = $this->db->prepare("
            UPDATE conversations
            SET state = :state,
                current_department_id = :dept_id,
                last_message_at = CURRENT_TIMESTAMP
            WHERE phone_number = :phone
        ");
        $stmt->execute([
            'state' => $state,
            'dept_id' => $departmentId,
            'phone' => $phoneNumber
        ]);
    }

    /**
     * Reset conversation to initial state
     */
    public function resetState(string $phoneNumber): void
    {
        $stmt = $this->db->prepare("
            UPDATE conversations
            SET state = 'new',
                current_department_id = NULL,
                last_message_at = CURRENT_TIMESTAMP
            WHERE phone_number = :phone
        ");
        $stmt->execute(['phone' => $phoneNumber]);
    }

    /**
     * Touch last message timestamp
     */
    public function touch(string $phoneNumber): void
    {
        $stmt = $this->db->prepare("
            UPDATE conversations
            SET last_message_at = CURRENT_TIMESTAMP
            WHERE phone_number = :phone
        ");
        $stmt->execute(['phone' => $phoneNumber]);
    }

    /**
     * Check if this is a new conversation
     */
    public function isNewConversation(string $phoneNumber): bool
    {
        $conversation = $this->getOrCreate($phoneNumber);
        return $conversation['state'] === 'new';
    }

    /**
     * Get active conversations count
     */
    public function getActiveCount(): int
    {
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM conversations
            WHERE state = 'active'
            AND last_message_at > NOW() - INTERVAL '24 hours'
        ");
        return (int) $stmt->fetchColumn();
    }
}
