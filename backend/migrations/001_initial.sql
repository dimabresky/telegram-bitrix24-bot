-- Chats table: each row has full settings for one chat
CREATE TABLE IF NOT EXISTS chats (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    chat_id TEXT NOT NULL DEFAULT '',
    name TEXT DEFAULT '',
    bitrix_webhook_url TEXT NOT NULL DEFAULT '',
    telegram_bot_token TEXT NOT NULL DEFAULT '',
    creator_id INTEGER NOT NULL DEFAULT 0,
    responsible_id INTEGER NOT NULL DEFAULT 0,
    auditor_ids TEXT NOT NULL DEFAULT '',
    group_id INTEGER NULL,
    quick_create_enabled INTEGER NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(chat_id)
);

CREATE INDEX IF NOT EXISTS idx_chats_chat_id ON chats(chat_id);

-- Conversation states for dialog flow
CREATE TABLE IF NOT EXISTS conversation_states (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    telegram_user_id INTEGER NOT NULL,
    chat_id INTEGER NOT NULL,
    command TEXT NOT NULL,
    state TEXT NOT NULL,
    title TEXT DEFAULT '',
    description TEXT DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(telegram_user_id, chat_id)
);

CREATE INDEX IF NOT EXISTS idx_conversation_user_chat ON conversation_states(telegram_user_id, chat_id);
