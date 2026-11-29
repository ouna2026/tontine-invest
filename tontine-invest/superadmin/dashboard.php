<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
requireLogin('superadmin');
$user = currentUser();
$nbUsers = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$nbProjets = $pdo->query("SELECT COUNT(*) FROM projets")->fetchColumn();
$nbPaiements = 0;
$total = 0;
try {
    $nbPaiements = $pdo->query("SELECT COUNT(*) FROM paiements")->fetchColumn();
    $total = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiements")->fetchColumn();
} catch (Exception $e) {
}
$nbCorbeille = 0;
try {
    $nbCorbeille = $pdo->query("SELECT COUNT(*) FROM corbeille")->fetchColumn();
} catch (Exception $e) {
}
$projets = $pdo->query("SELECT * FROM projets ORDER BY id DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
$users = $pdo->query("SELECT * FROM utilisateurs ORDER BY id DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard - SuperAdmin</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="manifest" href="../manifest.json">
    <meta name="theme-color" content="#FFC107">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="../logo.png">
    <link rel="icon" href="../logo.png">
</head>

<body>
    <div class="layout">

        <aside class="sidebar" id="sidebar">
            <div class="logo"><img src="../logo.png">
                <div><b>TONTINE <span>INVEST</span></b><small>SUPERADMIN</small></div>
            </div>
            <input class="search" placeholder="🔍 Rechercher...">
            <nav class="nav">
                <p>MENU PRINCIPAL</p>
                <a href="dashboard.php" class="active"><span class="icon">📊</span>Tableau de bord</a>
                <a href="projets.php"><span class="icon">📁</span>Projets <span class="badge-count"><?= $nbProjets ?></span></a>
                <a href="utilisateurs.php"><span class="icon">👥</span>Utilisateurs <span class="badge-count"><?= $nbUsers ?></span></a>
                <p>GESTION</p>
                <a href="rapports.php"><span class="icon">📈</span>Rapports</a>
                <a href="corbeille.php"><span class="icon">🗑️</span>Corbeille <?php if ($nbCorbeille > 0): ?><span class="badge-count"><?= $nbCorbeille ?></span><?php endif; ?></a>
                <a href="profil.php"><span class="icon">👤</span>Mon Profil</a>
            </nav>
            <a href="../logout.php" class="btn btn-red" style="margin-top:6px">🚪 Déconnexion</a>
            <div class="user-mini"><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" onerror="this.src='../logo.png'">
                <div style="flex:1;min-width:0"><b><?= htmlspecialchars($user['nom']) ?></b><br><small>👑 SuperAdmin</small></div><span>✓</span>
            </div>
        </aside>

        <div class="overlay" id="overlay"></div>

        <main class="main">
            <div class="topbar">
                <div class="topbar-left"><button class="menu-btn" id="menuBtn">☰</button>
                    <div>
                        <h1>Tableau de bord</h1>
                        <p>Bonjour, <?= htmlspecialchars($user['nom']) ?> 👑</p>
                    </div>
                </div>
                <div class="topbar-right"><button class="icon-btn hide-mob">🔔<span class="notif-dot"></span></button><button class="icon-btn hide-mob" onclick="location.href='profil.php'">⚙️</button><img src="<?= htmlspecialchars($user['photo'] ?? '../logo.png') ?>" class="avatar-top" onerror="this.src='../logo.png'" onclick="location.href='profil.php'"></div>
            </div>

            <div class="welcome">
                <div>
                    <h2>Bienvenue Boss, <span><?= htmlspecialchars(explode(' ', $user['nom'])[0]) ?> 👑</span></h2>
                    <p>Tu contrôles tout Tontine Invest. <?= $nbUsers ?> utilisateurs • <?= $nbProjets ?> projets • <?= number_format($total, 0, ',', ' ') ?> FCFA collectés.</p>
                </div><a href="projets.php" class="btn btn-gold">+ Nouveau projet</a>
            </div>

            <div class="grid4">
                <div class="card stat">
                    <div class="stat-icon" style="background:#FEF3C7">👥</div>
                    <div><small>Utilisateurs</small>
                        <div class="big"><?= $nbUsers ?></div><span class="up" style="color:#059669">● Actifs</span>
                    </div>
                </div>
                <div class="card stat">
                    <div class="stat-icon" style="background:#EDE9FE">📁</div>
                    <div><small>Projets</small>
                        <div class="big"><?= $nbProjets ?></div><span class="up" style="color:#7C3AED">● En cours</span>
                    </div>
                </div>
                <div class="card stat">
                    <div class="stat-icon" style="background:#D1FAE5">💰</div>
                    <div><small>Total collecté</small>
                        <div class="big"><?= number_format($total, 0, ',', ' ') ?> F</div><span class="up" style="color:#059669">▲ +12% ce mois</span>
                    </div>
                </div>
                <div class="card stat">
                    <div class="stat-icon" style="background:#FEE2E2">🗑️</div>
                    <div><small>Corbeille</small>
                        <div class="big"><?= $nbCorbeille ?></div><span class="up" style="color:#EF4444">À vérifier</span>
                    </div>
                </div>
            </div>

            <div class="grid2">
                <div class="card">
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <h3>📁 Derniers projets</h3><a href="projets.php" style="font-size:12px;font-weight:800;color:#FFC107">Voir tout →</a>
                    </div>
                    <?php if (empty($projets)): ?><p style="color:#6B7280;font-size:13px;margin-top:14px">Aucun projet pour le moment. Crée le premier.</p><?php endif; ?>
                    <?php foreach ($projets as $p): ?><div class="row">
                            <div><b><?= htmlspecialchars($p['titre']) ?></b><br><small><?= number_format($p['cotisation'] ?? 0, 0, ',', ' ') ?> F • <?= htmlspecialchars($p['statut'] ?? 'EN COURS') ?></small>
                                <div class="progress">
                                    <div style="width:65%"></div>
                                </div>
                            </div><span class="pill pill-gold">EN COURS</span>
                        </div><?php endforeach; ?>
                    <a href="projets.php" class="btn btn-gold" style="margin-top:14px">+ Créer un projet</a>
                </div>

                <div class="card">
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <h3>👥 Derniers utilisateurs</h3><a href="utilisateurs.php" style="font-size:12px;font-weight:800;color:#FFC107">Voir tout →</a>
                    </div>
                    <?php foreach ($users as $u): ?><div class="row">
                            <div style="display:flex;gap:10px;align-items:center"><img src="<?= htmlspecialchars($u['photo'] ?: '../logo.png') ?>" class="avatar" onerror="this.src='../logo.png'">
                                <div><b><?= htmlspecialchars($u['nom']) ?></b><br><small><?= htmlspecialchars($u['email']) ?></small></div>
                            </div><span class="pill pill-purple"><?= htmlspecialchars($u['role']) ?></span>
                        </div><?php endforeach; ?>
                    <a href="utilisateurs.php" class="btn btn-dark" style="margin-top:14px">+ Ajouter utilisateur</a>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px"><a href="rapports.php" class="btn btn-white">📈 Rapports</a><a href="corbeille.php" class="btn btn-white">🗑️ Corbeille</a></div>
                </div>
            </div>

            <p style="text-align:center;color:#9CA3AF;font-size:11px;margin:20px 0 10px"><b style="color:#FFC107">TONTINE INVEST</b> — Bamako • Orange +223 74 03 09 49 • Moov/Wave +223 64 71 69 09</p>
        </main>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar'),
            overlay = document.getElementById('overlay'),
            btn = document.getElementById('menuBtn');

        function toggleMenu(force) {
            const open = force !== undefined ? force : !sidebar.classList.contains('open');
            sidebar.classList.toggle('open', open);
            overlay.classList.toggle('show', open);
        }
        btn.addEventListener('click', e => {
            e.stopPropagation();
            toggleMenu()
        });
        overlay.addEventListener('click', () => toggleMenu(false));
        document.addEventListener('click', e => {
            if (window.innerWidth <= 900 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !btn.contains(e.target)) toggleMenu(false);
        });
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('http://localhost:8080/tontine-invest/sw.js', {
                scope: 'http://localhost:8080/tontine-invest/'
            })
        }
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', e => {
            e.preventDefault();
            deferredPrompt = e;
            if (!document.getElementById('btn-install')) {
                const b = document.createElement('button');
                b.id = 'btn-install';
                b.textContent = '📲 Installer Tontine INVEST';
                b.style.cssText = 'position:fixed;bottom:16px;left:50%;transform:translateX(-50%);background:#FFC107;color:#000;border:0;padding:14px 22px;border-radius:30px;font-weight:900;z-index:9999;box-shadow:0 10px 30px rgba(0,0,0,.4);cursor:pointer';
                b.onclick = () => {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then(() => {
                        deferredPrompt = null;
                        b.remove()
                    })
                };
                document.body.appendChild(b)
            }
        });
    </script>
</body>

</html>