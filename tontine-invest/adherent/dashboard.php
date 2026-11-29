<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('adherent');
$user = currentUser();
$projets = [];
try {
    $projets = $pdo->query("SELECT * FROM projets WHERE statut='EN COURS' ORDER BY id DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
}
$nbProjets = 0;
try {
    $nbProjets = $pdo->query("SELECT COUNT(*) FROM projets WHERE statut='EN COURS'")->fetchColumn();
} catch (Exception $e) {
}
$mesPaiements = 0;
$totalPaye = 0;
try {
    $pdo->query("SELECT 1 FROM paiements LIMIT 1");
    $s = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(montant),0) FROM paiements WHERE utilisateur_id=?");
    $s->execute([$user['id']]);
    [$mesPaiements, $totalPaye] = $s->fetch(PDO::FETCH_NUM);
} catch (Exception $e) {
}
$prenom = explode(' ', $user['nom'])[0];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard - Adhérent</title>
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
            width: auto;
            padding: 12px 18px;
            position: relative;
            z-index: 2
        }

        .kpis {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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

        .grid-projets {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-top: 16px
        }

        .projet-card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            overflow: hidden
        }

        .projet-card img {
            width: 100%;
            height: 140px;
            object-fit: cover
        }

        .projet-body {
            padding: 16px
        }

        .projet-body h3 {
            font-size: 16px
        }

        .projet-body p {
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

        .pay-box {
            margin-top: 14px;
            background: #FFFBEA;
            border: 1px solid #FEF3C7;
            border-radius: 14px;
            padding: 14px;
            font-size: 13px
        }

        .pay-box b {
            display: block;
            margin-bottom: 4px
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

            .grid-projets {
                grid-template-columns: 1fr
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
                <div><b>TONTINE <span>INVEST</span></b><small>ADHÉRENT</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php" class="active"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>▦</i>Projets</a><a href="paiements.php"><i>💰</i>Mes Paiements</a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
            <div class="me"><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                <div><b><?= htmlspecialchars($user['nom']) ?></b><br><small>Adhérent</small></div>
            </div>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Bonjour, <?= htmlspecialchars($prenom) ?> 👋</h1>
                        <p><?= date('d M Y') ?> • Bienvenue dans ta tontine</p>
                    </div>
                </div><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" style="width:42px;height:42px;border-radius:50%;object-fit:cover;cursor:pointer" onerror="this.src='../logo.png'" onclick="location.href='profil.php'">
            </div>
            <div class="hero">
                <div>
                    <h2>Tu as payé <span><?= number_format($totalPaye, 0, ',', ' ') ?> FCFA</span></h2>
                    <p><?= $mesPaiements ?> versement(s) • <?= $nbProjets ?> projets en cours</p>
                </div><a href="projets.php" class="btn btn-gold">Voir les projets</a>
            </div>
            <div class="kpis">
                <div class="kpi">
                    <div class="icon" style="background:#FFF3CD">📁</div><small>Projets en cours</small><b><?= $nbProjets ?></b><span style="color:#059669">● Disponibles</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#D1FAE5">💰</div><small>J'ai payé</small><b><?= number_format($totalPaye, 0, ',', ' ') ?> F</b><span style="color:#059669"><?= $mesPaiements ?> versement(s)</span>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#FFF3CD">⭐</div><small>Ma cote</small><b><?= str_repeat('⭐', (int)($user['cote'] ?? 5)) ?></b><span style="color:#7A5A00"><?= (int)($user['cote'] ?? 5) ?>/5</span>
                </div>
            </div>
            <div class="pay-box"><b>💳 Comment payer ?</b>Orange Money : <b>74 03 09 49</b> &nbsp;•&nbsp; Moov / Wave : <b>64 71 69 09</b><br><small style="color:#6B7280">Envoie ta cotisation puis va dans "Mes Paiements" pour enregistrer ton paiement.</small></div>
            <div class="grid-projets"><?php foreach ($projets as $p): ?><div class="projet-card"><img src="<?= htmlspecialchars($p['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                        <div class="projet-body">
                            <div style="display:flex;justify-content:space-between;align-items:center"><span class="pill pill-gold">EN COURS</span><b><?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F</b></div>
                            <h3 style="margin-top:10px"><?= htmlspecialchars($p['titre']) ?></h3>
                            <p><?= htmlspecialchars(substr($p['description'] ?? '', 0, 90)) ?></p><small style="color:#6B7280">🎯 Bénéficiaire : <?= htmlspecialchars($p['beneficiaire_nom'] ?? '—') ?> • ⏱ <?= htmlspecialchars($p['duree'] ?? 12) ?> mois</small>
                            <div class="bar"><i style="width:62%"></i></div>
                        </div>
                    </div><?php endforeach; ?></div>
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