<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('superadmin');

// 1. On s'assure que la table a les BONNES colonnes, sinon on la recrée
function checkCorbeille($pdo)
{
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM corbeille")->fetchAll(PDO::FETCH_COLUMN, 0);
        if (!in_array('type', $cols) || !in_array('data', $cols) || !in_array('date_suppression', $cols)) {
            $pdo->exec("DROP TABLE IF EXISTS corbeille");
            $pdo->exec("CREATE TABLE corbeille (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(50), nom VARCHAR(255), email VARCHAR(255), data TEXT, date_suppression DATETIME DEFAULT CURRENT_TIMESTAMP)");
        }
    } catch (Exception $e) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS corbeille (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(50), nom VARCHAR(255), email VARCHAR(255), data TEXT, date_suppression DATETIME DEFAULT CURRENT_TIMESTAMP)");
    }
}
checkCorbeille($pdo);

// RESTAURER
if (isset($_GET['restaurer'])) {
    $id = (int)$_GET['restaurer'];
    $s = $pdo->prepare("SELECT * FROM corbeille WHERE id=?");
    $s->execute([$id]);
    $item = $s->fetch();
    if ($item) {
        $data = json_decode($item['data'] ?? '{}', true) ?: [];
        $ok = false;
        if ($item['type'] == 'utilisateur' && !empty($data)) {
            $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=?");
            $check->execute([$data['email'] ?? '']);
            if ($check->fetch()) {
                header("Location: corbeille.php?err=email_existe");
                exit;
            }
            unset($data['id']);
            try {
                $cols = array_keys($data);
                $place = implode(',', array_fill(0, count($cols), '?'));
                $pdo->prepare("INSERT INTO utilisateurs(" . implode(',', $cols) . ") VALUES($place)")->execute(array_values($data));
                $ok = true;
            } catch (Exception $e) {
                try {
                    $pdo->prepare("INSERT INTO utilisateurs(nom,email,telephone,mot_de_passe,role,statut,photo,adresse,cote) VALUES(?,?,?,?,?,?,?,?,?)")->execute([$data['nom'] ?? $item['nom'], $data['email'] ?? $item['email'], $data['telephone'] ?? '', $data['mot_de_passe'] ?? password_hash('123456', PASSWORD_DEFAULT), $data['role'] ?? 'adherent', $data['statut'] ?? 'actif', $data['photo'] ?? '../logo.png', $data['adresse'] ?? '', $data['cote'] ?? 5]);
                    $ok = true;
                } catch (Exception $e2) {
                }
            }
        }
        if ($item['type'] == 'projet' && !empty($data)) {
            unset($data['id']);
            try {
                $cols = array_keys($data);
                $place = implode(',', array_fill(0, count($cols), '?'));
                $pdo->prepare("INSERT INTO projets(" . implode(',', $cols) . ") VALUES($place)")->execute(array_values($data));
                $ok = true;
            } catch (Exception $e) {
                try {
                    $pdo->prepare("INSERT INTO projets(titre,description,cotisation,duree,statut,photo,beneficiaire_id,beneficiaire_nom) VALUES(?,?,?,?,?,?,?,?)")->execute([$data['titre'] ?? $item['nom'], $data['description'] ?? '', $data['cotisation'] ?? 0, $data['duree'] ?? 12, $data['statut'] ?? 'EN COURS', $data['photo'] ?? '../logo.png', $data['beneficiaire_id'] ?? null, $data['beneficiaire_nom'] ?? '']);
                    $ok = true;
                } catch (Exception $e2) {
                }
            }
        }
        if ($ok) {
            $pdo->prepare("DELETE FROM corbeille WHERE id=?")->execute([$id]);
            header("Location: corbeille.php?ok=restaure");
            exit;
        } else {
            header("Location: corbeille.php?err=restaure");
            exit;
        }
    }
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM corbeille WHERE id=?")->execute([(int)$_GET['delete']]);
    header("Location: corbeille.php?ok=supprime");
    exit;
}
if (isset($_GET['vider'])) {
    $pdo->exec("DELETE FROM corbeille");
    header("Location: corbeille.php?ok=vide");
    exit;
}

$filtre = $_GET['filtre'] ?? 'tout';
if ($filtre == 'tout') $items = $pdo->query("SELECT * FROM corbeille ORDER BY date_suppression DESC")->fetchAll(PDO::FETCH_ASSOC);
else {
    $s = $pdo->prepare("SELECT * FROM corbeille WHERE type=? ORDER BY date_suppression DESC");
    $s->execute([$filtre]);
    $items = $s->fetchAll(PDO::FETCH_ASSOC);
}
$nbTotal = $pdo->query("SELECT COUNT(*) FROM corbeille")->fetchColumn();
$nbUsers = $pdo->query("SELECT COUNT(*) FROM corbeille WHERE type='utilisateur'")->fetchColumn();
$nbProjets = $pdo->query("SELECT COUNT(*) FROM corbeille WHERE type='projet'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Corbeille - SuperAdmin</title>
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

        .btn-light {
            background: #F2F2F7;
            color: #111
        }

        .btn-red {
            background: #FF3B30;
            color: #fff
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

        .kpis {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 16px
        }

        .kpi {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            padding: 18px;
            display: flex;
            gap: 14px;
            align-items: center
        }

        .kpi .icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            font-size: 20px
        }

        .kpi small {
            color: #6B7280;
            font-size: 12px
        }

        .kpi b {
            font-size: 22px;
            display: block
        }

        .card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            padding: 20px
        }

        .chips {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 16px
        }

        .chips a {
            font-size: 13px;
            font-weight: 700;
            padding: 9px 16px;
            border-radius: 20px;
            background: #fff;
            border: 1px solid #E5E7EB
        }

        .chips a.active {
            background: #000;
            color: #fff
        }

        .item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding: 14px 0;
            border-bottom: 1px solid #F3F4F6
        }

        .item:last-child {
            border: 0
        }

        .item-left {
            display: flex;
            gap: 14px;
            align-items: center;
            min-width: 0
        }

        .thumb {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            object-fit: cover;
            background: #F3F4F6;
            display: grid;
            place-items: center;
            font-size: 20px;
            flex-shrink: 0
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

        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap
        }

        .actions a {
            font-size: 11px;
            font-weight: 700;
            padding: 8px 11px;
            border-radius: 9px
        }

        .a-restore {
            background: #D1FAE5;
            color: #059669
        }

        .a-del {
            background: #111;
            color: #fff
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

        .empty {
            text-align: center;
            padding: 50px 20px
        }

        .empty .big {
            font-size: 50px
        }

        .empty h3 {
            margin: 10px 0 6px
        }

        .empty p {
            color: #6B7280;
            font-size: 13px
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
        }

        @media(max-width:540px) {
            .main {
                padding: 14px
            }

            .item {
                flex-direction: column;
                align-items: flex-start
            }

            .actions {
                width: 100%
            }
        }
    </style>
</head>

<body>
    <div class="layout">
        <aside class="sidebar" id="sidebar">
            <div class="logo"><img src="../logo.png">
                <div><b>TONTINE <span>INVEST</span></b><small>SUPERADMIN</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>▦</i>Projets</a><a href="utilisateurs.php"><i>◯</i>Utilisateurs</a><a href="rapports.php"><i>↗</i>Rapports</a><a href="corbeille.php" class="active"><i>□</i>Corbeille <?php if ($nbTotal > 0): ?><span style="margin-left:auto;background:#FF3B30;color:#fff;font-size:11px;min-width:20px;height:20px;border-radius:10px;display:grid;place-items:center;padding:0 6px"><?= $nbTotal ?></span><?php endif; ?></a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Corbeille</h1>
                        <p><?= $nbTotal ?> élément(s) • Tu peux restaurer</p>
                    </div>
                </div><?php if ($nbTotal > 0): ?><a href="?vider=1" class="btn btn-red" style="width:auto" onclick="return confirm('Vider TOUTE la corbeille ?')">🗑️ Vider tout</a><?php endif; ?>
            </div>
            <?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">✅ <?= $_GET['ok'] == 'restaure' ? 'Restauré !' : ($_GET['ok'] == 'supprime' ? 'Supprimé définitivement !' : 'Corbeille vidée !') ?></div><?php endif; ?>
            <?php if (isset($_GET['err'])): ?><div class="alert alert-err">⚠️ <?= $_GET['err'] == 'email_existe' ? 'Email déjà existant.' : 'Impossible de restaurer.' ?></div><?php endif; ?>
            <div class="kpis">
                <div class="kpi">
                    <div class="icon" style="background:#FEE2E2">🗑️</div>
                    <div><small>Total</small><b><?= $nbTotal ?></b></div>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#E0E7FF">👥</div>
                    <div><small>Utilisateurs</small><b><?= $nbUsers ?></b></div>
                </div>
                <div class="kpi">
                    <div class="icon" style="background:#FFF3CD">📁</div>
                    <div><small>Projets</small><b><?= $nbProjets ?></b></div>
                </div>
            </div>
            <div class="chips"><a href="?filtre=tout" class="<?= $filtre == 'tout' ? 'active' : '' ?>">Tout (<?= $nbTotal ?>)</a><a href="?filtre=utilisateur" class="<?= $filtre == 'utilisateur' ? 'active' : '' ?>">👥 Utilisateurs (<?= $nbUsers ?>)</a><a href="?filtre=projet" class="<?= $filtre == 'projet' ? 'active' : '' ?>">📁 Projets (<?= $nbProjets ?>)</a></div>
            <div class="card">
                <?php if (empty($items)): ?><div class="empty">
                        <div class="big">🎉</div>
                        <h3>Corbeille vide</h3>
                        <p>Rien à restaurer. Tout est en ordre.</p><a href="dashboard.php" class="btn btn-dark" style="margin-top:16px">← Retour au tableau de bord</a>
                    </div><?php endif; ?>
                <?php foreach ($items as $it): $data = json_decode($it['data'] ?? '{}', true) ?: [];
                    $isUser = $it['type'] == 'utilisateur'; ?>
                    <div class="item">
                        <div class="item-left">
                            <div class="thumb"><?= $isUser ? '👤' : '📁' ?></div>
                            <div style="min-width:0"><b><?= htmlspecialchars($it['nom'] ?: ($data['titre'] ?? 'Sans nom')) ?></b><small><?= $isUser ? htmlspecialchars($it['email'] ?? '') : 'Projet • ' . number_format($data['cotisation'] ?? 0, 0, ',', ' ') . ' F' ?> • Supprimé le <?= date('d/m/Y à H:i', strtotime($it['date_suppression'] ?? 'now')) ?></small><br><small style="color:#9CA3AF"><?= $isUser ? 'Rôle : ' . htmlspecialchars($data['role'] ?? 'adherent') : 'Bénéficiaire : ' . htmlspecialchars($data['beneficiaire_nom'] ?? '—') ?></small></div>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end"><span class="pill <?= $isUser ? 'pill-blue' : 'pill-gold' ?>"><?= strtoupper($it['type']) ?></span>
                            <div class="actions"><a href="?restaurer=<?= $it['id'] ?>" class="a-restore">↩️ Restaurer</a><a href="?delete=<?= $it['id'] ?>" class="a-del" onclick="return confirm('Supprimer DÉFINITIVEMENT ?')">🗑️ Supprimer définitivement</a></div>
                        </div>
                    </div>
                <?php endforeach; ?>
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