<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/models/User.php';

use app\models\User;
use flight\database\PdoWrapper;

$db = new PdoWrapper('sqlite::memory:');
$db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE)');
$db->exec('CREATE TABLE user (id INTEGER PRIMARY KEY, username TEXT NOT NULL, email TEXT NOT NULL, password TEXT NOT NULL, nom TEXT NOT NULL, prenom TEXT, telephone TEXT, adresse TEXT, role_id INTEGER NOT NULL, deleted_at DATETIME)');
$db->exec("INSERT INTO role (id, name) VALUES (1, 'client'), (2, 'admin')");
$db->exec("INSERT INTO user (id, username, email, password, nom, role_id) VALUES (7, 'sam', 'sam@example.test', 'hash', 'Ancien nom', 1)");

$model = new User($db);
if (!$model->updateProfile(7, 'Nouveau nom', 'nouveau@example.test', 'admin')) {
    throw new RuntimeException('La mise à jour du profil a échoué.');
}
$row = $db->query('SELECT nom, email, role_id FROM user WHERE id = 7')->fetch(PDO::FETCH_ASSOC);
if ($row['nom'] !== 'Nouveau nom' || $row['email'] !== 'nouveau@example.test' || (int) $row['role_id'] !== 1) {
    throw new RuntimeException('Échec: le rôle a été modifié depuis la mise à jour du profil.');
}

echo "OK: nom et e-mail modifiés, rôle inchangé malgré le champ role falsifié." . PHP_EOL;
