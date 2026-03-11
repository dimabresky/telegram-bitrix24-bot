<?php

declare(strict_types=1);

namespace App\Chats;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

/**
 * REST API controller for Telegram chats management.
 */
class ChatsController
{
    public function __construct(
        private ChatsRepository $repository
    ) {
    }

    /**
     * GET /api/chats - List all configured chats.
     */
    public function list(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $chats = $this->repository->getAll();
        $response->getBody()->write(json_encode($chats));
        return $response;
    }

    /**
     * POST /api/chats - Add a new chat.
     */
    public function create(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $body = $request->getParsedBody() ?? [];
        $chatId = trim((string) ($body['chat_id'] ?? ''));
        if ($chatId === '') {
            $response->getBody()->write(json_encode(['success' => false, 'message' => 'chat_id is required']));
            return $response->withStatus(400);
        }
        $existing = $this->repository->getByChatId($chatId);
        if ($existing) {
            $response->getBody()->write(json_encode(['success' => false, 'message' => 'Chat already exists']));
            return $response->withStatus(409);
        }
        $id = $this->repository->add($body);
        $response->getBody()->write(json_encode(['success' => true, 'id' => $id]));
        return $response->withStatus(201);
    }

    /**
     * PUT /api/chats/{id} - Update a chat.
     */
    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = (int) ($args['id'] ?? 0);
        if ($id <= 0) {
            return $response->withStatus(404);
        }
        $body = $request->getParsedBody() ?? [];
        $ok = $this->repository->update($id, $body);
        if (!$ok) {
            return $response->withStatus(404);
        }
        $response->getBody()->write(json_encode(['success' => true]));
        return $response;
    }

    /**
     * DELETE /api/chats/{id} - Remove a chat.
     */
    public function delete(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = (int) ($args['id'] ?? 0);
        if ($id <= 0) {
            return $response->withStatus(404);
        }
        $ok = $this->repository->delete($id);
        if (!$ok) {
            return $response->withStatus(404);
        }
        $response->getBody()->write(json_encode(['success' => true]));
        return $response;
    }
}
