<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('superadmin');

function ensureCol($pdo, $table, $col, $def)
{
    $cols = $pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array($col, $cols)) {
        try {
            $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def");
        } catch (Exception $e) {
        }
    }
}
ensureCol($pdo, 'projets', 'statut', "VARCHAR(20) DEFAULT 'EN COURS'");
ensureCol($pdo, 'projets', 'photo', "VARCHAR(255) DEFAULT '../logo.png'");
ensureCol($pdo, 'projets', 'description', "TEXT");
ensureCol($pdo, 'projets', 'duree', "INT DEFAULT 12");
ensureCol($pdo, 'projets', 'cotisation', "DECIMAL(15,2) DEFAULT 0");
ensureCol($pdo, 'projets', 'titre', "VARCHAR(255)");
ensureCol($pdo, 'projets', 'beneficiaire_id', "INT DEFAULT NULL");
ensureCol($pdo, 'projets', 'beneficiaire_nom', "VARCHAR(255) DEFAULT NULL");
@mkdir(__DIR__ . '/../uploads', 0777, true);

// Liste des bénéficiaires pour le select
$beneficiaires = $pdo->query("SELECT * FROM utilisateurs WHERE role='beneficiaire' ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);

// ACTIONS
if (isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $s = $pdo->prepare("SELECT * FROM projets WHERE id=?");
    $s->execute([$id]);
    $d = $s->fetch();
    if ($d) {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS corbeille (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(50), nom VARCHAR(255), email VARCHAR(255), data TEXT, date_suppression DATETIME DEFAULT CURRENT_TIMESTAMP)");
            $pdo->prepare("INSERT INTO corbeille(type,nom,data) VALUES('projet',?,?)")->execute([$d['titre'], json_encode($d)]);
        } catch (Exception $e) {
        }
        $pdo->prepare("DELETE FROM projets WHERE id=?")->execute([$id]);
    }
    header("Location: projets.php?ok=supprime");
    exit;
}
if (isset($_GET['pause'])) {
    $pdo->prepare("UPDATE projets SET statut='PAUSE' WHERE id=?")->execute([(int)$_GET['pause']]);
    header("Location: projets.php");
    exit;
}
if (isset($_GET['reprendre'])) {
    $pdo->prepare("UPDATE projets SET statut='EN COURS' WHERE id=?")->execute([(int)$_GET['reprendre']]);
    header("Location: projets.php");
    exit;
}
if (isset($_GET['terminer'])) {
    $pdo->prepare("UPDATE projets SET statut='TERMINE' WHERE id=?")->execute([(int)$_GET['terminer']]);
    header("Location: projets.php");
    exit;
}

// AJOUT / MODIF
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $cotisation = (float)($_POST['cotisation'] ?? 0);
    $duree = (int)($_POST['duree'] ?? 12);
    $statut = $_POST['statut'] ?? 'EN COURS';
    $beneficiaire_id = $_POST['beneficiaire_id'] !== '' ? (int)$_POST['beneficiaire_id'] : null;
    $beneficiaire_nom = '';
    if ($beneficiaire_id) {
        $sb = $pdo->prepare("SELECT nom FROM utilisateurs WHERE id=?");
        $sb->execute([$beneficiaire_id]);
        $tb = $sb->fetch();
        $beneficiaire_nom = $tb['nom'] ?? '';
    } else {
        $beneficiaire_nom = trim($_POST['beneficiaire_libre'] ?? '');
    } // si pas dans la liste, on tape le nom
    $idEdit = (int)($_POST['id_edit'] ?? 0);
    $photo = null;
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $name = 'projet_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/' . $name)) $photo = '../uploads/' . $name;
        }
    }
    if ($titre && $cotisation > 0) {
        if ($idEdit > 0) {
            if ($photo) $pdo->prepare("UPDATE projets SET titre=?, description=?, cotisation=?, duree=?, statut=?, photo=?, beneficiaire_id=?, beneficiaire_nom=? WHERE id=?")->execute([$titre, $desc, $cotisation, $duree, $statut, $photo, $beneficiaire_id, $beneficiaire_nom, $idEdit]);
            else $pdo->prepare("UPDATE projets SET titre=?, description=?, cotisation=?, duree=?, statut=?, beneficiaire_id=?, beneficiaire_nom=? WHERE id=?")->execute([$titre, $desc, $cotisation, $duree, $statut, $beneficiaire_id, $beneficiaire_nom, $idEdit]);
            header("Location: projets.php?ok=modifie");
            exit;
        } else {
            $pdo->prepare("INSERT INTO projets(titre,description,cotisation,duree,statut,photo,beneficiaire_id,beneficiaire_nom) VALUES(?,?,?,?,?,?,?,?)")->execute([$titre, $desc, $cotisation, $duree, $statut, $photo ?: '../logo.png', $beneficiaire_id, $beneficiaire_nom]);
            header("Location: projets.php?ok=ajoute");
            exit;
        }
    } else $msg = '⚠️ Titre et cotisation obligatoires.';
}

// FILTRE PAR BÉNÉFICIAIRE
$filtreBen = trim($_GET['beneficiaire'] ?? '');
$q = trim($_GET['q'] ?? '');
if ($filtreBen !== '') {
    $stmt = $pdo->prepare("SELECT * FROM projets WHERE beneficiaire_nom LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$filtreBen%"]);
} elseif ($q) {
    $stmt = $pdo->prepare("SELECT * FROM projets WHERE titre LIKE ? OR beneficiaire_nom LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$q%", "%$q%"]);
} else $stmt = $pdo->query("SELECT * FROM projets ORDER BY id DESC");
$projets = $stmt->fetchAll(PDO::FETCH_ASSOC);
$edit = null;
if (isset($_GET['edit_id'])) {
    $s = $pdo->prepare("SELECT * FROM projets WHERE id=?");
    $s->execute([(int)$_GET['edit_id']]);
    $edit = $s->fetch();
}
$showForm = isset($_GET['ajouter']) || $edit || $msg;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Projets - SuperAdmin</title>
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

        .card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            padding: 20px
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px
        }

        label {
            font-size: 12px;
            font-weight: 700;
            display: block;
            margin-bottom: 6px
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            font-size: 14px;
            background: #F9FAFB;
            outline: none
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #FFC107;
            background: #fff
        }

        .grid-projets {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 16px
        }

        .projet-card {
            background: #fff;
            border: 1px solid #EDEDEF;
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column
        }

        .projet-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            background: #F3F4F6
        }

        .projet-body {
            padding: 16px;
            flex: 1
        }

        .projet-body h3 {
            font-size: 16px
        }

        .projet-body p {
            color: #6B7280;
            font-size: 12px;
            margin-top: 6px;
            line-height: 1.5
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

        .pill-grey {
            background: #F3F4F6;
            color: #6B7280
        }

        .pill-blue {
            background: #E0E7FF;
            color: #3730A3
        }

        .benef {
            margin-top: 10px;
            background: #FFFBEA;
            border: 1px solid #FEF3C7;
            border-radius: 12px;
            padding: 10px 12px;
            display: flex;
            gap: 10px;
            align-items: center;
            font-size: 13px
        }

        .benef b {
            font-size: 13px
        }

        .benef small {
            display: block;
            color: #6B7280;
            font-size: 11px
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

        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            padding: 14px 16px;
            border-top: 1px solid #F3F4F6
        }

        .actions a {
            font-size: 11px;
            font-weight: 700;
            padding: 7px 10px;
            border-radius: 9px
        }

        .a-edit {
            background: #FFF3CD;
            color: #92400E
        }

        .a-pause {
            background: #FEE2E2;
            color: #DC2626
        }

        .a-play {
            background: #D1FAE5;
            color: #059669
        }

        .a-del {
            background: #111;
            color: #fff
        }

        .a-finish {
            background: #E0E7FF;
            color: #3730A3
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

        .search-row {
            display: flex;
            gap: 10px
        }

        .search-row input {
            flex: 1
        }

        .chips {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 12px
        }

        .chips a {
            font-size: 12px;
            font-weight: 700;
            padding: 8px 12px;
            border-radius: 20px;
            background: #fff;
            border: 1px solid #E5E7EB
        }

        .chips a.active {
            background: #000;
            color: #fff
        }

        .overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            z-index: 90
        }

        @media(max-width:1000px) {
            .grid-projets {
                grid-template-columns: repeat(2, 1fr)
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

            .form-grid {
                grid-template-columns: 1fr
            }
        }

        @media(max-width:540px) {
            .main {
                padding: 14px
            }

            .grid-projets {
                grid-template-columns: 1fr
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
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php" class="active"><i>▦</i>Projets</a><a href="utilisateurs.php"><i>◯</i>Utilisateurs</a><a href="rapports.php"><i>↗</i>Rapports</a><a href="corbeille.php"><i>□</i>Corbeille</a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Projets</h1>
                        <p><?= count($projets) ?> projets • Chaque projet = un bénéficiaire</p>
                    </div>
                </div><a href="?ajouter=1" class="btn btn-gold" style="width:auto">+ Nouveau projet</a>
            </div>
            <?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">✅ Projet <?= htmlspecialchars($_GET['ok']) ?> !</div><?php endif; ?><?php if ($msg): ?><div class="alert alert-err"><?= $msg ?></div><?php endif; ?>
            <?php if ($showForm): ?>
                <div class="card" style="border:2px solid #FFC107;margin-bottom:6px">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                        <h3><?= $edit ? '✏️ Modifier le projet' : '➕ Nouveau projet' ?></h3><a href="projets.php" class="btn btn-light" style="width:auto;padding:8px 14px">✕ Fermer</a>
                    </div>
                    <form method="POST" enctype="multipart/form-data"><input type="hidden" name="id_edit" value="<?= $edit['id'] ?? 0 ?>">
                        <div style="display:flex;gap:14px;align-items:center;margin-bottom:14px"><img src="<?= htmlspecialchars($edit['photo'] ?? '../logo.png') ?>" style="width:70px;height:70px;border-radius:14px;object-fit:cover;border:2px solid #FFC107" onerror="this.src='../logo.png'">
                            <div><label>📸 Photo du projet</label><input type="file" name="photo" accept="image/*"></div>
                        </div>
                        <div class="form-grid">
                            <div><label>Titre du projet *</label><input name="titre" required value="<?= htmlspecialchars($edit['titre'] ?? '') ?>" placeholder="Ex: Tontine Or 50 000F"></div>
                            <div><label>Cotisation (FCFA) *</label><input type="number" name="cotisation" required value="<?= htmlspecialchars($edit['cotisation'] ?? '') ?>" placeholder="50000"></div>
                            <div style="grid-column:1/-1;background:#FFFBEA;border:1px solid #FEF3C7;border-radius:14px;padding:14px"><label>🎯 CE PROJET CONCERNE QUEL BÉNÉFICIAIRE ? *</label><select name="beneficiaire_id" id="selBen" onchange="document.getElementById('benLibre').style.display=this.value===''?'block':'none'">
                                    <option value="">-- Choisir un bénéficiaire --</option><?php foreach ($beneficiaires as $b): ?><option value="<?= $b['id'] ?>" <?= ($edit['beneficiaire_id'] ?? '') == $b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['nom']) ?> — <?= htmlspecialchars($b['email']) ?></option><?php endforeach; ?>
                                </select>
                                <div id="benLibre" style="display:<?= ($edit['beneficiaire_id'] ?? '') ? 'none' : 'block' ?>;margin-top:10px"><label>Ou taper le nom si pas dans la liste :</label><input name="beneficiaire_libre" placeholder="Ex: Awa Traoré" value="<?= htmlspecialchars($edit['beneficiaire_nom'] ?? '') ?>"></div><?php if (empty($beneficiaires)): ?><p style="font-size:12px;color:#92400E;margin-top:8px">⚠️ Aucun bénéficiaire dans la base. Crée d'abord un utilisateur avec rôle <b>Bénéficiaire</b> dans Utilisateurs, ou tape son nom ci-dessus.</p><?php endif; ?>
                            </div>
                            <div><label>Durée (mois)</label><input type="number" name="duree" value="<?= htmlspecialchars($edit['duree'] ?? 12) ?>"></div>
                            <div><label>Statut</label><select name="statut">
                                    <option value="EN COURS" <?= ($edit['statut'] ?? '') == 'EN COURS' ? 'selected' : '' ?>>En cours</option>
                                    <option value="PAUSE" <?= ($edit['statut'] ?? '') == 'PAUSE' ? 'selected' : '' ?>>Pause</option>
                                    <option value="TERMINE" <?= ($edit['statut'] ?? '') == 'TERMINE' ? 'selected' : '' ?>>Terminé</option>
                                </select></div>
                            <div style="grid-column:1/-1"><label>Description</label><textarea name="description" rows="3" placeholder="Décris le projet..."><?= htmlspecialchars($edit['description'] ?? '') ?></textarea></div>
                        </div>
                        <button class="btn btn-gold" style="margin-top:16px;width:100%"><?= $edit ? '💾 Enregistrer' : '✅ Créer le projet' ?></button>
                    </form>
                </div>
            <?php endif; ?>
            <div class="card">
                <form class="search-row" method="GET"><input name="q" placeholder="🔍 Rechercher projet ou bénéficiaire..." value="<?= htmlspecialchars($q) ?>"><button class="btn btn-dark" style="width:auto">Rechercher</button></form>
                <div class="chips"><a href="projets.php" class="<?= $filtreBen == '' ? 'active' : '' ?>">Tous</a><?php foreach ($beneficiaires as $b): ?><a href="?beneficiaire=<?= urlencode($b['nom']) ?>" class="<?= $filtreBen == $b['nom'] ? 'active' : '' ?>">🎯 <?= htmlspecialchars($b['nom']) ?></a><?php endforeach; ?></div>
            </div>
            <div class="grid-projets">
                <?php if (empty($projets)): ?><div class="card" style="grid-column:1/-1;text-align:center;color:#6B7280">Aucun projet. Clique sur + Nouveau projet.</div><?php endif; ?>
                <?php foreach ($projets as $p): $st = strtoupper($p['statut'] ?? 'EN COURS');
                    $ben = $p['beneficiaire_nom'] ?? ''; ?>
                    <div class="projet-card"><img src="<?= htmlspecialchars($p['photo'] ?: '../logo.png') ?>" onerror="this.src='../logo.png'">
                        <div class="projet-body">
                            <div style="display:flex;justify-content:space-between;align-items:center"><span class="pill <?= $st == 'EN COURS' ? 'pill-gold' : ($st == 'TERMINE' ? 'pill-green' : ($st == 'PAUSE' ? 'pill-red' : 'pill-grey')) ?>"><?= $st ?></span><b style="font-size:14px"><?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F</b></div>
                            <h3 style="margin-top:10px"><?= htmlspecialchars($p['titre']) ?></h3>
                            <p><?= htmlspecialchars(substr($p['description'] ?? 'Projet Tontine Invest', 0, 110)) ?></p>
                            <div class="benef">🎯 <div><b><?= $ben ? htmlspecialchars($ben) : 'Aucun bénéficiaire' ?></b><small>Bénéficiaire du projet</small></div><a href="?beneficiaire=<?= urlencode($ben) ?>" class="pill pill-blue" style="margin-left:auto">Voir ses projets</a></div>
                            <small style="color:#6B7280">⏱ <?= htmlspecialchars($p['duree'] ?? 12) ?> mois • 💰 <?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F / membre</small>
                            <div class="bar"><i style="width:<?= $st == 'TERMINE' ? '100' : ($st == 'PAUSE' ? '20' : '62') ?>%"></i></div>
                        </div>
                        <div class="actions"><a href="?edit_id=<?= $p['id'] ?>" class="a-edit">✏️ Modifier</a><?php if ($st == 'EN COURS'): ?><a href="?pause=<?= $p['id'] ?>" class="a-pause">⏸️ Pause</a><a href="?terminer=<?= $p['id'] ?>" class="a-finish">✅ Terminer</a><?php elseif ($st == 'PAUSE'): ?><a href="?reprendre=<?= $p['id'] ?>" class="a-play">▶️ Reprendre</a><?php endif; ?><a href="?supprimer=<?= $p['id'] ?>" class="a-del" onclick="return confirm('Mettre ce projet en corbeille ?')">🗑️ Supprimer</a></div>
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