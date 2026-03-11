<?php

declare(strict_types=1);

namespace App\Telegram;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class TelegramClient
{
    private const API_BASE = 'https://api.telegram.org/bot';

    private Client $httpClient;

    public function __construct(
        private string $botToken,
        ?Client $httpClient = null
    ) {
        $this->httpClient = $httpClient ?? new Client(['timeout' => 30, 'verify' => false]);
    }

    /**
     * Send a message to a chat.
     *
     * @param int|string $chatId
     * @param string $text
     * @param array $options parse_mode, disable_web_page_preview, etc.
     * @return array|null Response from Telegram API
     */
    public function sendMessage(int|string $chatId, string $text, array $options = []): ?array
    {
        $url = self::API_BASE . $this->botToken . '/sendMessage';

        try {
            $response = $this->httpClient->post($url, [
                'json' => array_merge([
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'Markdown'
                ], $options),
                'http_errors' => false,
            ]);

            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            return $data['ok'] ? $data : null;
        } catch (GuzzleException $e) {
            
            return null;
        }
    }

    /**
     * Get updates (for long polling).
     *
     * @param int $offset Update ID to start from
     * @param int $timeout Long polling timeout in seconds
     * @return array List of updates
     */
    public function getUpdates(int $offset = 0, int $timeout = 60): array
    {
        $url = self::API_BASE . $this->botToken . '/getUpdates?' . http_build_query([
            'offset' => $offset,
            'timeout' => $timeout,
            'debug' => true,
            'allowed_updates' => ['message'],
        ]);

        try {
            $response = $this->httpClient->get($url, [
                'http_errors' => true,
            ]);

            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            return $data['ok'] ? ($data['result'] ?? []) : [];
        } catch (GuzzleException $e) {
            print_r($e->getMessage());
            return [];
        }
    }

    /**
     * Set webhook URL.
     */
    public function setWebhook(string $url): bool
    {
        $apiUrl = self::API_BASE . $this->botToken . '/setWebhook';

        try {
            $response = $this->httpClient->post($apiUrl, [
                'json' => ['url' => $url],
                'http_errors' => false,
            ]);
            $data = json_decode((string) $response->getBody(), true);
            return $data['ok'] ?? false;
        } catch (GuzzleException $e) {
            return false;
        }
    }

    /**
     * Delete webhook.
     */
    public function deleteWebhook(): bool
    {
        $apiUrl = self::API_BASE . $this->botToken . '/deleteWebhook';

        try {
            $response = $this->httpClient->post($apiUrl, ['http_errors' => false]);
            $data = json_decode((string) $response->getBody(), true);
            return $data['ok'] ?? false;
        } catch (GuzzleException $e) {
            return false;
        }
    }
}
