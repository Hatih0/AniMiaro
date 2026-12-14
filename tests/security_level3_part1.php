<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/models/OrderModel.php';
require __DIR__ . '/../app/models/User.php';

use app\models\OrderModel;
use app\models\User;
use flight\database\PdoWrapper;

$failures = [];
$databaseFile = __DIR__ . '/../app/database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$table = $pdo->query(
    "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'order_status_history'"
)->fetchColumn();
if ((int) $table !== 1) {
    $failures[] = 'La table order_status_history est absente.';
}

foreach (['password_reset_token', 'email_verification_token', 'audit_log'] as $securityTable) {
    $exists = $pdo->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = " . $pdo->quote($securityTable)
    )->fetchColumn();
    if ((int) $exists !== 1) {
        $failures[] = 'La table de sécurité ' . $securityTable . ' est absente.';
    }
}

$userColumns = $pdo->query('PRAGMA table_info(user)')
    ->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('email_verified_at', $userColumns, true)) {
    $failures[] = 'La colonne email_verified_at est absente.';
}
if (!in_array('pending_email', $userColumns, true)) {
    $failures[] = 'La colonne pending_email est absente.';
}

$historyColumns = $pdo->query('PRAGMA table_info(order_status_history)')
    ->fetchAll(PDO::FETCH_COLUMN, 1);
$requiredColumns = ['order_id', 'old_status', 'new_status', 'changed_by', 'changed_at'];
foreach ($requiredColumns as $column) {
    if (!in_array($column, $historyColumns, true)) {
        $failures[] = 'La colonne d’historique ' . $column . ' est absente.';
    }
}

$sensitiveNames = array_filter($historyColumns, static function (string $column): bool {
    return stripos($column, 'password') !== false
        || stripos($column, 'token') !== false;
});
if ($sensitiveNames !== []) {
    $failures[] = 'Une donnée sensible est présente dans le schéma d’historique.';
}

$transitions = OrderModel::getAllowedStatusTransitions();
if (!in_array('cancelled', $transitions['draft'], true)) {
    $failures[] = 'L’annulation d’un brouillon n’est pas autorisée.';
}
if (!in_array('delivered', $transitions['validated'], true)) {
    $failures[] = 'Le passage de validée à livrée n’est pas autorisé.';
}
if (!in_array('cancelled', $transitions['validated'], true)) {
    $failures[] = 'L’annulation d’une commande validée n’est pas autorisée.';
}
if ($transitions['delivered'] !== [] || $transitions['cancelled'] !== []) {
    $failures[] = 'Une commande livrée ou annulée doit être finale.';
}

$tempDatabase = __DIR__ . '/security-level3-test.sqlite';
if (!copy($databaseFile, $tempDatabase)) {
    $failures[] = 'Impossible de créer la copie SQLite du test de sécurité.';
} else {
    $testDb = new PdoWrapper('sqlite:' . $tempDatabase);
    $testDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $testUser = new User($testDb);

    if ($testUser->requestPasswordReset('adresse-inconnue@example.invalid') !== null) {
        $failures[] = 'Une adresse inconnue ne doit pas révéler l’existence d’un compte.';
    }

    $knownEmail = 'client1@gmail.com';
    $knownUser = $testUser->findByEmail($knownEmail);
    if ($knownUser === null) {
        $failures[] = 'Le compte client de test est absent.';
    } else {
        $rateLimitToken1 = $testUser->requestPasswordReset($knownEmail);
        $rateLimitToken2 = $testUser->requestPasswordReset($knownEmail);
        $rateLimitToken3 = $testUser->requestPasswordReset($knownEmail);
        $rateLimitToken4 = $testUser->requestPasswordReset($knownEmail);
        if ($rateLimitToken1 === null || $rateLimitToken2 === null || $rateLimitToken3 === null) {
            $failures[] = 'Les trois premières demandes de réinitialisation doivent être acceptées.';
        }
        if ($rateLimitToken4 !== null) {
            $failures[] = 'La quatrième demande rapprochée doit être limitée.';
        }

        $resetToken = $testUser->issueToken('password_reset_token', (int) $knownUser['id'], 1);
        if (!$testUser->resetPassword($resetToken, 'NouveauMotDePasse123')) {
            $failures[] = 'Un jeton de réinitialisation valide doit être accepté.';
        }
        if ($testUser->resetPassword($resetToken, 'SecondMotDePasse123')) {
            $failures[] = 'Un jeton déjà utilisé doit être refusé.';
        }

        $expiredToken = $testUser->issueToken('password_reset_token', (int) $knownUser['id'], 1);
        $testDb->runQuery(
            "UPDATE password_reset_token SET expires_at = datetime('now', '-1 hour') WHERE token_hash = ?",
            [hash('sha256', $expiredToken)]
        );
        if ($testUser->resetPassword($expiredToken, 'MotDePasseExpire123')) {
            $failures[] = 'Un jeton expiré doit être refusé.';
        }

        $emailToken = $testUser->issueToken('email_verification_token', (int) $knownUser['id'], 24);
        if (!$testUser->verifyEmailToken($emailToken)) {
            $failures[] = 'Un jeton de vérification valide doit être accepté.';
        }
        if ($testUser->verifyEmailToken($emailToken)) {
            $failures[] = 'Un jeton de vérification déjà utilisé doit être refusé.';
        }

        $pendingEmail = 'nouvelle-adresse@example.invalid';
        $changeToken = $testUser->requestEmailChange((int) $knownUser['id'], $pendingEmail);
        if ($changeToken === null) {
            $failures[] = 'Une adresse e-mail valide doit pouvoir être demandée pour changement.';
        } elseif (!$testUser->verifyEmailToken($changeToken)) {
            $failures[] = 'La confirmation du changement d’e-mail doit être acceptée.';
        } else {
            $updatedUser = $testUser->findById((int) $knownUser['id']);
            if (($updatedUser['email'] ?? '') !== $pendingEmail || !empty($updatedUser['pending_email'])) {
                $failures[] = 'Le changement d’e-mail doit remplacer l’ancien e-mail après validation uniquement.';
            }
        }
    }
    unset($testDb);
    gc_collect_cycles();
    @unlink($tempDatabase);
}

if ($failures !== []) {
    echo "ECHEC\n";
    foreach ($failures as $failure) {
        echo '- ' . $failure . PHP_EOL;
    }
    exit(1);
}

echo "SUCCES\n";
echo "- Historique des statuts conforme.\n";
echo "- Transitions refusées aux statuts finaux.\n";
echo "- Aucun champ mot de passe ou jeton dans l’historique.\n";
