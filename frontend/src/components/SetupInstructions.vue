<template>
  <div class="card bg-base-100 shadow-xl mt-6">
    <div class="card-body">
      <h2 class="card-title">Инструкция по настройке</h2>

      <div class="prose max-w-none">
        <h3 class="text-lg font-semibold mt-4">Telegram</h3>
        <ol class="list-decimal list-inside space-y-2">
          <li>Создайте чат (группу или супергруппу) в Telegram</li>
          <li>Создайте бота через <a href="https://t.me/BotFather" target="_blank" rel="noopener" class="link">@BotFather</a>: /newbot</li>
          <li>Отключите Privacy Mode: /setprivacy → Disable (чтобы бот видел все сообщения в группе)</li>
          <li>Добавьте команды: /setcommands → вставьте список:
            <pre class="bg-base-200 p-2 rounded mt-1 text-sm overflow-x-auto">task - Add new task
bug - Bug report
feature - New feature
cancel - Remove creation of task</pre>
          </li>
          <li>Добавьте бота в чат с правами администратора</li>
          <li>Получите Chat ID: напишите в чат любое сообщение, затем вызовите getUpdates у бота или используйте @userinfobot</li>
        </ol>

        <h3 class="text-lg font-semibold mt-4">Bitrix24</h3>
        <ol class="list-decimal list-inside space-y-2">
          <li>Перейдите: Разработчикам → Другое → Входящий webhook</li>
          <li>Создайте webhook, скопируйте URL (формат: https://ваш-портал.bitrix24.ru/rest/1/код/)</li>
          <li>Узнайте ID пользователей: REST API → user.get или через интерфейс</li>
        </ol>

        <h3 class="text-lg font-semibold mt-4">Использование бота</h3>
        <p class="mt-2">
          <strong>Диалоговый режим:</strong> /task, /bug, /feature → введите название → описание → подтвердите.
        </p>
        <p class="mt-2">
          <strong>Быстрое создание</strong> (если включено для чата): одна строка создаёт задачу без подтверждения:
        </p>
        <pre class="bg-base-200 p-2 rounded mt-1 text-sm overflow-x-auto">task: Название задачи
bug: Название бага
feature: Описание фичи

С описанием (на новой строке):
task: Название
Описание задачи</pre>

        <h3 class="text-lg font-semibold mt-4">Получение обновлений</h3>
        <p class="mt-2">
          <strong>Webhook</strong> (рекомендуется для продакшена): установите webhook на
          <code class="bg-base-200 px-1 rounded">{{ webhookUrl }}</code>
        </p>
        <p class="mt-2">
          <strong>Long Polling</strong> (для разработки): запустите
          <code class="bg-base-200 px-1 rounded">php backend/bin/poll-telegram.php</code>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const webhookUrl = computed(() => {
  if (typeof window === 'undefined') return 'https://your-domain.com/api/telegram/webhook'
  return window.location.origin + '/api/telegram/webhook'
})
</script>
