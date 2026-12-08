
<?php

$databaseDir = __DIR__ . '/../database';
$databaseFile = $databaseDir . '/database.sqlite';

$schemaFile = $databaseDir . '/schema.sql';
$seedFile = $databaseDir . '/seed.sql';

// Vérifier les extensions PDO
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    die("Erreur : le pilote PDO SQLite n'est pas activé.");
}

// Créer le dossier database s'il n'existe pas
if (!is_dir($databaseDir)) {
    mkdir($databaseDir, 0777, true);
}

// Ne pas écraser une base déjà initialisée
if (file_exists($databaseFile) && filesize($databaseFile) > 0) {
    die("La base de données existe déjà.");
}

try {

    // Création automatique du fichier SQLite
    $pdo = new PDO('sqlite:' . $databaseFile);

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Activer les clés étrangères
    $pdo->exec('PRAGMA foreign_keys = ON');

    // Vérifier les fichiers SQL
    if (!file_exists($schemaFile) || !file_exists($seedFile)) {
        throw new Exception("Fichier schema.sql ou seed.sql introuvable.");
    }

    // Lire les fichiers
    $schema = file_get_contents($schemaFile);
    $seed = file_get_contents($seedFile);

    // Exécuter les scripts
    $pdo->beginTransaction();

    $pdo->exec($schema);
    $pdo->exec($seed);

    $pdo->commit();

    echo "Base SQLite créée avec succès !";
    echo "<br>Données insérées avec succès !";

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Supprimer le fichier incomplet en cas d'échec
    if (file_exists($databaseFile)) {
        unlink($databaseFile);
    }

    die("Erreur : " . $e->getMessage());
}
