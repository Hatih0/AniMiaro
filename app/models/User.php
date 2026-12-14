<?php

namespace app\models;

use flight\database\PdoWrapper;

class User
{
    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function findByUsername(string $username): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, u.email, u.password, u.nom, u.prenom, u.telephone, u.adresse, r.name AS type, u.created_at FROM user u JOIN role r ON r.id = u.role_id WHERE u.username = ?',
            [$username]
        );
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, u.email, u.pending_email, r.name AS type, u.created_at FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ?',
            [$id]
        );
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function isAdmin(array $user): bool
    {
        return ($user['type'] ?? null) === 'admin';
    }

    public function verifyPassword(string $password, string $storedPassword): bool
    {
        return password_verify($password, $storedPassword);
    }

    public function authenticate(string $username, string $password): ?array
    {
        $user = $this->findByUsername($username);
        if ($user === null || !$this->verifyPassword($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function authenticateAdmin(string $username, string $password): ?array
    {
        $user = $this->authenticate($username, $password);
        return $user !== null && $this->isAdmin($user) ? $user : null;
    }

    public function usernameOrEmailExists(string $username, string $email): bool
    {
        $statement = $this->db->runQuery(
            'SELECT 1 FROM user WHERE username = ? OR email = ? LIMIT 1',
            [$username, $email]
        );

        return (bool) $statement->fetch();
    }

    public function register(array $data): int
    {
        $this->db->runQuery(
            "INSERT INTO user (username, email, password, nom, prenom, telephone, adresse, role_id) VALUES (?, ?, ?, ?, ?, ?, ?, (SELECT id FROM role WHERE name = 'client'))",
            [
                $data['username'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['nom'],
                $data['prenom'],
                $data['telephone'],
                $data['adresse'],
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function issueToken(string $table, int $userId, int $hours): string
    {
        if (!in_array($table, ['password_reset_token', 'email_verification_token'], true)) {
            throw new \InvalidArgumentException('Type de jeton invalide.');
        }
        $token = bin2hex(random_bytes(32));
        $this->db->runQuery("INSERT INTO {$table} (user_id, token_hash, expires_at) VALUES (?, ?, datetime('now', ?))", [$userId, hash('sha256', $token), '+' . $hours . ' hours']);
        return $token;
    }

    public function requestPasswordReset(string $email): ?string
    {
        $row = $this->db->runQuery('SELECT id FROM user WHERE email = ?', [$email])->fetch();
        if (!$row) { return null; }
        $recent = $this->db->runQuery("SELECT COUNT(*) AS total FROM password_reset_token WHERE user_id = ? AND created_at >= datetime('now', '-1 hour')", [(int) $row['id']])->fetch();
        if ((int) ($recent['total'] ?? 0) >= 3) { return null; }
        return $this->issueToken('password_reset_token', (int) $row['id'], 1);
    }

    public function resetPassword(string $token, string $password): bool
    {
        $row = $this->db->runQuery("SELECT id, user_id FROM password_reset_token WHERE token_hash = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP", [hash('sha256', $token)])->fetch();
        if (!$row) { return false; }
        $this->db->runQuery('UPDATE user SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $row['user_id']]);
        $this->db->runQuery("UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP WHERE id = ?", [(int) $row['id']]);
        $this->db->runQuery("UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL", [(int) $row['user_id']]);
        return true;
    }

    public function verifyEmailToken(string $token): bool
    {
        $row = $this->db->runQuery("SELECT id, user_id FROM email_verification_token WHERE token_hash = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP", [hash('sha256', $token)])->fetch();
        if (!$row) { return false; }
        $user = $this->db->runQuery('SELECT pending_email FROM user WHERE id = ?', [(int) $row['user_id']])->fetch();
        if (!empty($user['pending_email'])) {
            $this->db->runQuery(
                'UPDATE user SET email = ?, email_verified_at = CURRENT_TIMESTAMP, pending_email = NULL WHERE id = ?',
                [$user['pending_email'], (int) $row['user_id']]
            );
        } else {
            $this->db->runQuery('UPDATE user SET email_verified_at = CURRENT_TIMESTAMP WHERE id = ?', [(int) $row['user_id']]);
        }
        $this->db->runQuery('UPDATE email_verification_token SET used_at = CURRENT_TIMESTAMP WHERE id = ?', [(int) $row['id']]);
        return true;
    }

    public function requestEmailChange(int $userId, string $email): ?string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $exists = $this->db->runQuery(
            'SELECT id FROM user WHERE email = ? AND id <> ? LIMIT 1',
            [$email, $userId]
        )->fetch();
        if ($exists) {
            return null;
        }
        $this->db->runQuery(
            'UPDATE user SET pending_email = ? WHERE id = ?',
            [$email, $userId]
        );
        return $this->issueToken('email_verification_token', $userId, 24);
    }

    public function findByEmail(string $email): ?array
    {
        $row = $this->db->runQuery('SELECT id, email_verified_at FROM user WHERE email = ?', [$email])->fetch();
        return $row ?: null;
    }

    public function isEmailVerified(int $userId): bool
    {
        $row = $this->db->runQuery('SELECT email_verified_at FROM user WHERE id = ?', [$userId])->fetch();
        return !empty($row['email_verified_at']);
    }

    public function resendVerificationToken(int $userId): ?string
    {
        if ($this->isEmailVerified($userId)) { return null; }
        $row = $this->db->runQuery("SELECT COUNT(*) AS total FROM email_verification_token WHERE user_id = ? AND created_at >= datetime('now', '-1 hour')", [$userId])->fetch();
        if ((int) ($row['total'] ?? 0) >= 3) { return null; }
        return $this->issueToken('email_verification_token', $userId, 24);
    }

    public function getPreferences(int $userId): array
    {
        $row = $this->db->runQuery(
            'SELECT language, notifications FROM user_preference WHERE user_id = ?',
            [$userId]
        )->fetch();
        return [
            'language' => in_array($row['language'] ?? '', ['fr', 'mg'], true) ? $row['language'] : 'fr',
            'notifications' => (int) ($row['notifications'] ?? 1),
        ];
    }

    public function savePreferences(int $userId, string $language, bool $notifications): void
    {
        $this->db->runQuery(
            'INSERT INTO user_preference (user_id, language, notifications)
             VALUES (?, ?, ?)
             ON CONFLICT(user_id) DO UPDATE SET language = excluded.language, notifications = excluded.notifications',
            [$userId, in_array($language, ['fr', 'mg'], true) ? $language : 'fr', $notifications ? 1 : 0]
        );
    }

    public function getLastInsert(): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, r.name AS type, u.created_at FROM user u JOIN role r ON r.id = u.role_id ORDER BY u.id DESC LIMIT 1'
        );
        $user = $statement->fetch();

        return $user ?: null;
    }
}
