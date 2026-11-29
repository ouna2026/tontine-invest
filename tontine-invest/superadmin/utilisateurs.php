<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('superadmin');
$user = currentUser();

// Colonnes manquantes
foreach (['statut' => "ALTER TABLE utilisateurs ADD COLUMN statut VARCHAR(20) DEFAULT 'actif'", 'photo' => "ALTER TABLE utilisateurs ADD COLUMN photo VARCHAR(255) DEFAULT '../logo.png'", 'adresse' => "ALTER TABLE utilisateurs ADD COLUMN adresse TEXT", 'cote' => "ALTER TABLE utilisateurs ADD COLUMN cote INT DEFAULT 5"] as $col => $sql) {
    try {
        $pdo->query("SELECT $col FROM utilisateurs LIMIT 1");
    } catch (Exception $e) {
        try {
            $pdo->exec($sql);
        } catch (Exception $e2) {
        }
    }
}
@mkdir(__DIR__ . '/../uploads', 0777, true);

// ACTIONS
if (isset($_GET['bloquer'])) {
    $pdo->prepare("UPDATE utilisateurs SET statut='bloque' WHERE id=?")->execute([(int)$_GET['bloquer']]);
    header("Location: utilisateurs.php?ok=bloque");
    exit;
}
if (isset($_GET['debloquer'])) {
    $pdo->prepare("UPDATE utilisateurs SET statut='actif' WHERE id=?")->execute([(int)$_GET['debloquer']]);
    header("Location: utilisateurs.php?ok=debloque");
    exit;
}
if (isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
    $s->execute([$id]);
    $del = $s->fetch();
    if ($del && $del['email'] !== 'superadmin@tontine.ml') {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS corbeille (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(50), nom VARCHAR(255), email VARCHAR(255), data TEXT, date_suppression DATETIME DEFAULT CURRENT_TIMESTAMP)");
            $pdo->prepare("INSERT INTO corbeille(type,nom,email,data) VALUES('utilisateur',?,?,?)")->execute([$del['nom'], $del['email'], json_encode($del)]);
        } catch (Exception $e) {
        }
        $pdo->prepare("DELETE FROM utilisateurs WHERE id=?")->execute([$id]);
    }
    header("Location: utilisateurs.php?ok=supprime");
    exit;
}

// UPLOAD PHOTO
function uploadPhoto()
{
    if (empty($_FILES['photo']['name'])) return null;
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return null;
    $name = 'user_' . time() . '_' . rand(100, 999) . '.' . $ext;
    $dest = __DIR__ . '/../uploads/' . $name;
    if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) return '../uploads/' . $name;
    return null;
}

// AJOUT / MODIF
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tel = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $cote = (int)($_POST['cote'] ?? 5);
    $role = $_POST['role'] ?? 'adherent';
    $statut = $_POST['statut'] ?? 'actif';
    $mdp = $_POST['mot_de_passe'] ?? '';
    $idEdit = (int)($_POST['id_edit'] ?? 0);
    $photo = uploadPhoto();
    if ($nom && $email) {
        if ($idEdit > 0) {
            if ($photo) {
                if ($mdp) $pdo->prepare("UPDATE utilisateurs SET nom=?,telephone=?,email=?,role=?,statut=?,adresse=?,cote=?,photo=?,mot_de_passe=? WHERE id=?")->execute([$nom, $tel, $email, $role, $statut, $adresse, $cote, $photo, password_hash($mdp, PASSWORD_DEFAULT), $idEdit]);
                else $pdo->prepare("UPDATE utilisateurs SET nom=?,telephone=?,email=?,role=?,statut=?,adresse=?,cote=?,photo=? WHERE id=?")->execute([$nom, $tel, $email, $role, $statut, $adresse, $cote, $photo, $idEdit]);
            } else {
                if ($mdp) $pdo->prepare("UPDATE utilisateurs SET nom=?,telephone=?,email=?,role=?,statut=?,adresse=?,cote=?,mot_de_passe=? WHERE id=?")->execute([$nom, $tel, $email, $role, $statut, $adresse, $cote, password_hash($mdp, PASSWORD_DEFAULT), $idEdit]);
                else $pdo->prepare("UPDATE utilisateurs SET nom=?,telephone=?,email=?,role=?,statut=?,adresse=?,cote=? WHERE id=?")->execute([$nom, $tel, $email, $role, $statut, $adresse, $cote, $idEdit]);
            }
            header("Location: utilisateurs.php?ok=modifie");
            exit;
        } else {
            $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=?");
            $check->execute([$email]);
            if ($check->fetch()) $msg = '⚠️ Email déjà utilisé.';
            else {
                $pdo->prepare("INSERT INTO utilisateurs(nom,telephone,email,mot_de_passe,role,statut,adresse,cote,photo) VALUES(?,?,?,?,?,?,?,?,?)")->execute([$nom, $tel, $email, password_hash($mdp ?: '123456', PASSWORD_DEFAULT), $role, $statut, $adresse, $cote, $photo ?: '../logo.png']);
                header("Location: utilisateurs.php?ok=ajoute");
                exit;
            }
        }
    } else $msg = '⚠️ Nom et email obligatoires.';
}

$q = trim($_GET['q'] ?? '');
if ($q) {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE nom LIKE ? OR email LIKE ? OR adresse LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$q%", "%$q%", "%$q%"]);
} else $stmt = $pdo->query("SELECT * FROM utilisateurs ORDER BY id DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$editUser = null;
if (isset($_GET['edit_id'])) {
    $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
    $s->execute([(int)$_GET['edit_id']]);
    $editUser = $s->fetch();
}
$showForm = isset($_GET['ajouter']) || $editUser || $msg;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Utilisateurs - SuperAdmin</title>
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

        .search-row {
            display: flex;
            gap: 10px;
            margin-bottom: 16px
        }

        .search-row input {
            flex: 1
        }

        .table-wrap {
            overflow-x: auto
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 820px
        }

        th {
            text-align: left;
            color: #6B7280;
            font-size: 11px;
            padding: 12px 10px
        }

        td {
            padding: 12px 10px;
            border-top: 1px solid #F3F4F6;
            vertical-align: middle
        }

        .avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover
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

        .pill-grey {
            background: #F3F4F6;
            color: #6B7280
        }

        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap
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

        .a-block {
            background: #FEE2E2;
            color: #DC2626
        }

        .a-unblock {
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

        .photo-preview {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #FFC107
        }

        .stars {
            color: #FFC107;
            font-size: 13px;
            letter-spacing: 1px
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

            .form-grid {
                grid-template-columns: 1fr
            }

            .search-row {
                flex-direction: column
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
                <div><b>TONTINE <span>INVEST</span></b><small>SUPERADMIN</small></div>
            </div>
            <nav class="nav"><a href="dashboard.php"><i>◉</i>Tableau de bord</a><a href="projets.php"><i>▦</i>Projets</a><a href="utilisateurs.php" class="active"><i>◯</i>Utilisateurs</a><a href="rapports.php"><i>↗</i>Rapports</a><a href="corbeille.php"><i>□</i>Corbeille</a><a href="profil.php"><i>◎</i>Mon Profil</a></nav><a href="../logout.php" class="btn" style="background:#FF3B30;color:#fff">Déconnexion</a>
        </aside>
        <div class="overlay" id="overlay"></div>
        <main class="main">
            <div class="topbar">
                <div style="display:flex;gap:12px;align-items:center"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Utilisateurs</h1>
                        <p><?= count($users) ?> utilisateurs • Photo, adresse, cote</p>
                    </div>
                </div><a href="?ajouter=1" class="btn btn-gold" style="width:auto;padding:12px 18px">+ Ajouter</a>
            </div>
            <?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">✅ Utilisateur <?= htmlspecialchars($_GET['ok']) ?> !</div><?php endif; ?><?php if ($msg): ?><div class="alert alert-err"><?= $msg ?></div><?php endif; ?>
            <?php if ($showForm): ?>
                <div class="card" style="margin-bottom:16px;border:2px solid #FFC107">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                        <h3><?= $editUser ? '✏️ Modifier ' . htmlspecialchars($editUser['nom']) : '➕ Ajouter un utilisateur' ?></h3><a href="utilisateurs.php" class="btn btn-light" style="width:auto;padding:8px 14px">✕ Fermer</a>
                    </div>
                    <form method="POST" enctype="multipart/form-data"><input type="hidden" name="id_edit" value="<?= $editUser['id'] ?? 0 ?>">
                        <div style="display:flex;gap:16px;align-items:center;margin-bottom:16px"><img id="preview" src="<?= htmlspecialchars($editUser['photo'] ?? '../logo.png') ?>" class="photo-preview" onerror="this.src='../logo.png'">
                            <div><label>📸 Photo de profil</label><input type="file" name="photo" accept="image/*" onchange="document.getElementById('preview').src=URL.createObjectURL(this.files[0])"><small style="color:#6B7280">JPG, PNG, WebP</small></div>
                        </div>
                        <div class="form-grid">
                            <div><label>Nom complet *</label><input name="nom" required value="<?= htmlspecialchars($editUser['nom'] ?? '') ?>" placeholder="Mamadou Diallo"></div>
                            <div><label>Email *</label><input type="email" name="email" required value="<?= htmlspecialchars($editUser['email'] ?? '') ?>" placeholder="ex@email.com"></div>
                            <div><label>Téléphone</label><input name="telephone" value="<?= htmlspecialchars($editUser['telephone'] ?? '') ?>" placeholder="74 03 09 49"></div>
                            <div><label>Adresse</label><input name="adresse" value="<?= htmlspecialchars($editUser['adresse'] ?? '') ?>" placeholder="Ex: Badalabougou, Bamako"></div>
                            <div><label>Rôle</label><select name="role">
                                    <option value="adherent" <?= ($editUser['role'] ?? '') == 'adherent' ? 'selected' : '' ?>>Adhérent</option>
                                    <option value="beneficiaire" <?= ($editUser['role'] ?? '') == 'beneficiaire' ? 'selected' : '' ?>>Bénéficiaire</option>
                                    <option value="admin" <?= ($editUser['role'] ?? '') == 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="superadmin" <?= ($editUser['role'] ?? '') == 'superadmin' ? 'selected' : '' ?>>SuperAdmin</option>
                                </select></div>
                            <div><label>Cote / Fiabilité (1 à 5 ⭐)</label><select name="cote">
                                    <option value="5" <?= ($editUser['cote'] ?? 5) == 5 ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ Excellent (5)</option>
                                    <option value="4" <?= ($editUser['cote'] ?? 5) == 4 ? 'selected' : '' ?>>⭐⭐⭐⭐ Très bon (4)</option>
                                    <option value="3" <?= ($editUser['cote'] ?? 5) == 3 ? 'selected' : '' ?>>⭐⭐⭐ Moyen (3)</option>
                                    <option value="2" <?= ($editUser['cote'] ?? 5) == 2 ? 'selected' : '' ?>>⭐⭐ Faible (2)</option>
                                    <option value="1" <?= ($editUser['cote'] ?? 5) == 1 ? 'selected' : '' ?>>⭐ Mauvais (1)</option>
                                </select></div>
                            <div><label>Statut</label><select name="statut">
                                    <option value="actif" <?= ($editUser['statut'] ?? 'actif') == 'actif' ? 'selected' : '' ?>>Actif</option>
                                    <option value="bloque" <?= ($editUser['statut'] ?? '') == 'bloque' ? 'selected' : '' ?>>Bloqué</option>
                                </select></div>
                            <div><label>Mot de passe <?= $editUser ? '(vide = ne pas changer)' : '(vide = 123456)' ?></label><input type="password" name="mot_de_passe" placeholder="••••••••"></div>
                        </div><button class="btn btn-gold" style="margin-top:16px"><?= $editUser ? '💾 Enregistrer' : '✅ Créer' ?></button>
                    </form>
                </div>
            <?php endif; ?>
            <div class="card">
                <form class="search-row" method="GET"><input name="q" placeholder="🔍 Nom, email ou adresse..." value="<?= htmlspecialchars($q) ?>"><button class="btn btn-dark" style="width:auto">Rechercher</button></form>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Adresse</th>
                                <th>Cote</th>
                                <th>Rôle</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?><tr>
                                    <td colspan="6" style="text-align:center;padding:30px;color:#6B7280">Aucun utilisateur.</td>
                                </tr><?php endif; ?>
                            <?php foreach ($users as $u): $st = strtolower($u['statut'] ?? 'actif');
                                $cote = (int)($u['cote'] ?? 5);
                                $isMe = $u['id'] == $user['id']; ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;gap:12px;align-items:center"><img src="<?= htmlspecialchars($u['photo'] ?: '../logo.png') ?>" class="avatar" onerror="this.src='../logo.png'">
                                            <div><b><?= htmlspecialchars($u['nom']) ?></b><br><small style="color:#6B7280"><?= htmlspecialchars($u['email']) ?> • <?= htmlspecialchars($u['telephone'] ?? '') ?></small></div>
                                        </div>
                                    </td>
                                    <td style="max-width:160px"><small><?= htmlspecialchars($u['adresse'] ?: '—') ?></small></td>
                                    <td><span class="stars"><?= str_repeat('⭐', $cote) ?></span><br><small style="color:#6B7280"><?= $cote ?>/5</small></td>
                                    <td><span class="pill <?= $u['role'] == 'superadmin' ? 'pill-gold' : ($u['role'] == 'admin' ? 'pill-blue' : ($u['role'] == 'beneficiaire' ? 'pill-purple' : 'pill-green')) ?>"><?= strtoupper($u['role']) ?></span></td>
                                    <td><span class="pill <?= $st == 'bloque' ? 'pill-red' : 'pill-green' ?>"><?= $st == 'bloque' ? '🔒 BLOQUÉ' : '● ACTIF' ?></span></td>
                                    <td>
                                        <div class="actions"><a href="?edit_id=<?= $u['id'] ?>" class="a-edit">✏️ Modifier</a><?php if (!$isMe): ?><?php if ($st == 'bloque'): ?><a href="?debloquer=<?= $u['id'] ?>" class="a-unblock">🔓 Débloquer</a><?php else: ?><a href="?bloquer=<?= $u['id'] ?>" class="a-block">🔒 Bloquer</a><?php endif; ?><a href="?supprimer=<?= $u['id'] ?>" class="a-del" onclick="return confirm('Mettre en corbeille ?')">🗑️ Supprimer</a><?php else: ?><span class="pill pill-grey">C'est toi</span><?php endif; ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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