<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
require __DIR__ . '/../partials/admin-header.php';
?>
<main class="dashboard-main"><h2>Journal des actions sensibles</h2>
<form method="get" action="/admin/journal"><label>Action <input name="action" value="<?= $escape($filters['action']) ?>"></label><label>Utilisateur ou ID <input name="user" value="<?= $escape($filters['user']) ?>"></label><label>Du <input type="date" name="from" value="<?= $escape($filters['from']) ?>"></label><label>Au <input type="date" name="to" value="<?= $escape($filters['to']) ?>"></label><button>Filtrer</button></form>
<table><thead><tr><th>Date</th><th>Action</th><th>Utilisateur</th><th>Cible</th><th>Détails</th><th>IP</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><?= $escape($row['created_at']) ?></td><td><?= $escape($row['action']) ?></td><td><?= $escape($row['username'] ?? ('ID ' . ($row['actor_user_id'] ?? 'inconnu'))) ?></td><td><?= $escape(($row['target_type'] ?? '') . ' ' . ($row['target_id'] ?? '')) ?></td><td><?= $escape($row['details'] ?? '') ?></td><td><?= $escape($row['ip_address'] ?? '') ?></td></tr><?php endforeach; ?></tbody></table>
<nav><?php if ($page > 1): ?><a href="?<?= http_build_query($filters + ['page' => $page - 1]) ?>">Précédent</a><?php endif; ?> Page <?= (int) $page ?> / <?= (int) $pages ?> <?php if ($page < $pages): ?><a href="?<?= http_build_query($filters + ['page' => $page + 1]) ?>">Suivant</a><?php endif; ?></nav></main>
