# Telegram → Bitrix24 Task Bot

Веб-сервис для автоматизации создания задач в Bitrix24 из Telegram чата.

## Требования

- PHP 8.1+
- Composer
- Node.js 18+ (для сборки frontend)
- SQLite

## Установка

### 1. Клонирование и зависимости

```bash
cd telegram-bitrix24-bot
composer install --working-dir=backend
cd frontend && npm install && npm run build
```

### 2. Настройка окружения

Скопируйте `.env.example` в `.env` и при необходимости измените:

```env
DATABASE_PATH=data/app.db
TELEGRAM_WEBHOOK_SECRET=your_secret  # опционально, для защиты webhook
```

### 3. Запуск

**Вариант A: Встроенный PHP-сервер (разработка)**

```bash
cd backend/public
php -S localhost:8081
```

Откройте http://localhost:8081

> Если порт занят или заблокирован, попробуйте другой: `php -S localhost:3000` или `php -S localhost:9000`

**Вариант B: Apache/Nginx**

Настройте виртуальный хост с document root на `backend/public/`.

## Настройка Telegram

1. Создайте чат (группу) в Telegram
2. Создайте бота через [@BotFather](https://t.me/BotFather): `/newbot`
3. Отключите Privacy Mode: `/setprivacy` → Disable
4. Добавьте команды через `/setcommands`:
   ```
   task - Add new task
   bug - Bug report
   feature - New feature
   cancel - Remove creation of task
   ```
5. Добавьте бота в чат с правами администратора
6. Получите Chat ID (напишите в чат, затем `getUpdates` или @userinfobot)

## Настройка Bitrix24

1. Разработчикам → Другое → Входящий webhook
2. Создайте webhook, скопируйте URL
3. Узнайте ID пользователей (REST API `user.get` или интерфейс)

## Добавление чата

Откройте веб-интерфейс и добавьте чат: укажите Chat ID, Bitrix24 webhook URL, токен бота, ID постановщика и ответственного. Каждый чат настраивается отдельно — можно использовать разные Bitrix24 порталы для разных чатов.

## Получение обновлений от Telegram

### Webhook (продакшен)

Установите webhook на ваш URL:

```
https://your-domain.com/api/telegram/webhook
```

С секретом (если задан `TELEGRAM_WEBHOOK_SECRET`):

```
https://your-domain.com/api/telegram/webhook/your_secret
```

### Long Polling (разработка)

Когда webhook недоступен (локальный сервер без HTTPS):

```bash
php backend/bin/poll-telegram.php
```

#### Запуск polling в фоне

**Linux / macOS**

```bash
# В фоне с nohup (логи в poll-telegram.log)
nohup php backend/bin/poll-telegram.php > poll-telegram.log 2>&1 &

# Через screen (можно отключиться и вернуться)
screen -S telegram-poll
php backend/bin/poll-telegram.php
# Ctrl+A, D — отключиться; screen -r telegram-poll — вернуться

# Через tmux
tmux new -s telegram-poll
php backend/bin/poll-telegram.php
# Ctrl+B, D — отключиться; tmux attach -t telegram-poll — вернуться
```

**Windows (PowerShell)**

```powershell
# Запуск в фоне (новое окно)
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$PWD'; php backend/bin/poll-telegram.php" -WindowStyle Minimized

# Скрытый запуск (без окна)
Start-Process php -ArgumentList "backend/bin/poll-telegram.php" -WindowStyle Hidden -WorkingDirectory $PWD
```

**systemd (Linux, production)**

Создайте `/etc/systemd/system/telegram-poll.service`:

```ini
[Unit]
Description=Telegram Bot Polling
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/path/to/telegram-bitrix24-bot
ExecStart=/usr/bin/php backend/bin/poll-telegram.php
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable telegram-poll
sudo systemctl start telegram-poll
sudo systemctl status telegram-poll
```

## Использование бота

### Несколько чатов

Добавьте чаты в разделе «Чаты Telegram» в веб-интерфейсе. У каждого чата свои настройки: Bitrix24 webhook, токен бота, ответственный, постановщик, группа. Входящие сообщения обрабатываются по настройкам того чата, из которого они пришли.

### Диалоговый режим

1. Введите `/task`, `/bug` или `/feature` в чат
2. Бот запросит название задачи
3. Введите описание
4. Подтвердите: `да`, `yes`, `ок` или `верно`
5. Задача создаётся в Bitrix24, бот отправляет ссылку

Для отмены в любой момент: `/cancel`

### Быстрое создание (автоматизация)

Если для чата включено «Быстрое создание», одна строка создаёт задачу без подтверждения:

```
task: Название задачи
bug: Описание бага
feature: Описание фичи
```

С описанием (на новой строке):

```
task: Название
Описание задачи
```

Для каждого чата можно задать ответственного, постановщика (Bitrix24) и группу — задачи будут создаваться в нужный проект.

## Структура проекта

```
telegram-bitrix24-bot/
├── backend/          # PHP Slim API
├── frontend/         # Vue 3 + DaisyUI
├── data/             # SQLite БД
└── .env
```

## Деплой

Продакшен-развёртывание выполняется через [Dokploy](https://dokploy.com).

## API

| Метод | Путь | Описание |
|-------|------|----------|
| GET | /api/chats | Список чатов |
| POST | /api/chats | Добавить чат |
| PUT | /api/chats/{id} | Обновить чат |
| DELETE | /api/chats/{id} | Удалить чат |
| POST | /api/telegram/webhook | Webhook от Telegram |
