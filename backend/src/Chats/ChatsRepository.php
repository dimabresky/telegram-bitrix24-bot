<?php

declare(strict_types=1);

namespace App\Chats;

use PDO;

/**
 * Repository for managing Telegram chats (table chats, rows with chat_id != '').
 */
class ChatsRepository
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    /**
     * Get all configured chats.
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM chats ORDER BY name, chat_id');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($r) => $this->normalizeRow($r), $rows);
    }

    /**
     * Get chat by chat_id (full settings for processing).
     */
    public function getByChatId(string $chatId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM chats WHERE chat_id = ?');
        $stmt->execute([$chatId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->normalizeRow($row) : null;
    }

    /**
     * Get first chat (for poll-telegram token).
     */
    public function getFirst(): ?array
    {
        $stmt = $this->pdo->query('SELECT * FROM chats ORDER BY id LIMIT 1');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->normalizeRow($row) : null;
    }

    /**
     * Check if chat_id is allowed (must be in chats).
     */
    public function isChatAllowed(string $chatId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM chats WHERE chat_id = ? LIMIT 1');
        $stmt->execute([$chatId]);
        return (bool) $stmt->fetch();
    }

    /**
     * Add a new chat.
     */
    public function add(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO chats (chat_id, name, bitrix_webhook_url, telegram_bot_token, responsible_id, creator_id, auditor_ids, group_id, quick_create_enabled, created_at, updated_at)
            VALUES (:chat_id, :name, :bitrix_webhook_url, :telegram_bot_token, :responsible_id, :creator_id, :auditor_ids, :group_id, :quick_create_enabled, :created_at, :updated_at)
        ');
        $stmt->execute([
            'chat_id' => $data['chat_id'] ?? '',
            'name' => $data['name'] ?? '',
            'bitrix_webhook_url' => $data['bitrix_webhook_url'] ?? '',
            'telegram_bot_token' => $data['telegram_bot_token'] ?? '',
            'responsible_id' => !empty($data['responsible_id']) ? (int) $data['responsible_id'] : null,
            'creator_id' => !empty($data['creator_id']) ? (int) $data['creator_id'] : null,
            'auditor_ids' => $data['auditor_ids'] ?? '',
            'group_id' => !empty($data['group_id']) ? (int) $data['group_id'] : null,
            'quick_create_enabled' => isset($data['quick_create_enabled']) ? (int) (bool) $data['quick_create_enabled'] : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update a chat.
     */
    public function update(int $id, array $data): bool
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            UPDATE chats SET
                name = :name,
                bitrix_webhook_url = :bitrix_webhook_url,
                telegram_bot_token = :telegram_bot_token,
                responsible_id = :responsible_id,
                creator_id = :creator_id,
                auditor_ids = :auditor_ids,
                group_id = :group_id,
                quick_create_enabled = :quick_create_enabled,
                updated_at = :updated_at
            WHERE id = :id
        ');
        return $stmt->execute([
            'id' => $id,
            'bitrix_webhook_url' => $data['bitrix_webhook_url'] ?? '',
            'telegram_bot_token' => $data['telegram_bot_token'] ?? '',
            'name' => $data['name'] ?? '',
            'responsible_id' => !empty($data['responsible_id']) ? (int) $data['responsible_id'] : null,
            'creator_id' => !empty($data['creator_id']) ? (int) $data['creator_id'] : null,
            'auditor_ids' => $data['auditor_ids'] ?? '',
            'group_id' => !empty($data['group_id']) ? (int) $data['group_id'] : null,
            'quick_create_enabled' => isset($data['quick_create_enabled']) ? (int) (bool) $data['quick_create_enabled'] : 0,
            'updated_at' => $now,
        ]);
    }

    /**
     * Delete a chat.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM chats WHERE id = ?');
        return $stmt->execute([$id]);
    }

    private function normalizeRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'chat_id' => (string) $row['chat_id'],
            'name' => (string) ($row['name'] ?? ''),
            'bitrix_webhook_url' => (string) ($row['bitrix_webhook_url'] ?? ''),
            'telegram_bot_token' => (string) ($row['telegram_bot_token'] ?? ''),
            'responsible_id' => isset($row['responsible_id']) && $row['responsible_id'] !== '' ? (int) $row['responsible_id'] : null,
            'creator_id' => isset($row['creator_id']) && $row['creator_id'] !== '' ? (int) $row['creator_id'] : null,
            'auditor_ids' => (string) ($row['auditor_ids'] ?? ''),
            'group_id' => isset($row['group_id']) && $row['group_id'] !== '' ? (int) $row['group_id'] : null,
            'quick_create_enabled' => (int) ($row['quick_create_enabled'] ?? 1),
        ];
    }
}
