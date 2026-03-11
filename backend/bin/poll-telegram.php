#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Long polling worker for Telegram updates.
 * Polls all configured chats (all unique bot tokens).
 * Run: php bin/poll-telegram.php
 * Use when webhook is not available (e.g. local development).
 */

use App\Chats\ChatsRepository;
use App\Telegram\ConversationStateRepository;
use App\Telegram\TelegramClient;
use App\Telegram\UpdateHandler;

set_time_limit(0);
ignore_user_abort(true);

$basePath = dirname(__DIR__, 2);
require $basePath . '/backend/vendor/autoload.php';

$envPath = $basePath . '/.env';
if (file_exists($envPath)) {
    $dotenv = Dotenv\Dotenv::createImmutable($basePath);
    $dotenv->load();
}

$dbPath = $_ENV['DATABASE_PATH'] ?? $basePath . '/data/app.db';
$dbPath = str_starts_with($dbPath, '/') ? $dbPath : $basePath . '/' . $dbPath;

$dbFactory = require $basePath . '/backend/config/database.php';
$pdo = $dbFactory($dbPath);

$chatsRepo = new ChatsRepository($pdo);
$chats = $chatsRepo->getAll();

$tokens = [];
foreach ($chats as $chat) {
    $token = trim($chat['telegram_bot_token'] ?? '');
    if ($token !== '' && !in_array($token, $tokens, true)) {
        $tokens[] = $token;
    }
}

if (empty($tokens)) {
    echo "Error: Add at least one chat with Telegram bot token via the web interface.\n";
    exit(1);
}

foreach ($tokens as $token) {
    $client = new TelegramClient($token);
    $client->deleteWebhook();
}

$offsets = array_fill_keys($tokens, 0);
$stateRepo = new ConversationStateRepository($pdo);

$botCount = count($tokens);
$chatCount = count($chats);
echo "Polling {$botCount} bot(s) for {$chatCount} chat(s)... (Ctrl+C to stop)\n";

while (true) {
    foreach ($tokens as $token) {
        $telegram = new TelegramClient($token);
        $updates = $telegram->getUpdates($offsets[$token], 40);
        foreach ($updates as $update) {
            $offsets[$token] = ($update['update_id'] ?? 0) + 1;
            $message = $update['message'] ?? null;
            $chatId = $message['chat']['id'] ?? null;
            if (!$chatId) {
                continue;
            }
            $chat = $chatsRepo->getByChatId((string) $chatId);
            if (!$chat || ($chat['telegram_bot_token'] ?? '') !== $token) {
                continue;
            }
            try {
                $client = new TelegramClient($token);
                $handler = new UpdateHandler($stateRepo, $client);
                $handler->handle($update, $chat);
            } catch (Throwable $e) {
                echo "Error processing update: " . $e->getMessage() . "\n";
            }
        }
    }

    usleep(100000);
}
