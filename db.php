<?php
session_start();

$databasePath = __DIR__ . '/database/choisehome.db';
$databaseDir = dirname($databasePath);
if (!is_dir($databaseDir)) {
    mkdir($databaseDir, 0777, true);
}

$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

function initialize_database(PDO $pdo): void
{
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Database schema file not found.');
    }

    $pdo->exec($schema);

    $adminEmail = 'admin@choicehome.com';
    $adminPassword = 'admin123';
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $adminEmail]);
    if (!$stmt->fetch()) {
        $insert = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (:full_name, :email, :phone, :password_hash, :role)');
        $insert->execute([
            ':full_name' => 'System Admin',
            ':email' => $adminEmail,
            ':phone' => '+94770000000',
            ':password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
            ':role' => 'admin',
        ]);
    }
}

initialize_database($pdo);
