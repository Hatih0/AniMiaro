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
            'SELECT u.id, u.username, u.email, u.password, u.nom, u.prenom, u.telephone, u.adresse, r.name AS type, u.created_at FROM user u JOIN role r ON r.id = u.role_id WHERE u.username = ? AND u.deleted_at IS NULL',
            [$username]
        );
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, u.email, r.name AS type, u.created_at FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ? AND u.deleted_at IS NULL',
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

    public function usernameExists(string $username): bool
    {
        return (bool) $this->db->runQuery('SELECT 1 FROM user WHERE username = ? LIMIT 1', [$username])->fetch();
    }

    public function emailExists(string $email): bool
    {
        return (bool) $this->db->runQuery('SELECT 1 FROM user WHERE email = ? LIMIT 1', [$email])->fetch();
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

    public function getLastInsert(): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, r.name AS type, u.created_at FROM user u JOIN role r ON r.id = u.role_id ORDER BY u.id DESC LIMIT 1'
        );
        $user = $statement->fetch();

        return $user ?: null;
    }
}
