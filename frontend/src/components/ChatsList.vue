<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h3 class="text-lg font-semibold">Чаты Telegram</h3>
      <button type="button" class="btn btn-sm btn-primary" @click="openAddModal">
        Добавить чат
      </button>
    </div>

    <p class="text-sm text-base-content/70">
      Добавьте чаты, из которых бот будет принимать команды. Бот обрабатывает сообщения только из добавленных чатов.
    </p>

    <div v-if="chats.length === 0" class="alert alert-warning">
      <span>Чаты не добавлены. Добавьте хотя бы один чат, чтобы бот начал принимать команды.</span>
    </div>

    <div v-else class="overflow-x-auto">
      <table class="table table-zebra">
        <thead>
          <tr>
            <th>Chat ID</th>
            <th>Название</th>
            <th>Быстрое создание</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="chat in chats" :key="chat.id">
            <td><code class="text-sm">{{ chat.chat_id }}</code></td>
            <td>{{ chat.name || '—' }}</td>
            <td>
              <span :class="chat.quick_create_enabled ? 'badge badge-success' : 'badge badge-ghost'">
                {{ chat.quick_create_enabled ? 'Вкл' : 'Выкл' }}
              </span>
            </td>
            <td>
              <span class="flex gap-1">
                <button type="button" class="btn btn-ghost btn-xs" @click="openEditModal(chat)">
                  Изменить
                </button>
                <button type="button" class="btn btn-ghost btn-xs text-error" @click="confirmDelete(chat)">
                  Удалить
                </button>
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Modal -->
    <dialog ref="modalRef" class="modal" @close="showModal = false">
      <div class="modal-box">
        <h3 class="font-bold text-lg">{{ editingId ? 'Редактировать чат' : 'Добавить чат' }}</h3>
        <form @submit.prevent="saveChat" class="space-y-3 mt-4">
          <div class="form-control">
            <label class="label">
              <span class="label-text">Chat ID *</span>
            </label>
            <input
              v-model="form.chat_id"
              type="text"
              placeholder="-1001234567890"
              class="input input-bordered w-full"
              :disabled="!!editingId"
              required
            />
            <label class="label">
              <span class="label-text-alt text-base-content/60"
                >ID чата. Узнать: @userinfobot или getUpdates</span
              >
            </label>
          </div>
          <div class="form-control">
            <label class="label">
              <span class="label-text">Название (опционально)</span>
            </label>
            <input
              v-model="form.name"
              type="text"
              placeholder="Команда разработки"
              class="input input-bordered w-full"
            />
          </div>
          <div class="form-control">
            <label class="label">
              <span class="label-text">Bitrix24 Webhook URL *</span>
            </label>
            <input
              v-model="form.bitrix_webhook_url"
              type="url"
              placeholder="https://your-company.bitrix24.ru/rest/1/xxx/"
              class="input input-bordered w-full"
              required
            />
          </div>
          <div class="form-control">
            <label class="label">
              <span class="label-text">Telegram Bot Token *</span>
            </label>
            <input
              v-model="form.telegram_bot_token"
              type="password"
              placeholder="123456789:ABCdef..."
              class="input input-bordered w-full"
              required
            />
          </div>
          <div class="form-control">
            <label class="label">
              <span class="label-text">ID ответственного (Bitrix24) *</span>
            </label>
            <input
              v-model.number="form.responsible_id"
              type="number"
              min="0"
              placeholder="1"
              class="input input-bordered w-full"
            />
          </div>
          <div class="form-control">
            <label class="label">
              <span class="label-text">ID постановщика (Bitrix24)</span>
            </label>
            <input
              v-model.number="form.creator_id"
              type="number"
              min="0"
              placeholder="1"
              class="input input-bordered w-full"
            />
          </div>
          <div class="form-control">
            <label class="label">
              <span class="label-text">ID наблюдателей (через ;)</span>
            </label>
            <input
              v-model="form.auditor_ids"
              type="text"
              placeholder="2;3;4"
              class="input input-bordered w-full"
            />
          </div>
          <div class="form-control">
            <label class="label">
              <span class="label-text">ID группы (опционально)</span>
            </label>
            <input
              v-model.number="form.group_id"
              type="number"
              min="0"
              placeholder=""
              class="input input-bordered w-full"
            />
          </div>
          <div class="form-control">
            <label class="label cursor-pointer justify-start gap-2">
              <input
                v-model="form.quick_create_enabled"
                type="checkbox"
                class="checkbox checkbox-sm"
              />
              <span class="label-text">Быстрое создание</span>
            </label>
            <label class="label">
              <span class="label-text-alt text-base-content/60"
                >Формат: «task: Название» или «bug: Название» — создание без подтверждения</span
              >
            </label>
          </div>
          <div class="modal-action">
            <button type="button" class="btn" @click="closeModal">Отмена</button>
            <button type="submit" class="btn btn-primary" :disabled="loading">
              {{ loading ? 'Сохранение...' : 'Сохранить' }}
            </button>
          </div>
        </form>
      </div>
      <form method="dialog" class="modal-backdrop">
        <button type="button" @click="closeModal">close</button>
      </form>
    </dialog>

    <!-- Delete confirmation -->
    <dialog ref="deleteModalRef" class="modal" @close="showDeleteModal = false">
      <div class="modal-box">
        <h3 class="font-bold text-lg">Удалить чат?</h3>
        <p class="py-4">
          Чат <code>{{ chatToDelete?.chat_id }}</code> будет удалён. Бот перестанет принимать
          сообщения из этого чата (если других чатов нет).
        </p>
        <div class="modal-action">
          <button type="button" class="btn" @click="closeDeleteModal">Отмена</button>
          <button type="button" class="btn btn-error" :disabled="loading" @click="doDelete">
            Удалить
          </button>
        </div>
      </div>
      <form method="dialog" class="modal-backdrop">
        <button type="button" @click="closeDeleteModal">close</button>
      </form>
    </dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, nextTick } from 'vue'
import { useChatsApi } from '../composables/useChatsApi'

const { getChats, addChat, updateChat, deleteChat } = useChatsApi()
const chats = ref([])
const loading = ref(false)
const showModal = ref(false)
const showDeleteModal = ref(false)
const editingId = ref(null)
const chatToDelete = ref(null)
const modalRef = ref(null)
const deleteModalRef = ref(null)

const form = reactive({
  chat_id: '',
  name: '',
  bitrix_webhook_url: '',
  telegram_bot_token: '',
  responsible_id: null,
  creator_id: null,
  auditor_ids: '',
  group_id: null,
  quick_create_enabled: false,
})

const load = async () => {
  try {
    chats.value = await getChats()
  } catch (e) {
    console.error('Failed to load chats', e)
  }
}

const openAddModal = () => {
  editingId.value = null
  Object.assign(form, {
    chat_id: '',
    name: '',
    bitrix_webhook_url: '',
    telegram_bot_token: '',
    responsible_id: null,
    creator_id: null,
    auditor_ids: '',
    group_id: null,
    quick_create_enabled: false,
  })
  showModal.value = true
  nextTick(() => modalRef.value?.showModal?.())
}

const openEditModal = (chat) => {
  editingId.value = chat.id
  Object.assign(form, {
    chat_id: chat.chat_id,
    name: chat.name || '',
    bitrix_webhook_url: chat.bitrix_webhook_url || '',
    telegram_bot_token: chat.telegram_bot_token || '',
    responsible_id: chat.responsible_id ?? null,
    creator_id: chat.creator_id ?? null,
    auditor_ids: chat.auditor_ids || '',
    group_id: chat.group_id ?? null,
    quick_create_enabled: !!chat.quick_create_enabled,
  })
  showModal.value = true
  nextTick(() => modalRef.value?.showModal?.())
}

const closeModal = () => {
  modalRef.value?.close?.()
  showModal.value = false
}

const saveChat = async () => {
  loading.value = true
  try {
    const payload = {
      chat_id: form.chat_id.trim(),
      name: form.name.trim(),
      bitrix_webhook_url: form.bitrix_webhook_url.trim(),
      telegram_bot_token: form.telegram_bot_token || '',
      responsible_id: form.responsible_id || null,
      creator_id: form.creator_id || null,
      auditor_ids: form.auditor_ids.trim(),
      group_id: form.group_id || null,
      quick_create_enabled: form.quick_create_enabled,
    }
    if (editingId.value) {
      await updateChat(editingId.value, payload)
    } else {
      await addChat(payload)
    }
    await load()
    closeModal()
  } catch (e) {
    console.error('Failed to save chat', e)
    alert(e.response?.data?.message || 'Ошибка сохранения')
  } finally {
    loading.value = false
  }
}

const confirmDelete = (chat) => {
  chatToDelete.value = chat
  showDeleteModal.value = true
  nextTick(() => deleteModalRef.value?.showModal?.())
}

const closeDeleteModal = () => {
  deleteModalRef.value?.close?.()
  showDeleteModal.value = false
  chatToDelete.value = null
}

const doDelete = async () => {
  if (!chatToDelete.value) return
  loading.value = true
  try {
    await deleteChat(chatToDelete.value.id)
    await load()
    closeDeleteModal()
  } catch (e) {
    console.error('Failed to delete chat', e)
    alert(e.response?.data?.message || 'Ошибка удаления')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
