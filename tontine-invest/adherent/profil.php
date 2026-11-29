<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('adherent');
$user = currentUser();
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
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $name = 'adh_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/' . $name)) $photo = '../uploads/' . $name;
        }
    }
    if ($nom && $email) {
        if ($photo) {
            if ($mdp) $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=?,photo=?,mot_de_passe=? WHERE id=?")->execute([$nom, $email, $tel, $adresse, $photo, password_hash($mdp, PASSWORD_DEFAULT), $user['id']]);
            else $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=?,photo=? WHERE id=?")->execute([$nom, $email, $tel, $adresse, $photo, $user['id']]);
        } else {
            if ($mdp) $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=?,mot_de_passe=? WHERE id=?")->execute([$nom, $email, $tel, $adresse, password_hash($mdp, PASSWORD_DEFAULT), $user['id']]);
            else $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,adresse=? WHERE id=?")->execute([$nom, $email, $tel, $adresse, $user['id']]);
        }
        $ok = '✅ Profil mis à jour !';
        $user = $pdo->query("SELECT * FROM utilisateurs WHERE id=" . $user['id'])->fetch(PDO::FETCH_ASSOC);
    } else $msg = '⚠️ Nom et email obligatoires.';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mon Profil - Adhérent</title>
    <link rel="icon" href="../logo.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #F4F5F7;
            color: #111827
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
            width: 260px;
            background: #0A0A0A;
            color: #fff;
            padding: 22px 16px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 100
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .logo img {
            width: 46px;
            height: 46px;
            border-radius: 13px;
            object-fit: cover
        }

        .logo b {
            font-size: 16px
        }

        .logo b span {
            color: #FFC107
        }

        .logo small {
            display: block;
            color: #8A8A93;
            font-size: 10px;
            letter-spacing: 2px
        }

        .nav {
            display: flex;
            flex-direction: column;
            gap: 3px
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 12px;
            border-radius: 12px;
            font-size: 14px;
            color: #A1A1AA
        }

        .nav a i {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 9px;
            background: #1C1C1E
        }

        .nav a.active {
            background: #fff;
            color: #000
        }

        .nav a.active i {
            background: #FFC107
        }

        .btn {
            border: 0;
            border-radius: 12px;
            padding: 13px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%
        }

        .btn-gold {
            background: #FFC107;
            color: #000
        }

        .main {
            flex: 1;
            padding: 24px;
            max-width: 900px;
            margin: 0 auto;
            width: 100%
        }

        .topbar {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-bottom: 20px
        }

        .topbar h1 {
            font-size: 24px
        }

        .menu-btn {
            display: none;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            border: 1px solid #E5E7EB;
            background: #fff;
            font-size: 19px;
            cursor: pointer
        }

        .head {
            background: #0A0A0A;
            color: #fff;
            border-radius: 24px;
            padding: 24px;
            display: flex;
            gap: 18px;
            align-items: center;
            position: relative;
            overflow: hidden
        }

        .head::after {
            content: '';
            position: absolute;
            width: 260px;
            height: 260px;
            background: radial-gradient(circle, rgba(255, 193, 7, .45), transparent 70%);
            right: -80px;
            top: -100px
        }

        .head img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #FFC107;
            position: relative;
            z-index: 2
        }

        .head h2 {
            position: relative;
            z-index: 2
        }

        .head p {
            color: #A1A1AA;
            font-size: 13px;
            position: relative;
            z-index: 2
        }

        .pill {
            font-size: 11px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 20px;
            background: #FFC107;
            color: #000;
            display: inline-block;
            margin-top: 8px;
            position: relative;
            z-index: 2
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 14px
        }

        .card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            padding: 20px
        }

        .card h3 {
            font-size: 15px;
            margin-bottom: 14px
        }

        label {
            font-size: 12px;
            font-weight: 700;
            display: block;
            margin-bottom: 6px
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            font-size: 14px;
            background: #F9FAFB;
            outline: none;
            margin-bottom: 12px
        }

        input:focus {
            border-color: #FFC107;
            background: #fff
        }

        .alert {
            padding: 12px;
            border-radius: 12px;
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
                padding: 14px
            }
        }
    </style>
</head>

<body>
    <div class="layout">
        <aside class="sidebar" id="sidebar">
            <div class="logo"><img src="../logo.png">
                <div><b>TONTINE <span>INVEST</span></b><small>ADHÉRENT</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>▦</i>Projets</a><a href="paiements.php"><i>💰</i>Mes Paiements</a><a href="profil.php" class="active"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar"><button class="menu-btn" id="menuBtn">☰</button>
                <div>
                    <h1>Mon Profil</h1>
                </div>
            </div><?php if ($ok): ?><div class="alert alert-ok"><?= $ok ?></div><?php endif; ?><?php if ($msg): ?><div class="alert alert-err"><?= $msg ?></div><?php endif; ?><div class="head"><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                <div>
                    <h2><?= htmlspecialchars($user['nom']) ?></h2>
                    <p><?= htmlspecialchars($user['email']) ?> • <?= htmlspecialchars($user['telephone'] ?? '') ?></p><span class="pill">👥 ADHÉRENT</span>
                </div>
            </div>
            <div class="grid">
                <div class="card">
                    <h3>⭐ Ma cote</h3>
                    <p style="font-size:28px"><?= str_repeat('⭐', (int)($user['cote'] ?? 5)) ?></p>
                    <p style="color:#6B7280;font-size:13px;margin-top:8px"><?= (int)($user['cote'] ?? 5) ?>/5 — Sois régulier dans tes cotisations pour garder une bonne cote.</p>
                    <p style="font-size:13px;margin-top:12px">📍 <?= htmlspecialchars($user['adresse'] ?: 'Adresse non renseignée') ?></p>
                </div>
                <div class="card">
                    <h3>✏️ Modifier mon profil</h3>
                    <form method="POST" enctype="multipart/form-data"><label>📸 Nouvelle photo</label><input type="file" name="photo" accept="image/*"><label>Nom complet</label><input name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required><label>Téléphone</label><input name="telephone" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>"><label>Adresse</label><input name="adresse" value="<?= htmlspecialchars($user['adresse'] ?? '') ?>"><label>Nouveau mot de passe (vide = ne pas changer)</label><input type="password" name="mot_de_passe" placeholder="••••••••"><button class="btn btn-gold">💾 Enregistrer</button></form>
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