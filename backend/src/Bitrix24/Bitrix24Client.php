<?php

declare(strict_types=1);

namespace App\Bitrix24;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class Bitrix24Client
{
    private Client $httpClient;

    public function __construct(
        private string $webhookBaseUrl,
        ?Client $httpClient = null
    ) {
        $this->httpClient = $httpClient ?? new Client(['timeout' => 30, 'verify' => false]);
        $baseUrl = rtrim($webhookBaseUrl, '/');
        if (!str_ends_with($baseUrl, '/')) {
            $baseUrl .= '/';
        }
        $this->webhookBaseUrl = $baseUrl;
    }

    /**
     * Create a task in Bitrix24.
     *
     * @param array{title: string, description: string, creatorId: int, responsibleId: int, auditorIds?: int[], groupId?: int|null} $task
     * @return array{id: int, link?: string}|null
     * @throws Bitrix24Exception
     */
    public function createTask(array $task): ?array
    {
        // Bitrix24 webhook uses UPPER_CASE field names
        $fields = [
            'TITLE' => $task['title'],
            'DESCRIPTION' => $task['description'] ?? '',
            'CREATED_BY' => (int) $task['creatorId'],
            'RESPONSIBLE_ID' => (int) $task['responsibleId'],
        ];

        if (!empty($task['auditorIds'])) {
            $fields['AUDITORS'] = array_map('intval', (array) $task['auditorIds']);
        }

        if (!empty($task['groupId'])) {
            $fields['GROUP_ID'] = (int) $task['groupId'];
        }

        $url = $this->webhookBaseUrl . 'tasks.task.add';

        try {
            $response = $this->httpClient->post($url, [
                'json' => ['fields' => $fields],
                'http_errors' => false,
            ]);

            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            if ($response->getStatusCode() !== 200) {
                throw new Bitrix24Exception(
                    $data['error']['message'] ?? 'Unknown Bitrix24 error',
                    $response->getStatusCode()
                );
            }

            if (isset($data['error'])) {
                throw new Bitrix24Exception(
                    $data['error_description'] ?? $data['error']['message'] ?? 'Bitrix24 API error',
                    400
                );
            }

            $item = $data['result']['item'] ?? $data['result']['task'] ?? null;
            if (!$item) {
                return null;
            }

            $id = $item['id'] ?? null;
            $link = $item['link'] ?? null;

            return $id ? ['id' => (int) $id, 'link' => $link] : null;
        } catch (GuzzleException $e) {
            throw new Bitrix24Exception($e->getMessage(), 0, $e);
        }
    }
}
