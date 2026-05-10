@echo off
echo Creating chat_messages table...
php bin/console dbal:run-sql "CREATE TABLE IF NOT EXISTS chat_messages (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, session_id VARCHAR(255) NOT NULL, message TEXT NOT NULL, response TEXT NOT NULL, context VARCHAR(100) NULL, created_at DATETIME NOT NULL, INDEX idx_session (session_id), INDEX idx_user (user_id), INDEX idx_created (created_at), FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
echo Done!
pause
