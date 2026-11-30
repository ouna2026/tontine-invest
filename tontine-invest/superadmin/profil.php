<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('superadmin');
$user = currentUser();
$ok = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $tel = trim($_POST['telephone'] ?? '');
    $photo = $user['photo'] ?? '';

    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['photo']['tmp_name'];
        $type = mime_content_type($tmp);
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($type, $allowed)) {
            $data = file_get_contents($tmp);
            if ($data && strlen($data) < 2000000) {
                $photo = 'data:' . $type . ';base64,' . base64_encode($data);
            } else {
                $err = 'Photo trop lourde (max 2 Mo). Prends une plus petite.';
            }
        } else {
            $err = 'Format de photo non autorisé.';
        }
    }

    if (!$err) {
        try {
            $pdo->prepare("UPDATE utilisateurs SET nom=?, telephone=?, photo=? WHERE id=?")->execute([$nom, $tel, $photo, $user['id']]);
            // On force la session à prendre la NOUVELLE photo, pas l'ancienne
            $_SESSION['user_nom'] = $nom;
            $_SESSION['user_photo'] = $photo;
            $_SESSION['photo'] = $photo;
            $_SESSION['telephone'] = $tel;
            // On relit directement en base, pas en session
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
            $stmt->execute([$user['id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $ok = 'Profil mis à jour ✓';
        } catch (PDOException $e) {
            $err = 'Erreur : ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Profil - SuperAdmin</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="manifest" href="../manifest.json">
    <meta name="theme-color" content="#FFC107">
    <link rel="icon" href="../logo.png">
</head>
<body>
    <div class="layout">
        <aside class="sidebar" id="sidebar">
            <div class="logo"><img src="../logo.png">
                <div><b>TONTINE <span>INVEST</span></b><small>SUPERADMIN</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php">📊 Tableau de bord</a><a href="projets.php">📁 Projets</a><a href="utilisateurs.php">👥 Utilisateurs</a><a href="profil.php" class="active">👤 Mon Profil</a></nav>
            <a href="../logout.php" class="btn btn-red">Déconnexion</a>
            <div class="user-mini"><img src="<?= htmlspecialchars($user['photo'] ?? '') ?>" class="avatar" onerror="this.src='../logo.png'">
                <div><b style="font-size:13px"><?= htmlspecialchars($user['nom'] ?? '') ?></b><br><small style="color:#FFC107">SuperAdmin</small></div>
            </div>
        </aside>
        <main class="main">
            <div class="topbar">
                <div><h1>Mon Profil</h1><p>Modifie tes infos</p></div>
                <button class="menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
            </div>
            <div class="card" style="max-width:500px;margin-top:16px">
                <div style="text-align:center"><img src="<?= htmlspecialchars($user['photo'] ?? '') ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid #FFC107" onerror="this.src='../logo.png'">
                    <h3 style="margin-top:10px"><?= htmlspecialchars($user['nom'] ?? '') ?></h3><small><?= htmlspecialchars($user['email'] ?? '') ?></small>
                </div>
                <?php if ($ok): ?><p style="background:#D1FAE5;color:#059669;padding:10px;border-radius:10px;margin-top:12px;font-size:13px"><?= $ok ?></p><?php endif; ?>
                <?php if ($err): ?><p style="background:#FEE2E2;color:#B91C1C;padding:10px;border-radius:10px;margin-top:12px;font-size:13px"><?= htmlspecialchars($err) ?></p><?php endif; ?>
                <form method="POST" enctype="multipart/form-data" style="margin-top:14px">
                    <label>Nom</label><input name="nom" value="<?= htmlspecialchars($user['nom'] ?? '') ?>" required>
                    <label>Téléphone</label><input name="telephone" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" placeholder="+223 66 81 50 86">
                    <label>Nouvelle photo</label><input type="file" name="photo" accept="image/*">
                    <button class="btn btn-gold" style="width:100%;margin-top:12px">Mettre à jour</button>
                </form>
            </div>
        </main>
    </div>
    <script>
        document.addEventListener('click', e => {
            const s = document.getElementById('sidebar'),
                b = document.querySelector('.menu-btn');
            if (window.innerWidth <= 900 && s.classList.contains('open') && !s.contains(e.target) && !b.contains(e.target)) s.classList.remove('open')
        });
    </script>
</body>
</html>
