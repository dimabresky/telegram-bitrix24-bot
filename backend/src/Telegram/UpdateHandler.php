<?php

declare(strict_types=1);

namespace App\Telegram;

use App\Bitrix24\Bitrix24Client;
use App\Bitrix24\Bitrix24Exception;

class UpdateHandler
{
    private const CONFIRM_WORDS = ['да', 'yes', 'ок', 'верно'];
    private const COMMAND_PREFIXES = [
        'task' => '📝 Задача: ',
        'bug' => '🐛 Баг: ',
        'feature' => '✨ Фича: ',
    ];

    /** Quick-create pattern: "task: Title" or "bug: Title" or "feature: Title" (optional \nDescription) */
    private const QUICK_PATTERN = '/^(task|bug|feature)\s*:\s*(.+)$/is';

    public function __construct(
        private ConversationStateRepository $stateRepo,
        private TelegramClient $telegram,
    ) {}

    /**
     * Process a Telegram Update using the chat's settings.
     *
     * @param array $update Raw update from Telegram API
     * @param array $chat   Chat config (bitrix_webhook_url, telegram_bot_token, creator_id, etc.)
     */
    public function handle(array $update, array $chat): void
    {
        $message = $update['message'] ?? null;
        if (!$message) {
            return;
        }

        $chatId = $message['chat']['id'] ?? null;
        $userId = $message['from']['id'] ?? null;
        $text = trim($message['text'] ?? '');

        if (!$chatId || !$userId) {
            return;
        }

        $state = $this->stateRepo->get($userId, (int) $chatId);

        // Quick-create: "task: Title" or "bug: Title\nDescription" - create immediately
        if ($state === null && $this->tryQuickCreate($text, $chatId, $userId, $chat, $message)) {
            return;
        }

        // Handle /cancel
        if ($this->isCommand($text, 'cancel')) {
            if ($state) {
                $this->stateRepo->delete($userId, (int) $chatId);
                $this->telegram->sendMessage($chatId, 'Создание задачи отменено.');
            }
            return;
        }

        // Handle /task, /bug, /feature
        if ($this->isCommand($text, 'task') || $this->isCommand($text, 'bug') || $this->isCommand($text, 'feature')) {

            $command = $this->extractCommand($text);
            $this->stateRepo->save($userId, (int) $chatId, $command, 'awaiting_title', '', '');
            $this->telegram->sendMessage($chatId, 'Введите название задачи:');
            return;
        }

        // Handle conversation flow
        if ($state) {
            $this->handleConversation($state, $chatId, $userId, $text, $chat, $message);
            return;
        }
    }

    private function isCommand(string $text, string $cmd): bool
    {
        return (bool) preg_match('/^\/' . preg_quote($cmd, '/') . '(@\w+)?$/i', $text);
    }

    private function extractCommand(string $text): string
    {
        $text = strtolower(ltrim($text, '/'));
        return match (true) {
            str_starts_with($text, 'bug') => 'bug',
            str_starts_with($text, 'feature') => 'feature',
            default => 'task',
        };
    }

    private function handleConversation(array $state, $chatId, int $userId, string $text, array $chat, ?array $message = null): void
    {
        $currentState = $state['state'] ?? '';
        $command = $state['command'] ?? 'task';
        $title = $state['title'] ?? '';
        $description = $state['description'] ?? '';

        switch ($currentState) {
            case 'awaiting_title':
                $this->stateRepo->save($userId, (int) $chatId, $command, 'awaiting_description', $text, '');
                $this->telegram->sendMessage($chatId, 'Введите описание задачи:');
                break;

            case 'awaiting_description':
                $this->stateRepo->save($userId, (int) $chatId, $command, 'awaiting_confirm', $title, $text);
                $prefix = self::COMMAND_PREFIXES[$command] ?? '';
                $fullTitle = $prefix . $title;
                $this->telegram->sendMessage(
                    $chatId,
                    "Подтвердите создание задачи:\n\nНазвание: {$fullTitle}\nОписание: {$text}\n\nВведите: да, yes, ок или верно для подтверждения. Или /cancel для отмены."
                );
                break;

            case 'awaiting_confirm':
                if ($this->isConfirm($text)) {
                    $this->createTaskAndReply($state, $chatId, $userId, $chat, $message);
                } else {
                    $this->telegram->sendMessage($chatId, 'Введите: да, yes, ок или верно для подтверждения. Или /cancel для отмены.');
                }
                break;
        }
    }

    private function isConfirm(string $text): bool
    {
        return in_array(mb_strtolower(trim($text)), self::CONFIRM_WORDS, true);
    }

    /**
     * Build task description with meta info (chat, user, time, command).
     * Uses HTML for Bitrix24 compatibility.
     */
    private function buildTaskDescription(string $command, string $userDescription, array $chat, int $userId, ?array $message): string
    {
        $chatName = htmlspecialchars($chat['name'] ?? 'Telegram', ENT_QUOTES, 'UTF-8');
        $userInfo = htmlspecialchars($this->getUserDisplayName($message, $userId), ENT_QUOTES, 'UTF-8');
        $time = date('Y-m-d H:i');
        $commandLabel = '/' . $command;
        $lines = [];
        if ($userDescription !== '') {
            $lines[] = '📝 ' . nl2br(htmlspecialchars($userDescription, ENT_QUOTES, 'UTF-8'));
            $lines[] = '';
            $lines[] = '';
        }
        $lines = array_merge($lines, [
            '📱 Сообщение из Telegram: ' . $chatName,
            '👤 Пользователь: ' . $userInfo,
            '📅 Время создания: ' . $time,
            '💬 Команда: ' . $commandLabel,
            '',
            '⚡ Автоматически создано ботом Telegram → Bitrix24'
        ]);

        return implode("\n", $lines);
    }

    private function getUserDisplayName(?array $message, int $userId): string
    {
        if (!$message || !isset($message['from'])) {
            return 'Пользователь ' . $userId;
        }
        $from = $message['from'];
        $firstName = trim($from['first_name'] ?? '');
        $lastName = trim($from['last_name'] ?? '');
        $username = trim($from['username'] ?? '');

        $parts = array_filter([$firstName, $lastName]);
        $displayName = implode(' ', $parts);
        if ($username !== '') {
            $displayName .= ' (@' . $username . ')';
        }
        return $displayName !== '' ? $displayName : 'Пользователь ' . $userId;
    }

    private function tryQuickCreate(string $text, $chatId, int $userId, array $chat, ?array $message = null): bool
    {
        if (!preg_match(self::QUICK_PATTERN, $text, $m)) {
            return false;
        }
        $command = strtolower(trim($m[1]));
        $rest = trim($m[2]);
        $parts = preg_split('/\r?\n/', $rest, 2);
        $title = trim($parts[0] ?? '');
        $description = trim($parts[1] ?? '');

        if ($title === '') {
            return false;
        }

        if (($chat['quick_create_enabled'] ?? 1) === 0) {
            return false;
        }

        $state = [
            'command' => $command,
            'title' => $title,
            'description' => $description,
        ];
        $this->createTaskAndReply($state, $chatId, $userId, $chat, $message);
        return true;
    }

    private function createTaskAndReply(array $state, $chatId, int $userId, array $chat, ?array $message = null): void
    {
        $command = $state['command'] ?? 'task';
        $title = $state['title'] ?? '';
        $userDescription = $state['description'] ?? '';
        $prefix = self::COMMAND_PREFIXES[$command] ?? '';
        $fullTitle = $prefix . $title;

        $description = $this->buildTaskDescription($command, $userDescription, $chat, $userId, $message);

        $webhookUrl = rtrim($chat['bitrix_webhook_url'] ?? '', '/') . '/';
        $creatorId = (int) ($chat['creator_id'] ?? 0);
        $responsibleId = (int) ($chat['responsible_id'] ?? 0);
        $auditorIds = array_filter(
            array_map('intval', explode(';', $chat['auditor_ids'] ?? '')),
            fn($id) => $id > 0
        );
        $groupId = !empty($chat['group_id']) ? (int) $chat['group_id'] : null;

        if (empty($webhookUrl) || $creatorId <= 0 || $responsibleId <= 0) {
            $this->telegram->sendMessage($chatId, 'Ошибка: настройки Bitrix24 не заполнены для этого чата. Проверьте веб-интерфейс.');
            $this->stateRepo->delete($userId, (int) $chatId);
            return;
        }

        try {
            $bitrix = new Bitrix24Client($webhookUrl);
            $result = $bitrix->createTask([
                'title' => $fullTitle,
                'description' => $description,
                'creatorId' => $creatorId,
                'responsibleId' => $responsibleId,
                'auditorIds' => $auditorIds,
                'groupId' => $groupId,
            ]);

            $this->stateRepo->delete($userId, (int) $chatId);

            if ($result) {
                $taskId = $result['id'];
                $link = $result['link'] ?? '';
                $msg = "Задача #{$taskId} создана в Bitrix24.";
                if ($link) {
                    $parsed = parse_url($webhookUrl);
                    $baseUrl = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '');
                    $msg .= "\n" . rtrim($baseUrl, '/') . $link;
                }
                $this->telegram->sendMessage($chatId, $msg);
            } else {
                $this->telegram->sendMessage($chatId, 'Не удалось создать задачу в Bitrix24.');
            }
        } catch (Bitrix24Exception $e) {
            $this->telegram->sendMessage($chatId, 'Ошибка Bitrix24: ' . $e->getMessage());
            $this->stateRepo->delete($userId, (int) $chatId);
        }
    }
}
