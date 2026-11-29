<?php
require_once __DIR__ . '/config/db.php';
$email = 'superadmin@tontine.com';
$hash = password_hash('Super1234', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $pdo->prepare("UPDATE users SET password=?, role='superadmin', statut='actif' WHERE email=?")->execute([$hash, $email]);
    echo "Mis à jour";
} else {
    $pdo->prepare("INSERT INTO users (nom, email, telephone, password, role, statut) VALUES ('Super Admin', ?, '70000000', ?, 'superadmin', 'actif')")->execute([$email, $hash]);
    echo "Créé";
}
