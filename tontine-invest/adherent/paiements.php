<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('adherent');
$user = currentUser();
// Créer la table si elle n'existe pas
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS paiements (id INT AUTO_INCREMENT PRIMARY KEY, utilisateur_id INT, projet_id INT, montant DECIMAL(15,2), methode VARCHAR(50), reference VARCHAR(100), statut VARCHAR(20) DEFAULT 'en_attente', date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP)");
} catch (Exception $e) {
}
$msg = '';
$ok = '';
$projets = $pdo->query("SELECT * FROM projets ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $projet_id = (int)($_POST['projet_id'] ?? 0);
    $montant = (float)($_POST['montant'] ?? 0);
    $methode = $_POST['methode'] ?? 'Orange Money';
    $ref = trim($_POST['reference'] ?? '');
    if ($projet_id && $montant > 0) {
        $pdo->prepare("INSERT INTO paiements(utilisateur_id,projet_id,montant,methode,reference,statut) VALUES(?,?,?,?,?,'en_attente')")->execute([$user['id'], $projet_id, $montant, $methode, $ref]);
        $ok = '✅ Paiement enregistré ! L\'Admin va le valider.';
    } else $msg = '⚠️ Projet et montant obligatoires.';
}
$s = $pdo->prepare("SELECT p.*, pr.titre FROM paiements p LEFT JOIN projets pr ON pr.id=p.projet_id WHERE p.utilisateur_id=? ORDER BY p.id DESC");
$s->execute([$user['id']]);
$mes = $s->fetchAll(PDO::FETCH_ASSOC);
$total = 0;
foreach ($mes as $m) $total += (float)$m['montant'];
$preselected = (int)($_GET['projet_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mes Paiements - Adhérent</title>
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
            max-width: 1000px;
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

        .grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 16px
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

        input,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            font-size: 14px;
            background: #F9FAFB;
            outline: none;
            margin-bottom: 12px
        }

        input:focus,
        select:focus {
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

        .item b {
            font-size: 14px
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

        .pill-yellow {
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
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>▦</i>Projets</a><a href="paiements.php" class="active"><i>💰</i>Mes Paiements</a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar"><button class="menu-btn" id="menuBtn">☰</button>
                <div>
                    <h1>Mes Paiements 💰</h1>
                    <p>Total payé : <b><?= number_format($total, 0, ',', ' ') ?> FCFA</b> • <?= count($mes) ?> versement(s)</p>
                </div>
            </div><?php if ($ok): ?><div class="alert alert-ok"><?= $ok ?></div><?php endif; ?><?php if ($msg): ?><div class="alert alert-err"><?= $msg ?></div><?php endif; ?><div class="grid">
                <div class="card" style="border:2px solid #FFC107">
                    <h3>➕ Enregistrer un paiement</h3>
                    <div style="background:#FFFBEA;border-radius:12px;padding:12px;font-size:13px;margin-bottom:14px"><b>1.</b> Envoie l'argent :<br>🟠 Orange Money : <b>74 03 09 49</b><br>🔵 Moov / Wave : <b>64 71 69 09</b><br><b>2.</b> Remplis ce formulaire.</div>
                    <form method="POST"><label>Projet</label><select name="projet_id" required>
                            <option value="">-- Choisir un projet --</option><?php foreach ($projets as $p): ?><option value="<?= $p['id'] ?>" <?= $preselected == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['titre']) ?> — <?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F</option><?php endforeach; ?>
                        </select><label>Montant (FCFA)</label><input type="number" name="montant" required placeholder="50000"><label>Méthode</label><select name="methode">
                            <option>Orange Money</option>
                            <option>Moov Money</option>
                            <option>Wave</option>
                            <option>Espèces</option>
                        </select><label>Référence / Numéro de transaction (optionnel)</label><input name="reference" placeholder="Ex: TX123456"><button class="btn btn-gold">✅ Enregistrer le paiement</button></form>
                </div>
                <div class="card">
                    <h3>📜 Historique</h3><?php if (empty($mes)): ?><p style="color:#6B7280;font-size:13px;text-align:center;padding:20px">Aucun paiement pour le moment.</p><?php endif; ?><?php foreach ($mes as $m): $st = strtolower($m['statut'] ?? 'en_attente'); ?><div class="item">
                            <div><b><?= htmlspecialchars($m['titre'] ?? 'Projet') ?></b><br><small><?= htmlspecialchars($m['methode']) ?> • <?= htmlspecialchars($m['reference'] ?: 'Sans ref') ?> • <?= date('d/m/Y', strtotime($m['date_paiement'])) ?></small></div>
                            <div style="text-align:right"><b><?= number_format($m['montant'], 0, ',', ' ') ?> F</b><br><span class="pill <?= $st == 'valide' ? 'pill-green' : ($st == 'refuse' ? 'pill-red' : 'pill-yellow') ?>"><?= $st == 'valide' ? '✅ VALIDÉ' : ($st == 'refuse' ? '❌ REFUSÉ' : '⏳ EN ATTENTE') ?></span></div>
                        </div><?php endforeach; ?>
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