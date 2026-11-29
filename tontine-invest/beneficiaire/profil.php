<?php
// ===== BENEFICIAIRE ONLY - PAS DE SUPERADMIN =====
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

// 1. Pas connecté ? -> connexion beneficiaire
if (empty($_SESSION['user'])) {
    header("Location: connexion.php");
    exit;
}

// 2. Pas beneficiaire ? -> on le déconnecte et on le renvoie sur connexion beneficiaire
$role = strtolower(trim($_SESSION['user']['role'] ?? $_SESSION['user_role'] ?? ''));
if ($role !== 'beneficiaire') {
    $_SESSION = [];
    session_destroy();
    session_start();
    header("Location: connexion.php?err=mauvais_role");
    exit;
}

$user = $_SESSION['user'];
// On recharge les vraies infos depuis la BDD pour être sûr
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ? AND role = 'beneficiaire' LIMIT 1");
$stmt->execute([$user['id']]);
$fromDb = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$fromDb) {
    $_SESSION = [];
    session_destroy();
    header("Location: connexion.php");
    exit;
}
$user = $fromDb;
$_SESSION['user'] = $user;

@mkdir(__DIR__ . '/../uploads', 0777, true);
$ok = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tel = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';
    $photo = null;

    // Vérifie si un AUTRE compte a déjà cet email
    $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=? AND id != ?");
    $check->execute([$email, $user['id']]);

    if ($check->fetch()) {
        $msg = '⚠️ Cet email est déjà utilisé par un autre compte. Utilise un autre email.';
    } elseif ($nom && $email) {
        if (!empty($_FILES['photo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $name = 'ben_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/' . $name)) $photo = '../uploads/' . $name;
            }
        }
        try {
            if ($photo) {
                if ($mdp) $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=?,photo=?,mot_de_passe=? WHERE id=? AND role='beneficiaire'")->execute([$nom, $email, $tel, $adresse, $photo, password_hash($mdp, PASSWORD_DEFAULT), $user['id']]);
                else $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=?,photo=? WHERE id=? AND role='beneficiaire'")->execute([$nom, $email, $tel, $adresse, $photo, $user['id']]);
            } else {
                if ($mdp) $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=?,mot_de_passe=? WHERE id=? AND role='beneficiaire'")->execute([$nom, $email, $tel, $adresse, password_hash($mdp, PASSWORD_DEFAULT), $user['id']]);
                else $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=? WHERE id=? AND role='beneficiaire'")->execute([$nom, $email, $tel, $adresse, $user['id']]);
            }
            $ok = '✅ Profil mis à jour !';
            $user = $pdo->query("SELECT * FROM utilisateurs WHERE id=" . $user['id'])->fetch(PDO::FETCH_ASSOC);
            $_SESSION['user'] = $user;
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_email'] = $user['email'];
        } catch (PDOException $e) {
            $msg = '⚠️ Erreur : ' . $e->getMessage();
        }
    } else {
        $msg = '⚠️ Nom et email obligatoires.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mon Profil - Bénéficiaire</title>
    <link rel="icon" href="../logo.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #F6F3FF;
            color: #1A1A2E
        }

        a {
            text-decoration: none;
            color: inherit
        }

        .layout {
            display: flex;
            min-height: 100vh
        }

        .sidebar {
            width: 265px;
            background: linear-gradient(180deg, #2D0A5E, #4C1D95 60%, #6D28D9);
            color: #fff;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
            gap: 22px;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 100;
            box-shadow: 4px 0 24px rgba(76, 29, 149, .25)
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .logo img {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            object-fit: cover;
            border: 2px solid #FFC107
        }

        .logo b {
            font-size: 16px;
            line-height: 1.1
        }

        .logo b span {
            color: #FFC107
        }

        .logo small {
            display: block;
            color: #C4B5FD;
            font-size: 10px;
            letter-spacing: 2px
        }

        .nav {
            display: flex;
            flex-direction: column;
            gap: 6px
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 14px;
            border-radius: 14px;
            font-size: 14px;
            color: #DDD6FE;
            font-weight: 500
        }

        .nav a i {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: rgba(255, 255, 255, .15);
            font-size: 16px
        }

        .nav a.active {
            background: #fff;
            color: #4C1D95;
            font-weight: 700;
            box-shadow: 0 6px 20px rgba(0, 0, 0, .2)
        }

        .nav a.active i {
            background: #FFC107
        }

        .btn {
            border: 0;
            border-radius: 14px;
            padding: 14px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%
        }

        .btn-purple {
            background: #FFC107;
            color: #2D0A5E
        }

        .main {
            flex: 1;
            padding: 28px;
            max-width: 950px;
            margin: 0 auto;
            width: 100%
        }

        .topbar {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-bottom: 22px
        }

        .topbar h1 {
            font-size: 26px
        }

        .topbar p {
            color: #7C7C8A;
            font-size: 13px
        }

        .menu-btn {
            display: none;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            border: 1px solid #E5E7EB;
            background: #fff;
            font-size: 19px;
            cursor: pointer
        }

        .head {
            background: linear-gradient(135deg, #4C1D95, #7C3AED, #A78BFA);
            color: #fff;
            border-radius: 26px;
            padding: 28px;
            display: flex;
            gap: 20px;
            align-items: center;
            position: relative;
            overflow: hidden;
            box-shadow: 0 16px 40px rgba(124, 58, 237, .3)
        }

        .head img {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #FFC107;
            position: relative;
            z-index: 2;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .3)
        }

        .head h2 {
            font-size: 24px;
            position: relative;
            z-index: 2
        }

        .head p {
            color: #EDE9FE;
            font-size: 13px;
            position: relative;
            z-index: 2;
            margin-top: 4px
        }

        .pill {
            font-size: 11px;
            font-weight: 800;
            padding: 7px 14px;
            border-radius: 20px;
            background: #FFC107;
            color: #2D0A5E;
            display: inline-block;
            margin-top: 10px;
            position: relative;
            z-index: 2
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 16px;
            margin-top: 16px
        }

        .card {
            background: #fff;
            border-radius: 22px;
            padding: 22px;
            box-shadow: 0 4px 20px rgba(76, 29, 149, .06);
            border: 1px solid #F0EBFF
        }

        .card h3 {
            font-size: 16px;
            margin-bottom: 14px
        }

        .stat {
            padding: 16px;
            border-radius: 16px;
            background: linear-gradient(135deg, #F5F3FF, #FFFBEA);
            text-align: center
        }

        .stat b {
            font-size: 26px
        }

        .stat small {
            color: #7C7C8A;
            font-size: 12px
        }

        label {
            font-size: 12px;
            font-weight: 700;
            display: block;
            margin-bottom: 6px;
            color: #4C1D95
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1.5px solid #E9E5FF;
            border-radius: 13px;
            font-size: 14px;
            background: #FAF9FF;
            outline: none;
            margin-bottom: 12px
        }

        input:focus {
            border-color: #7C3AED;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, .12)
        }

        .alert {
            padding: 13px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 14px
        }

        .alert-ok {
            background: #D1FAE5;
            color: #065F46
        }

        .alert-err {
            background: #FEE2E2;
            color: #991B1B
        }

        .overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            z-index: 90
        }

        @media(max-width:850px) {
            .menu-btn {
                display: block
            }

            .sidebar {
                position: fixed;
                left: -280px;
                transition: .28s
            }

            .sidebar.open {
                left: 0
            }

            .overlay.show {
                display: block
            }

            .grid {
                grid-template-columns: 1fr
            }

            .head {
                flex-direction: column;
                text-align: center
            }
        }

        @media(max-width:540px) {
            .main {
                padding: 16px
            }
        }
    </style>
</head>

<body>
    <div class="layout">
        <aside class="sidebar" id="sidebar">
            <div class="logo"><img src="../logo.png">
                <div><b>TONTINE <span>INVEST</span></b><small>BÉNÉFICIAIRE</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>🎯</i>Mes Projets</a><a href="profil.php" class="active"><i>👤</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff;margin-top:auto">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar"><button class="menu-btn" id="menuBtn">☰</button>
                <div>
                    <h1>Mon Profil ✨</h1>
                    <p>Gère tes infos, ta photo et ton mot de passe</p>
                </div>
            </div><?php if ($ok): ?><div class="alert alert-ok"><?= $ok ?></div><?php endif; ?><?php if ($msg): ?><div class="alert alert-err"><?= $msg ?></div><?php endif; ?><div class="head"><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                <div>
                    <h2><?= htmlspecialchars($user['nom']) ?></h2>
                    <p>📧 <?= htmlspecialchars($user['email']) ?> • 📞 <?= htmlspecialchars($user['telephone'] ?? '') ?></p><span class="pill">🎯 BÉNÉFICIAIRE</span>
                </div>
            </div>
            <div class="grid">
                <div>
                    <div class="card">
                        <h3>⭐ Ma cote de confiance</h3>
                        <div class="stat"><b><?= str_repeat('⭐', (int)($user['cote'] ?? 5)) ?></b><br><small><?= (int)($user['cote'] ?? 5) ?> / 5 — Plus ta cote est haute, plus on te fait confiance</small></div>
                        <p style="font-size:13px;margin-top:14px">📍 <b>Adresse :</b><br><?= htmlspecialchars($user['adresse'] ?? 'Non renseignée') ?></p>
                        <p style="font-size:13px;margin-top:10px">📞 <b>Téléphone :</b> <?= htmlspecialchars($user['telephone'] ?? '—') ?></p>
                    </div>
                </div>
                <div class="card">
                    <h3>✏️ Modifier mon profil</h3>
                    <form method="POST" enctype="multipart/form-data"><label>📸 Nouvelle photo</label><input type="file" name="photo" accept="image/*"><label>Nom complet</label><input name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required><label>Téléphone</label><input name="telephone" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" placeholder="Ex: 74 03 09 49"><label>Adresse</label><input name="adresse" value="<?= htmlspecialchars($user['adresse'] ?? '') ?>" placeholder="Ex: Badalabougou, Bamako"><label>Nouveau mot de passe (vide = ne pas changer)</label><input type="password" name="mot_de_passe" placeholder="••••••••"><button class="btn btn-purple">💾 Enregistrer mes infos</button></form>
                </div>
            </div>
        </main>
    </div>
    <script>
        const s = document.getElementById('sidebar'),
            o = document.getElementById('overlay'),
            b = document.getElementById('menuBtn');
        b.onclick = e => {
            e.stopPropagation();
            s.classList.toggle('open');
            o.classList.toggle('show')
        };
        o.onclick = () => {
            s.classList.remove('open');
            o.classList.remove('show')
        }
    </script>
</body>

</html>