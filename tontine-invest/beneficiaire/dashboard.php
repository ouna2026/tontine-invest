<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('beneficiaire');
$user = currentUser();
$mesProjets = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM projets WHERE beneficiaire_id=? OR beneficiaire_nom=? ORDER BY id DESC");
    $stmt->execute([$user['id'], $user['nom']]);
    $mesProjets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
}
$total = 0;
foreach ($mesProjets as $p) $total += (float)($p['cotisation'] ?? 0);
$enCours = 0;
$term = 0;
foreach ($mesProjets as $p) {
    if (strtoupper($p['statut'] ?? '') == 'TERMINE') $term++;
    else $enCours++;
}
$prenom = explode(' ', $user['nom'])[0];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard - Bénéficiaire</title>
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
            font-size: 16px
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
            background: rgba(255, 255, 255, .15)
        }

        .nav a.active {
            background: #fff;
            color: #4C1D95;
            font-weight: 700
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

        .me {
            margin-top: auto;
            background: rgba(255, 255, 255, .12);
            border-radius: 16px;
            padding: 12px;
            display: flex;
            gap: 11px;
            align-items: center
        }

        .me img {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #FFC107
        }

        .me b {
            font-size: 13px
        }

        .me small {
            color: #FFC107;
            font-size: 11px;
            font-weight: 600
        }

        .main {
            flex: 1;
            padding: 28px;
            max-width: 1100px;
            margin: 0 auto;
            width: 100%;
            min-width: 0
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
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

        .avatar-top {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 4px 14px rgba(0, 0, 0, .12);
            cursor: pointer
        }

        .hero {
            background: linear-gradient(135deg, #2D0A5E, #7C3AED, #A78BFA);
            color: #fff;
            border-radius: 26px;
            padding: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 16px 40px rgba(124, 58, 237, .3)
        }

        .hero h2 {
            font-size: 24px
        }

        .hero h2 span {
            color: #FFC107
        }

        .hero p {
            color: #EDE9FE;
            font-size: 13px;
            margin-top: 6px
        }

        .hero .btn {
            width: auto;
            padding: 13px 20px;
            background: #FFC107;
            color: #2D0A5E
        }

        .kpis {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 18px
        }

        .kpi {
            background: #fff;
            border-radius: 22px;
            padding: 20px;
            border: 1px solid #F0EBFF;
            box-shadow: 0 4px 20px rgba(76, 29, 149, .06)
        }

        .kpi .icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: grid;
            place-items: center;
            font-size: 22px;
            margin-bottom: 14px
        }

        .kpi small {
            color: #7C7C8A;
            font-size: 12px
        }

        .kpi b {
            font-size: 26px;
            display: block;
            margin-top: 2px
        }

        .kpi span {
            font-size: 11px;
            font-weight: 700
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-top: 18px
        }

        .card {
            background: #fff;
            border-radius: 22px;
            overflow: hidden;
            border: 1px solid #F0EBFF;
            box-shadow: 0 4px 20px rgba(76, 29, 149, .06)
        }

        .card img {
            width: 100%;
            height: 150px;
            object-fit: cover
        }

        .body {
            padding: 18px
        }

        .body h3 {
            font-size: 16px
        }

        .body p {
            color: #7C7C8A;
            font-size: 12px;
            margin-top: 6px
        }

        .pill {
            font-size: 11px;
            font-weight: 700;
            padding: 6px 11px;
            border-radius: 20px
        }

        .pill-gold {
            background: #FFF3CD;
            color: #7A5A00
        }

        .pill-green {
            background: #D1FAE5;
            color: #059669
        }

        .pill-red {
            background: #FEE2E2;
            color: #DC2626
        }

        .bar {
            height: 7px;
            background: #F3F4F6;
            border-radius: 20px;
            margin-top: 12px;
            overflow: hidden
        }

        .bar i {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #7C3AED, #FFC107)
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

            .kpis {
                grid-template-columns: 1fr
            }

            .grid {
                grid-template-columns: 1fr
            }

            .hero {
                flex-direction: column;
                align-items: flex-start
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
            <nav class="nav"><a href="dashboard.php" class="active"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>🎯</i>Mes Projets</a><a href="profil.php"><i>👤</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
            <div class="me"><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                <div><b><?= htmlspecialchars($user['nom']) ?></b><br><small>🎯 Bénéficiaire</small></div>
            </div>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Bonjour, <?= htmlspecialchars($prenom) ?> 🎯</h1>
                        <p><?= date('d M Y') ?> • Voici tes projets</p>
                    </div>
                </div><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" class="avatar-top" onerror="this.src='../logo.png'" onclick="location.href='profil.php'">
            </div>
            <div class="hero">
                <div>
                    <h2>Tu as <span><?= count($mesProjets) ?> projet(s)</span> ✨</h2>
                    <p>Total à recevoir : <?= number_format($total, 0, ',', ' ') ?> FCFA • <?= $enCours ?> en cours • <?= $term ?> terminés</p>
                </div><a href="projets.php" class="btn">Voir mes projets →</a>
            </div>
            <div class="kpis">
                <div class="kpi">
                    <div class="icon" style="background:#EDE9FE">🎯</div><small>Mes projets</small><b><?= count($mesProjets) ?></b><span style="color:#7C3AED"><?= $enCours ?> en cours</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#D1FAE5">💰</div><small>Total à recevoir</small><b><?= number_format($total, 0, ',', ' ') ?> F</b><span style="color:#059669">● Cotisations</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#FFF3CD">⭐</div><small>Ma cote</small><b><?= str_repeat('⭐', (int)($user['cote'] ?? 5)) ?></b><span style="color:#7A5A00"><?= (int)($user['cote'] ?? 5) ?>/5</span>
                </div>
            </div><?php if (empty($mesProjets)): ?><div style="background:#fff;border-radius:22px;padding:40px;text-align:center;margin-top:18px">
                    <div style="font-size:44px">🎯</div>
                    <h3 style="margin:10px 0 6px">Aucun projet pour toi pour le moment</h3>
                    <p style="color:#7C7C8A;font-size:13px">L'Admin va te rattacher à un projet très vite.<br>Orange +223 74 03 09 49 • Moov / Wave +223 64 71 69 09</p>
                </div><?php endif; ?><div class="grid"><?php foreach ($mesProjets as $p): $st = strtoupper($p['statut'] ?? 'EN COURS'); ?><div class="card"><img src="<?= htmlspecialchars($p['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                        <div class="body">
                            <div style="display:flex;justify-content:space-between;align-items:center"><span class="pill <?= $st == 'TERMINE' ? 'pill-green' : ($st == 'PAUSE' ? 'pill-red' : 'pill-gold') ?>"><?= $st ?></span><b><?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F</b></div>
                            <h3 style="margin-top:10px"><?= htmlspecialchars($p['titre']) ?></h3>
                            <p><?= htmlspecialchars(substr($p['description'] ?? '', 0, 100)) ?></p><small style="color:#7C7C8A">⏱ <?= htmlspecialchars($p['duree'] ?? 12) ?> mois</small>
                            <div class="bar"><i style="width:<?= $st == 'TERMINE' ? '100' : ($st == 'PAUSE' ? '20' : '62') ?>%"></i></div>
                        </div>
                    </div><?php endforeach; ?></div>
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