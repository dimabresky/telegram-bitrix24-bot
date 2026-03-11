<?php

declare(strict_types=1);

namespace App\Telegram;

use App\Chats\ChatsRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class WebhookController
{
    public function __construct(
        private \PDO $pdo
    ) {
    }

    public function handle(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $secret = $args['secret'] ?? '';
        $expectedSecret = $_ENV['TELEGRAM_WEBHOOK_SECRET'] ?? '';

        if ($expectedSecret !== '' && $secret !== $expectedSecret) {
            $response->getBody()->write(json_encode(['error' => 'Unauthorized']));
            return $response->withStatus(401);
        }

        $body = (string) $request->getBody();
        $update = json_decode($body, true);

        if (!$update) {
            $response->getBody()->write(json_encode(['ok' => true]));
            return $response;
        }

        $message = $update['message'] ?? null;
        $chatId = $message['chat']['id'] ?? null;
        if (!$chatId) {
            $response->getBody()->write(json_encode(['ok' => true]));
            return $response;
        }

        $chatsRepo = new ChatsRepository($this->pdo);
        $chat = $chatsRepo->getByChatId((string) $chatId);
        if (!$chat || empty($chat['telegram_bot_token'])) {
            $response->getBody()->write(json_encode(['ok' => true]));
            return $response;
        }

        $telegram = new TelegramClient($chat['telegram_bot_token']);
        $stateRepo = new ConversationStateRepository($this->pdo);
        $handler = new UpdateHandler($stateRepo, $telegram);

        try {
            $handler->handle($update, $chat);
        } catch (\Throwable $e) {
            error_log('Webhook error: ' . $e->getMessage());
        }

        $response->getBody()->write(json_encode(['ok' => true]));
        return $response;
    }
}
