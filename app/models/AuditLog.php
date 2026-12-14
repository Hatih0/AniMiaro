<?php

namespace app\models;

use flight\database\PdoWrapper;

class AuditLog
{
    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function record(string $action, ?int $actorId = null, ?string $targetType = null, ?int $targetId = null, ?string $details = null): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $this->db->runQuery(
            'INSERT INTO audit_log (actor_user_id, action, target_type, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)',
            [$actorId, $action, $targetType, $targetId, $details, is_string($ip) ? substr($ip, 0, 45) : null]
        );
    }

    public function latest(int $page, array $filters): array
    {
        $where = [];
        $params = [];
        if ($filters['action'] !== '') { $where[] = 'l.action = ?'; $params[] = $filters['action']; }
        if ($filters['user'] !== '') {
            $where[] = '(u.username LIKE ? OR CAST(l.actor_user_id AS TEXT) = ?)';
            $params[] = '%' . $filters['user'] . '%'; $params[] = $filters['user'];
        }
        if ($filters['from'] !== '') { $where[] = "date(l.created_at) >= date(?)"; $params[] = $filters['from']; }
        if ($filters['to'] !== '') { $where[] = "date(l.created_at) <= date(?)"; $params[] = $filters['to']; }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->db->runQuery('SELECT COUNT(*) AS total FROM audit_log l LEFT JOIN user u ON u.id = l.actor_user_id' . $clause, $params)->fetch();
        $limit = 25;
        $rows = $this->db->runQuery(
            'SELECT l.*, u.username FROM audit_log l LEFT JOIN user u ON u.id = l.actor_user_id' . $clause . ' ORDER BY l.id DESC LIMIT ? OFFSET ?',
            array_merge($params, [$limit, ($page - 1) * $limit])
        )->fetchAll();
        return ['rows' => $rows, 'total' => (int) ($count['total'] ?? 0), 'pages' => max(1, (int) ceil(((int) ($count['total'] ?? 0)) / $limit))];
    }
}
