<?php
// admin/creer-admin.php - À SUPPRIMER après usage
require_once __DIR__ . '/../config/db.php';

$email = "admin@tontine.ml";
$mdp_clair = "admin123";
$hash = password_hash($mdp_clair, PASSWORD_DEFAULT);

// On supprime l'ancien admin avec ce mail s'il existe, pour repartir propre
$pdo->prepare("DELETE FROM utilisateurs WHERE email=?")->execute([$email]);

$sql = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, telephone, email, mot_de_passe, role, photo_profil, statut) VALUES (?, ?, ?, ?, ?, 'admin', 'default.png', 'actif')");
if ($sql->execute(["Admin", "Test", "77 000 00 01", $email, $hash])) {
  echo "<h2 style='font-family:sans-serif'>✅ Admin créé !</h2>";
  echo "<p>Email : <b>admin@tontine.ml</b></p>";
  echo "<p>Mot de passe : <b>admin123</b></p>";
  echo "<p>Hash : $hash</p>";
  echo "<br><a href='connexion.php'>Aller à la connexion Admin →</a>";
  echo "<br><br><b style='color:red'>⚠️ Maintenant SUPPRIME ce fichier creer-admin.php !</b>";
} else {
  echo "❌ Erreur";
}
