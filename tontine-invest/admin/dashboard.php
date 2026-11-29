<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('admin');
$user = currentUser();
function tbl($pdo, $t)
{
    try {
        $pdo->query("SELECT 1 FROM $t LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}
$nbUsers = tbl($pdo, 'utilisateurs') ? $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role IN ('adherent','beneficiaire')")->fetchColumn() : 0;
$nbProjets = tbl($pdo, 'projets') ? $pdo->query("SELECT COUNT(*) FROM projets")->fetchColumn() : 0;
$total = 0;
if (tbl($pdo, 'paiements')) {
    try {
        $total = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiements")->fetchColumn();
    } catch (Exception $e) {
    }
}
$nbCorbeille = tbl($pdo, 'corbeille') ? $pdo->query("SELECT COUNT(*) FROM corbeille")->fetchColumn() : 0;
$projets = tbl($pdo, 'projets') ? $pdo->query("SELECT * FROM projets ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC) : [];
$users = tbl($pdo, 'utilisateurs') ? $pdo->query("SELECT * FROM utilisateurs WHERE role IN ('adherent','beneficiaire') ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC) : [];
$prenom = explode(' ', $user['nom'])[0];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard - Admin</title>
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

        .nav a:hover:not(.active) {
            color: #fff;
            background: #1C1C1E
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

        .btn-dark {
            background: #1C1C1E;
            color: #fff
        }

        .btn-light {
            background: #F2F2F7;
            color: #111
        }

        .me {
            margin-top: auto;
            background: #1C1C1E;
            border-radius: 16px;
            padding: 12px;
            display: flex;
            gap: 11px;
            align-items: center
        }

        .me img {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover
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
            padding: 24px;
            max-width: 1180px;
            margin: 0 auto;
            width: 100%;
            min-width: 0
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px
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

        .top-right {
            display: flex;
            gap: 10px;
            align-items: center
        }

        .avatar-top {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .1);
            cursor: pointer
        }

        .bell {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #fff;
            border: 1px solid #E5E7EB;
            display: grid;
            place-items: center;
            font-size: 17px;
            position: relative
        }

        .dot {
            position: absolute;
            top: 10px;
            right: 11px;
            width: 8px;
            height: 8px;
            background: #FF3B30;
            border-radius: 50%;
            border: 2px solid #fff
        }

        .hero {
            background: #0A0A0A;
            color: #fff;
            border-radius: 24px;
            padding: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            position: relative;
            overflow: hidden
        }

        .hero::after {
            content: '';
            position: absolute;
            width: 280px;
            height: 280px;
            background: radial-gradient(circle, rgba(255, 193, 7, .45), transparent 70%);
            right: -80px;
            top: -100px
        }

        .hero h2 {
            font-size: 22px;
            position: relative;
            z-index: 2
        }

        .hero h2 span {
            color: #FFC107
        }

        .hero p {
            color: #A1A1AA;
            font-size: 13px;
            margin-top: 6px;
            position: relative;
            z-index: 2
        }

        .hero .btn {
            width: auto;
            padding: 12px 18px;
            position: relative;
            z-index: 2
        }

        .kpis {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-top: 16px
        }

        .kpi {
            background: #fff;
            border-radius: 20px;
            padding: 18px;
            border: 1px solid #EDEDEF
        }

        .kpi .icon {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            font-size: 19px;
            margin-bottom: 12px
        }

        .kpi small {
            color: #6B7280;
            font-size: 12px
        }

        .kpi b {
            font-size: 24px;
            display: block;
            margin-top: 2px
        }

        .kpi span {
            font-size: 11px;
            font-weight: 600
        }

        .grid {
            display: grid;
            grid-template-columns: 1.55fr 1fr;
            gap: 14px;
            margin-top: 14px
        }

        .card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            padding: 18px
        }

        .card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px
        }

        .card-head h3 {
            font-size: 15px
        }

        .card-head a {
            font-size: 12px;
            font-weight: 700
        }

        .item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 14px 0;
            border-bottom: 1px solid #F3F4F6
        }

        .item:last-child {
            border: 0
        }

        .item-left {
            display: flex;
            gap: 12px;
            align-items: center;
            min-width: 0
        }

        .thumb {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            object-fit: cover;
            background: #F3F4F6;
            display: grid;
            place-items: center;
            font-size: 18px
        }

        .item b {
            font-size: 14px;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis
        }

        .item small {
            color: #6B7280;
            font-size: 12px
        }

        .pill {
            font-size: 11px;
            font-weight: 700;
            padding: 6px 10px;
            border-radius: 20px;
            white-space: nowrap
        }

        .pill-gold {
            background: #FFF3CD;
            color: #7A5A00
        }

        .pill-blue {
            background: #E0E7FF;
            color: #3730A3
        }

        .bar {
            height: 6px;
            background: #F3F4F6;
            border-radius: 20px;
            margin-top: 8px;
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

        @media(max-width:1000px) {
            .kpis {
                grid-template-columns: repeat(2, 1fr)
            }

            .grid {
                grid-template-columns: 1fr
            }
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

            .hero {
                flex-direction: column;
                align-items: flex-start
            }

            .hero .btn {
                width: 100%
            }
        }

        @media(max-width:540px) {
            .main {
                padding: 14px
            }

            .topbar p {
                display: none
            }

            .hero h2 {
                font-size: 19px
            }
        }
    </style>
</head>

<body>
    <div class="layout">
        <aside class="sidebar" id="sidebar">
            <div class="logo"><img src="../logo.png">
                <div><b>TONTINE <span>INVEST</span></b><small>ADMIN</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php" class="active"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>▦</i>Projets</a><a href="utilisateurs.php"><i>◯</i>Utilisateurs</a><a href="rapports.php"><i>↗</i>Rapports</a><a href="corbeille.php"><i>□</i>Corbeille <?php if ($nbCorbeille > 0): ?><span style="margin-left:auto;background:#FF3B30;color:#fff;font-size:11px;min-width:20px;height:20px;border-radius:10px;display:grid;place-items:center;padding:0 6px"><?= $nbCorbeille ?></span><?php endif; ?></a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30">Déconnexion</a>
            <div class="me"><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                <div><b><?= htmlspecialchars($user['nom']) ?></b><br><small>Admin</small></div>
            </div>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Bonjour, <?= htmlspecialchars($prenom) ?></h1>
                        <p><?= date('d M Y') ?> • Voici ce qui se passe aujourd'hui</p>
                    </div>
                </div>
                <div class="top-right"><button class="bell">🔔<span class="dot"></span></button><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" class="avatar-top" onerror="this.src='../logo.png'" onclick="location.href='profil.php'"></div>
            </div>
            <div class="hero">
                <div>
                    <h2>Total collecté : <span><?= number_format($total, 0, ',', ' ') ?> FCFA</span></h2>
                    <p><?= $nbUsers ?> adhérents actifs • <?= $nbProjets ?> projets en cours</p>
                </div><a href="projets.php" class="btn btn-gold">+ Nouveau projet</a>
            </div>
            <div class="kpis">
                <div class="kpi">
                    <div class="icon" style="background:#FFF3CD">👥</div><small>Adhérents</small><b><?= $nbUsers ?></b><span style="color:#059669">● Actifs</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#EDE9FE">📁</div><small>Projets</small><b><?= $nbProjets ?></b><span style="color:#7C3AED">● En cours</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#D1FAE5">💰</div><small>Collecté</small><b><?= number_format($total, 0, ',', ' ') ?> F</b><span style="color:#059669">▲ Ce mois</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#FEE2E2">🗑️</div><small>Corbeille</small><b><?= $nbCorbeille ?></b><span style="color:#EF4444">À vérifier</span>
                </div>
            </div>
            <div class="grid">
                <div class="card">
                    <div class="card-head">
                        <h3>Projets récents</h3><a href="projets.php">Voir tout →</a>
                    </div><?php if (empty($projets)): ?><p style="color:#6B7280;font-size:13px;padding:20px 0;text-align:center">Aucun projet.</p><?php endif; ?><?php foreach ($projets as $p): ?><div class="item">
                            <div class="item-left"><img src="<?= htmlspecialchars($p['photo'] ?? '../logo.png') ?>" class="thumb" onerror="this.src='../logo.png'">
                                <div style="min-width:0"><b><?= htmlspecialchars($p['titre']) ?></b><small><?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> FCFA • 🎯 <?= htmlspecialchars($p['beneficiaire_nom'] ?? 'Sans bénéficiaire') ?></small>
                                    <div class="bar"><i style="width:62%"></i></div>
                                </div>
                            </div><span class="pill pill-gold"><?= htmlspecialchars($p['statut'] ?? 'EN COURS') ?></span>
                        </div><?php endforeach; ?>
                </div>
                <div class="card">
                    <div class="card-head">
                        <h3>Derniers adhérents</h3><a href="utilisateurs.php">Voir tout →</a>
                    </div><?php foreach ($users as $u): ?><div class="item">
                            <div class="item-left"><img src="<?= htmlspecialchars($u['photo'] ?: '../logo.png') ?>" class="thumb" style="border-radius:50%" onerror="this.src='../logo.png'">
                                <div><b><?= htmlspecialchars($u['nom']) ?></b><small><?= htmlspecialchars($u['email']) ?></small></div>
                            </div><span class="pill pill-blue"><?= htmlspecialchars($u['role']) ?></span>
                        </div><?php endforeach; ?><a href="utilisateurs.php" class="btn btn-light" style="margin-top:14px">+ Ajouter un adhérent</a>
                </div>
            </div>
            <p style="text-align:center;color:#9CA3AF;font-size:11px;margin:22px 0 6px">TONTINE INVEST — Bamako • Orange +223 74 03 09 49 • Moov / Wave +223 64 71 69 09</p>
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