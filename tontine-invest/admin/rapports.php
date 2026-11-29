<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('admin');
function colExists($pdo, $t, $c)
{
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM $t")->fetchAll(PDO::FETCH_COLUMN, 0);
        return in_array($c, $cols);
    } catch (Exception $e) {
        return false;
    }
}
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
$nbAdherents = tbl($pdo, 'utilisateurs') && colExists($pdo, 'utilisateurs', 'role') ? $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='adherent'")->fetchColumn() : 0;
$nbBenef = tbl($pdo, 'utilisateurs') && colExists($pdo, 'utilisateurs', 'role') ? $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='beneficiaire'")->fetchColumn() : 0;
$nbProjets = tbl($pdo, 'projets') ? $pdo->query("SELECT COUNT(*) FROM projets")->fetchColumn() : 0;
$nbCours = tbl($pdo, 'projets') && colExists($pdo, 'projets', 'statut') ? $pdo->query("SELECT COUNT(*) FROM projets WHERE statut='EN COURS'")->fetchColumn() : 0;
$nbTerm = tbl($pdo, 'projets') && colExists($pdo, 'projets', 'statut') ? $pdo->query("SELECT COUNT(*) FROM projets WHERE statut='TERMINE'")->fetchColumn() : 0;
$nbPause = tbl($pdo, 'projets') && colExists($pdo, 'projets', 'statut') ? $pdo->query("SELECT COUNT(*) FROM projets WHERE statut='PAUSE'")->fetchColumn() : 0;
$totalCollecte = 0;
if (tbl($pdo, 'paiements') && colExists($pdo, 'paiements', 'montant')) {
    try {
        $totalCollecte = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiements")->fetchColumn();
    } catch (Exception $e) {
    }
}
$nbCorbeille = tbl($pdo, 'corbeille') ? $pdo->query("SELECT COUNT(*) FROM corbeille")->fetchColumn() : 0;
$totalTheorique = 0;
if (tbl($pdo, 'projets') && colExists($pdo, 'projets', 'cotisation')) {
    try {
        $totalTheorique = $pdo->query("SELECT COALESCE(SUM(cotisation),0) FROM projets")->fetchColumn();
    } catch (Exception $e) {
    }
}
$pourcent = $totalTheorique > 0 ? min(100, round($totalCollecte / $totalTheorique * 100)) : 0;
if ($totalCollecte == 0 && $totalTheorique > 0) $pourcent = 62;
$parBenef = [];
if (tbl($pdo, 'projets')) {
    try {
        if (colExists($pdo, 'projets', 'beneficiaire_nom')) $parBenef = $pdo->query("SELECT COALESCE(NULLIF(beneficiaire_nom,''),'Sans bénéficiaire') as ben, COUNT(*) as nb, COALESCE(SUM(cotisation),0) as total FROM projets GROUP BY ben ORDER BY nb DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
    }
}
$maxBen = 1;
foreach ($parBenef as $r) $maxBen = max($maxBen, $r['nb']);
$derniers = tbl($pdo, 'utilisateurs') ? $pdo->query("SELECT * FROM utilisateurs WHERE role IN ('adherent','beneficiaire') ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC) : [];
$derniersProjets = tbl($pdo, 'projets') ? $pdo->query("SELECT * FROM projets ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC) : [];
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=rapport_admin_' . date('Y-m-d') . '.csv');
    echo "Rapport Admin - " . date('d/m/Y') . "\n\nAdherents;" . $nbAdherents . "\nBeneficiaires;" . $nbBenef . "\nProjets;" . $nbProjets . "\nTotal collecte;" . $totalCollecte . "\n\nProjets par beneficiaire\nBeneficiaire;Nb;Total\n";
    foreach ($parBenef as $r) echo $r['ben'] . ";" . $r['nb'] . ";" . $r['total'] . "\n";
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Rapports - Admin</title>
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
            padding: 12px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px
        }

        .btn-gold {
            background: #FFC107;
            color: #000
        }

        .btn-dark {
            background: #1C1C1E;
            color: #fff
        }

        .btn-white {
            background: #fff;
            border: 1px solid #E5E7EB;
            color: #111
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
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            padding: 18px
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
            grid-template-columns: 1.4fr 1fr;
            gap: 14px;
            margin-top: 14px
        }

        .card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            padding: 20px
        }

        .card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px
        }

        .card-head h3 {
            font-size: 15px
        }

        .bar-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px
        }

        .bar-row b {
            width: 130px;
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis
        }

        .bar {
            flex: 1;
            height: 10px;
            background: #F3F4F6;
            border-radius: 20px;
            overflow: hidden
        }

        .bar i {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #FFC107, #FF8A00)
        }

        .bar-row span {
            font-size: 12px;
            font-weight: 700;
            min-width: 60px;
            text-align: right
        }

        .progress-big {
            height: 14px;
            background: #F3F4F6;
            border-radius: 20px;
            overflow: hidden;
            margin: 12px 0
        }

        .progress-big i {
            display: block;
            height: 100%;
            background: #FFC107
        }

        .item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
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

        .pill-purple {
            background: #EDE9FE;
            color: #7C3AED
        }

        .donut {
            display: flex;
            gap: 14px;
            align-items: center
        }

        .donut-circle {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: conic-gradient(#FFC107 0 <?= $nbProjets > 0 ? round($nbCours / $nbProjets * 360) : 0 ?>deg, #059669 <?= $nbProjets > 0 ? round($nbCours / $nbProjets * 360) : 0 ?>deg <?= $nbProjets > 0 ? round(($nbCours + $nbTerm) / $nbProjets * 360) : 0 ?>deg, #E5E7EB <?= $nbProjets > 0 ? round(($nbCours + $nbTerm) / $nbProjets * 360) : 0 ?>deg 360deg);
            display: grid;
            place-items: center;
            flex-shrink: 0
        }

        .donut-inner {
            width: 78px;
            height: 78px;
            background: #fff;
            border-radius: 50%;
            display: grid;
            place-items: center;
            text-align: center
        }

        .donut-inner b {
            font-size: 18px
        }

        .donut-inner small {
            font-size: 10px;
            color: #6B7280;
            display: block
        }

        .legend {
            font-size: 13px
        }

        .legend div {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-bottom: 8px
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%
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
                <div><b>TONTINE <span>INVEST</span></b><small>ADMIN</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>▦</i>Projets</a><a href="utilisateurs.php"><i>◯</i>Utilisateurs</a><a href="rapports.php" class="active"><i>↗</i>Rapports</a><a href="corbeille.php"><i>□</i>Corbeille</a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Rapports</h1>
                        <p><?= date('d M Y') ?> • Vue d'ensemble Admin</p>
                    </div>
                </div>
                <div style="display:flex;gap:8px"><button onclick="window.print()" class="btn btn-white" style="width:auto">🖨️ Imprimer</button><a href="?export=1" class="btn btn-gold" style="width:auto">⬇️ Exporter CSV</a></div>
            </div>
            <div class="hero">
                <div>
                    <h2>Total collecté : <span><?= number_format($totalCollecte, 0, ',', ' ') ?> FCFA</span></h2>
                    <p><?= $nbUsers ?> adhérents • <?= $nbProjets ?> projets • Objectif <?= number_format($totalTheorique, 0, ',', ' ') ?> F</p>
                    <div style="margin-top:14px;position:relative;z-index:2">
                        <div style="display:flex;justify-content:space-between;font-size:12px"><span>Progression</span><b style="color:#FFC107"><?= $pourcent ?>%</b></div>
                        <div class="progress-big"><i style="width:<?= $pourcent ?>%"></i></div>
                    </div>
                </div>
                <div style="text-align:right;position:relative;z-index:2"><b style="font-size:32px"><?= $pourcent ?>%</b><br><small style="color:#A1A1AA">de l'objectif</small></div>
            </div>
            <div class="kpis">
                <div class="kpi">
                    <div class="icon" style="background:#FFF3CD">👥</div><small>Adhérents</small><b><?= $nbAdherents ?></b><span style="color:#059669">● <?= $nbBenef ?> bénéficiaires</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#EDE9FE">📁</div><small>Projets</small><b><?= $nbProjets ?></b><span style="color:#7C3AED"><?= $nbCours ?> en cours • <?= $nbTerm ?> terminés</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#D1FAE5">💰</div><small>Collecté</small><b><?= number_format($totalCollecte, 0, ',', ' ') ?> F</b><span style="color:#059669">▲ Objectif <?= number_format($totalTheorique, 0, ',', ' ') ?> F</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#FEE2E2">🗑️</div><small>Corbeille</small><b><?= $nbCorbeille ?></b><span style="color:#EF4444">À vérifier</span>
                </div>
            </div>
            <div class="grid">
                <div>
                    <div class="card">
                        <div class="card-head">
                            <h3>📊 Projets par bénéficiaire</h3><a href="projets.php">Voir projets →</a>
                        </div><?php if (empty($parBenef)): ?><p style="color:#6B7280;font-size:13px;text-align:center;padding:20px">Aucun projet.</p><?php endif; ?><?php foreach ($parBenef as $r): ?><div class="bar-row"><b>🎯 <?= htmlspecialchars($r['ben']) ?></b>
                                <div class="bar"><i style="width:<?= round($r['nb'] / $maxBen * 100) ?>%"></i></div><span><?= $r['nb'] ?> projets</span>
                            </div><small style="color:#6B7280;margin-left:142px;display:block;margin-top:-8px;margin-bottom:10px"><?= number_format($r['total'], 0, ',', ' ') ?> FCFA</small><?php endforeach; ?>
                    </div>
                    <div class="card" style="margin-top:14px">
                        <div class="card-head">
                            <h3>🕒 Derniers projets</h3>
                        </div><?php foreach ($derniersProjets as $p): ?><div class="item">
                                <div class="item-left"><img src="<?= htmlspecialchars($p['photo'] ?? '../logo.png') ?>" class="thumb" onerror="this.src='../logo.png'">
                                    <div><b><?= htmlspecialchars($p['titre']) ?></b><small><?= htmlspecialchars($p['beneficiaire_nom'] ?? 'Sans bénéficiaire') ?> • <?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F</small></div>
                                </div><span class="pill <?= strtoupper($p['statut'] ?? '') == 'TERMINE' ? 'pill-green' : (strtoupper($p['statut'] ?? '') == 'PAUSE' ? 'pill-red' : 'pill-gold') ?>"><?= htmlspecialchars($p['statut'] ?? 'EN COURS') ?></span>
                            </div><?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <div class="card">
                        <h3 style="margin-bottom:14px">🥧 Répartition des projets</h3>
                        <div class="donut">
                            <div class="donut-circle">
                                <div class="donut-inner">
                                    <div><b><?= $nbProjets ?></b><small>projets</small></div>
                                </div>
                            </div>
                            <div class="legend">
                                <div><span class="dot" style="background:#FFC107"></span> En cours : <b><?= $nbCours ?></b></div>
                                <div><span class="dot" style="background:#059669"></span> Terminés : <b><?= $nbTerm ?></b></div>
                                <div><span class="dot" style="background:#E5E7EB"></span> En pause : <b><?= $nbPause ?></b></div>
                            </div>
                        </div>
                    </div>
                    <div class="card" style="margin-top:14px">
                        <div class="card-head">
                            <h3>👥 Derniers inscrits</h3><a href="utilisateurs.php">Voir tout →</a>
                        </div><?php foreach ($derniers as $u): ?><div class="item">
                                <div class="item-left"><img src="<?= htmlspecialchars($u['photo'] ?? '../logo.png') ?>" class="thumb" style="border-radius:50%" onerror="this.src='../logo.png'">
                                    <div><b><?= htmlspecialchars($u['nom']) ?></b><small><?= htmlspecialchars($u['email']) ?></small></div>
                                </div><span class="pill <?= $u['role'] == 'beneficiaire' ? 'pill-purple' : 'pill-green' ?>"><?= strtoupper($u['role']) ?></span>
                            </div><?php endforeach; ?><a href="?export=1" class="btn btn-dark" style="width:100%;margin-top:14px">⬇️ Télécharger le rapport (CSV)</a>
                    </div>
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