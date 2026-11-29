<?php
require_once __DIR__ . '/config/db.php';
$email = 'beneficiaire@tontine.com';
$hash = password_hash('Bene1234', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $pdo->prepare("UPDATE users SET password=?, role='beneficiaire', statut='actif' WHERE email=?")->execute([$hash, $email]);
    echo "Mis à jour";
} else {
    $pdo->prepare("INSERT INTO users (nom, email, telephone, password, role, statut) VALUES ('Béné Test', ?, '70000001', ?, 'beneficiaire', 'actif')")->execute([$email, $hash]);
    echo "Créé";
}
