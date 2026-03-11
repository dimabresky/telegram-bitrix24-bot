import axios from 'axios'

const api = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
  },
})

/**
 * Composable for Telegram chats API.
 * @returns {Object} API methods for chats CRUD
 */
export function useChatsApi() {
  const getChats = async () => {
    const { data } = await api.get('/chats')
    return data
  }

  const addChat = async (chat) => {
    const { data } = await api.post('/chats', chat)
    return data
  }

  const updateChat = async (id, chat) => {
    await api.put(`/chats/${id}`, chat)
  }

  const deleteChat = async (id) => {
    await api.delete(`/chats/${id}`)
  }

  return {
    getChats,
    addChat,
    updateChat,
    deleteChat,
  }
}
