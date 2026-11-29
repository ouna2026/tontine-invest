<?php // index.php 
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>TONTINE INVEST</title>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#FFC107">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="logo.png">
    <link rel="icon" href="logo.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #070707;
            color: #fff
        }

        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 20px;
            background: rgba(7, 7, 7, .9);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 193, 7, .3)
        }

        header .logo {
            display: flex;
            align-items: center;
            gap: 10px
        }

        header .logo img {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            object-fit: cover
        }

        header b {
            font-size: 20px
        }

        header b span {
            color: #FFC107
        }

        header nav {
            display: flex;
            gap: 8px;
            flex-wrap: wrap
        }

        header nav a {
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            padding: 8px 12px;
            border-radius: 20px;
            background: rgba(255, 255, 255, .1);
            text-decoration: none
        }

        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 110px 20px 40px;
            background: linear-gradient(135deg, #070707, #2E1065 55%, #FFC107 160%)
        }

        .hero img.main-logo {
            width: 110px;
            height: 110px;
            border-radius: 28px;
            object-fit: cover;
            box-shadow: 0 0 0 4px #FFC107, 0 20px 40px rgba(0, 0, 0, .5)
        }

        .hero h1 {
            font-size: 46px;
            line-height: 1.1;
            margin: 18px 0
        }

        .hero h1 span {
            color: #FFC107
        }

        .hero p {
            opacity: .9;
            line-height: 1.6;
            max-width: 600px;
            margin: 0 auto
        }

        .btn-main {
            display: inline-block;
            background: #FFC107;
            color: #000;
            padding: 14px 26px;
            border-radius: 30px;
            font-weight: 900;
            margin-top: 22px;
            text-decoration: none
        }

        .btn-ghost {
            display: inline-block;
            background: rgba(255, 255, 255, .15);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, .3);
            padding: 14px 26px;
            border-radius: 30px;
            font-weight: 800;
            margin-top: 22px;
            margin-left: 10px;
            text-decoration: none
        }

        .section {
            background: #fff;
            color: #111;
            padding: 50px 16px
        }

        .wrap {
            max-width: 1150px;
            margin: 0 auto
        }

        .wrap h2 {
            text-align: center;
            font-size: 32px
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 28px
        }

        .card {
            border-radius: 24px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .1);
            display: flex;
            flex-direction: column
        }

        .card-top {
            height: 130px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 55px
        }

        .card-body {
            padding: 18px;
            text-align: center;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1
        }

        .card-body p {
            font-size: 13px;
            color: #64748B;
            line-height: 1.5;
            flex: 1
        }

        .btn {
            display: block;
            padding: 13px;
            border-radius: 14px;
            font-weight: 900;
            font-size: 14px;
            color: #fff;
            text-decoration: none
        }

        .paiement {
            background: linear-gradient(135deg, #070707, #2E1065);
            padding: 50px 16px;
            text-align: center
        }

        .numeros {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            max-width: 1000px;
            margin: 24px auto 0
        }

        .numero {
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 20px;
            padding: 20px
        }

        .numero small {
            color: #FFC107;
            font-weight: 800
        }

        footer {
            background: #070707;
            text-align: center;
            padding: 22px;
            font-size: 13px
        }

        footer span {
            color: #FFC107
        }

        @media(max-width:900px) {

            .grid,
            .numeros {
                grid-template-columns: repeat(2, 1fr)
            }

            .hero h1 {
                font-size: 32px
            }
        }

        @media(max-width:520px) {

            .grid,
            .numeros {
                grid-template-columns: 1fr
            }

            header nav {
                display: none
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="logo"><img src="logo.png"><b>TONTINE <span>INVEST</span></b></div>
        <nav><a href="superadmin/connexion.php">👑 SuperAdmin</a><a href="admin/connexion.php">🛡️ Admin</a><a href="adherent/connexion.php">👥 Adhérent</a><a href="beneficiaire/connexion.php">💎 Bénéficiaire</a></nav>
    </header>
    <div class="hero">
        <div><img src="logo.png" class="main-logo">
            <p style="color:#FFC107;font-weight:800;letter-spacing:2px;font-size:12px;margin-top:16px">✦ BAMAKO • MALI • 100% CONFIANCE ✦</p>
            <h1>La Tontine Qui Change<br><span>Tout. Pour Tout Le Monde.</span></h1>
            <p>Tu cotises avec ta communauté. Tu paies en 1 clic avec Orange, Moov, Wave ou SAMA. Et quand c'est ton tour, <b style="color:#FFC107">tu reçois ton argent.</b></p><a href="adherent/connexion.php?mode=inscription" class="btn-main">🚀 Créer mon compte gratuit</a><a href="#espaces" class="btn-ghost">Découvrir ↓</a>
        </div>
    </div>
    <div class="section" id="espaces">
        <div class="wrap">
            <h2>Choisis Ton Espace 👇</h2>
            <div class="grid">
                <div class="card">
                    <div class="card-top" style="background:linear-gradient(135deg,#070707,#FFC107)">👑</div>
                    <div class="card-body">
                        <h3>SuperAdmin</h3>
                        <p>Le boss. Il crée tout le monde, voit tout, gère tout.</p><a href="superadmin/connexion.php" class="btn" style="background:#FFC107;color:#000">Entrer 👑</a>
                    </div>
                </div>
                <div class="card">
                    <div class="card-top" style="background:linear-gradient(135deg,#1D4ED8,#60A5FA)">🛡️</div>
                    <div class="card-body">
                        <h3>Admin</h3>
                        <p>Crée ses projets, gère ses membres, choisit les bénéficiaires.</p><a href="admin/connexion.php" class="btn" style="background:#1D4ED8">Entrer 🛡️</a>
                    </div>
                </div>
                <div class="card">
                    <div class="card-top" style="background:linear-gradient(135deg,#059669,#34D399)">👥</div>
                    <div class="card-body">
                        <h3>Adhérent</h3>
                        <p>Tu t'inscris en 1 minute, tu rejoins les projets, tu paies.</p><a href="adherent/connexion.php?mode=inscription" class="btn" style="background:#059669">Créer mon compte 🚀</a><small>Déjà membre ? <a href="adherent/connexion.php">Se connecter</a></small>
                    </div>
                </div>
                <div class="card">
                    <div class="card-top" style="background:linear-gradient(135deg,#5B21B6,#C084FC)">💎</div>
                    <div class="card-body">
                        <h3>Bénéficiaire</h3>
                        <p>Ton tour est arrivé. Tu vois ton projet et ton montant.</p><a href="beneficiaire/connexion.php" class="btn" style="background:#5B21B6">Entrer 💎</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="paiement">
        <h2>Paie En <span style="color:#FFC107">1 Clic</span> 📱</h2>
        <div class="numeros">
            <div class="numero">
                <div style="font-size:36px">🟠</div><b>Orange Money</b><br><small>+223 74 03 09 49</small>
            </div>
            <div class="numero">
                <div style="font-size:36px">🔵</div><b>Moov Money</b><br><small>+223 64 71 69 09</small>
            </div>
            <div class="numero">
                <div style="font-size:36px">🔷</div><b>Wave</b><br><small>+223 64 71 69 09</small>
            </div>
            <div class="numero">
                <div style="font-size:36px">🟣</div><b>SAMA Money</b><br><small>+223 99 33 59 28</small>
            </div>
        </div>
    </div>
    <footer><img src="logo.png" style="width:44px;height:44px;border-radius:12px;object-fit:cover"><br><b>TONTINE <span>INVEST</span></b> — Bamako, Mali<br>Orange : +223 74 03 09 49 • Moov / Wave : +223 64 71 69 09 • SAMA : +223 99 33 59 28</footer>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js')
        }
    </script>
</body>

</html>