<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('adherent');
$user = currentUser();
$q = trim($_GET['q'] ?? '');
if ($q) {
    $s = $pdo->prepare("SELECT * FROM projets WHERE titre LIKE ? OR beneficiaire_nom LIKE ? ORDER BY id DESC");
    $s->execute(["%$q%", "%$q%"]);
    $projets = $s->fetchAll(PDO::FETCH_ASSOC);
} else $projets = $pdo->query("SELECT * FROM projets ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Projets - Adhérent</title>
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

        .main {
            flex: 1;
            padding: 24px;
            max-width: 1100px;
            margin: 0 auto;
            width: 100%
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px
        }

        .topbar h1 {
            font-size: 24px
        }

        .topbar p {
            color: #6B7280;
            font-size: 13px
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

        .card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px
        }

        .card input {
            width: 100%;
            padding: 12px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            background: #F9FAFB;
            outline: none
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px
        }

        .p-card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            overflow: hidden
        }

        .p-card img {
            width: 100%;
            height: 150px;
            object-fit: cover
        }

        .body {
            padding: 16px
        }

        .body h3 {
            font-size: 16px
        }

        .body p {
            color: #6B7280;
            font-size: 12px;
            margin-top: 6px
        }

        .pill {
            font-size: 11px;
            font-weight: 700;
            padding: 5px 10px;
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
            height: 6px;
            background: #F3F4F6;
            border-radius: 20px;
            margin-top: 12px;
            overflow: hidden
        }

        .bar i {
            display: block;
            height: 100%;
            background: #FFC107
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
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php" class="active"><i>▦</i>Projets</a><a href="paiements.php"><i>💰</i>Mes Paiements</a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Projets 📁</h1>
                        <p><?= count($projets) ?> projets • Cotise et participe</p>
                    </div>
                </div>
            </div>
            <div class="card">
                <form method="GET"><input name="q" placeholder="🔍 Rechercher un projet ou un bénéficiaire..." value="<?= htmlspecialchars($q) ?>"></form>
            </div>
            <div class="grid"><?php if (empty($projets)): ?><div style="grid-column:1/-1;text-align:center;background:#fff;padding:40px;border-radius:20px;color:#6B7280">Aucun projet pour le moment.</div><?php endif; ?><?php foreach ($projets as $p): $st = strtoupper($p['statut'] ?? 'EN COURS'); ?><div class="p-card"><img src="<?= htmlspecialchars($p['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                        <div class="body">
                            <div style="display:flex;justify-content:space-between;align-items:center"><span class="pill <?= $st == 'TERMINE' ? 'pill-green' : ($st == 'PAUSE' ? 'pill-red' : 'pill-gold') ?>"><?= $st ?></span><b><?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F</b></div>
                            <h3 style="margin-top:10px"><?= htmlspecialchars($p['titre']) ?></h3>
                            <p><?= htmlspecialchars($p['description'] ?? '') ?></p><small style="color:#6B7280">🎯 <?= htmlspecialchars($p['beneficiaire_nom'] ?? '—') ?> • ⏱ <?= htmlspecialchars($p['duree'] ?? 12) ?> mois</small>
                            <div class="bar"><i style="width:<?= $st == 'TERMINE' ? '100' : ($st == 'PAUSE' ? '20' : '62') ?>%"></i></div><a href="paiements.php?projet_id=<?= $p['id'] ?>" class="btn" style="background:#FFC107;color:#000;margin-top:14px">💰 Cotiser pour ce projet</a>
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