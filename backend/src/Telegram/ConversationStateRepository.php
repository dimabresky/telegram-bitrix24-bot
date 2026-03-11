<?php

declare(strict_types=1);

namespace App\Telegram;

use PDO;

class ConversationStateRepository
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    public function get(int $userId, int $chatId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM conversation_states WHERE telegram_user_id = ? AND chat_id = ?'
        );
        $stmt->execute([$userId, $chatId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function save(int $userId, int $chatId, string $command, string $state, string $title = '', string $description = ''): void
    {
        $existing = $this->get($userId, $chatId);
        if ($existing) {
            $stmt = $this->pdo->prepare('
                UPDATE conversation_states SET command = ?, state = ?, title = ?, description = ?
                WHERE telegram_user_id = ? AND chat_id = ?
            ');
            $stmt->execute([$command, $state, $title, $description, $userId, $chatId]);
        } else {
            $stmt = $this->pdo->prepare('
                INSERT INTO conversation_states (telegram_user_id, chat_id, command, state, title, description)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$userId, $chatId, $command, $state, $title, $description]);
        }
    }

    public function delete(int $userId, int $chatId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM conversation_states WHERE telegram_user_id = ? AND chat_id = ?'
        );
        $stmt->execute([$userId, $chatId]);
    }
}
