<?php

declare(strict_types=1);

use App\Chats\ChatsController;
use App\Chats\ChatsRepository;
use App\Telegram\WebhookController;
use Slim\Factory\AppFactory;
use Slim\Routing\RouteCollectorProxy;

require __DIR__ . '/../vendor/autoload.php';

$basePath = dirname(__DIR__, 2);
$envPath = $basePath . '/.env';
if (file_exists($envPath)) {
    $dotenv = Dotenv\Dotenv::createImmutable($basePath);
    $dotenv->load();
}

$dbPath = $_ENV['DATABASE_PATH'] ?? $basePath . '/data/app.db';
$dbPath = str_starts_with($dbPath, '/') ? $dbPath : $basePath . '/' . $dbPath;

$dbFactory = require __DIR__ . '/../config/database.php';
$pdo = $dbFactory($dbPath);

// Run migrations
$migrationsDir = __DIR__ . '/../migrations';
foreach (glob($migrationsDir . '/*.sql') ?: [] as $migration) {
    $pdo->exec(file_get_contents($migration));
}

$app = AppFactory::create();
$app->addBodyParsingMiddleware();
$app->addErrorMiddleware(true, true, true);

$app->add(function ($request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
});

$app->options('/{routes:.+}', function ($request, $response) {
    return $response;
});

$app->group('/api', function (RouteCollectorProxy $group) use ($pdo) {
    $chatsRepo = new ChatsRepository($pdo);
    $chatsController = new ChatsController($chatsRepo);

    $group->get('/chats', fn($req, $res) => $chatsController->list($req, $res, []));
    $group->post('/chats', fn($req, $res) => $chatsController->create($req, $res, []));
    $group->put('/chats/{id}', fn($req, $res, $args) => $chatsController->update($req, $res, $args));
    $group->delete('/chats/{id}', fn($req, $res, $args) => $chatsController->delete($req, $res, $args));
    $group->post('/telegram/webhook[/{secret}]', function ($req, $res, $args) use ($pdo) {
        $controller = new WebhookController($pdo);
        return $controller->handle($req, $res, $args);
    });
})->add(\App\Middleware\JsonMiddleware::class);

// SPA fallback: serve static files from dist/ or index.html
$app->get('/{path:.*}', function ($request, $response) {
    $uri = $request->getUri()->getPath();
    $distDir = realpath(__DIR__ . '/dist') ?: __DIR__ . '/dist';
    $filePath = $distDir . '/' . ltrim(str_replace('..', '', $uri), '/');
    $realPath = realpath($filePath);
    if ($uri !== '/' && $uri !== '' && $realPath && is_file($realPath) && str_starts_with($realPath, $distDir)) {
        $content = file_get_contents($realPath);
        $response->getBody()->write($content);
        $ext = pathinfo($realPath, PATHINFO_EXTENSION);
        $types = ['js' => 'application/javascript', 'css' => 'text/css', 'ico' => 'image/x-icon', 'svg' => 'image/svg+xml'];
        return $response->withHeader('Content-Type', $types[$ext] ?? 'application/octet-stream');
    }
    $indexPath = $distDir . '/index.html';
    if (file_exists($indexPath)) {
        $response->getBody()->write(file_get_contents($indexPath));
        return $response->withHeader('Content-Type', 'text/html');
    }
    return $response->withStatus(404);
});

$app->run();
