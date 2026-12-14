<?php

$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$columns = $pdo->query('PRAGMA table_info(user)')->fetchAll(PDO::FETCH_ASSOC);
if (!in_array('email_verified_at', array_column($columns, 'name'), true)) {
    $pdo->exec('ALTER TABLE user ADD COLUMN email_verified_at DATETIME');
}
$columns = $pdo->query('PRAGMA table_info(user)')->fetchAll(PDO::FETCH_ASSOC);
if (!in_array('pending_email', array_column($columns, 'name'), true)) {
    $pdo->exec('ALTER TABLE user ADD COLUMN pending_email TEXT');
}
$pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_token (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, token_hash TEXT NOT NULL UNIQUE, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, used_at DATETIME, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE)");
$pdo->exec('CREATE INDEX IF NOT EXISTS password_reset_user_created_idx ON password_reset_token(user_id, created_at)');
$pdo->exec("CREATE TABLE IF NOT EXISTS email_verification_token (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, token_hash TEXT NOT NULL UNIQUE, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, used_at DATETIME, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE)");
$pdo->exec("CREATE TABLE IF NOT EXISTS audit_log (id INTEGER PRIMARY KEY AUTOINCREMENT, actor_user_id INTEGER, action TEXT NOT NULL, target_type TEXT, target_id INTEGER, details TEXT, ip_address TEXT, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (actor_user_id) REFERENCES user(id) ON DELETE SET NULL)");
$pdo->exec('CREATE INDEX IF NOT EXISTS audit_log_created_idx ON audit_log(created_at DESC)');
$pdo->exec('CREATE INDEX IF NOT EXISTS audit_log_action_idx ON audit_log(action)');
$pdo->exec('UPDATE user SET email_verified_at = CURRENT_TIMESTAMP WHERE email_verified_at IS NULL');
echo "Migration sécurité partie 1 terminée.\n";
