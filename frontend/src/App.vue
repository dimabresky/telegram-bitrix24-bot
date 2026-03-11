<template>
  <div class="min-h-screen bg-base-200">
    <div class="navbar bg-base-100 shadow-lg">
      <div class="flex-1">
        <a class="btn btn-ghost text-xl">Telegram → Bitrix24 Task Bot</a>
      </div>
    </div>

    <main class="container mx-auto p-4 max-w-2xl">
      <div class="card bg-base-100 shadow-xl mt-4">
        <div class="card-body">
          <ChatsList />
        </div>
      </div>
      <SetupInstructions />
    </main>
  </div>
</template>

<script setup>
import ChatsList from './components/ChatsList.vue'
import SetupInstructions from './components/SetupInstructions.vue'
</script>
