<?php
session_start();
$_SESSION = [];
session_destroy();
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email=?");
    $stmt->execute([$email]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($u && password_verify($mdp, $u['mot_de_passe'])) {
        $role = strtolower(trim($u['role'] ?? ''));
        if ($role === 'beneficiaire') {
            if (strtolower($u['statut'] ?? 'actif') === 'bloque') $erreur = '⛔ Compte bloqué. Contacte l\'Admin.';
            else {
                loginUser($u);
                header("Location: dashboard.php");
                exit;
            }
        } else $erreur = '⛔ Ce compte est "' . $u['role'] . '". Va sur la page ' . $u['role'] . '.';
    } else $erreur = '❌ Email ou mot de passe incorrect.';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Connexion Bénéficiaire - Tontine Invest</title>
    <link rel="icon" href="../logo.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #2d0a5e, #7C3AED, #FFC107);
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 16px
        }

        .card {
            background: #fff;
            border-radius: 24px;
            padding: 32px;
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .3)
        }

        .logo {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            object-fit: cover;
            border: 3px solid #7C3AED;
            margin: 0 auto 14px
        }

        .card h1 {
            font-size: 22px
        }

        .card h1 span {
            color: #7C3AED
        }

        .card p {
            color: #6B7280;
            font-size: 13px;
            margin: 8px 0 20px
        }

        label {
            display: block;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            margin: 12px 0 6px
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            font-size: 14px;
            background: #F9FAFB;
            outline: none
        }

        input:focus {
            border-color: #7C3AED;
            background: #fff
        }

        .btn {
            width: 100%;
            border: 0;
            border-radius: 12px;
            padding: 14px;
            font-weight: 800;
            font-size: 15px;
            cursor: pointer;
            background: #7C3AED;
            color: #fff;
            margin-top: 18px
        }

        .err {
            background: #FEE2E2;
            color: #991B1B;
            padding: 12px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 12px
        }

        .back {
            display: block;
            margin-top: 16px;
            font-size: 13px;
            color: #6B7280;
            text-decoration: none
        }

        .badge {
            display: inline-block;
            background: #EDE9FE;
            color: #7C3AED;
            font-size: 11px;
            font-weight: 800;
            padding: 5px 12px;
            border-radius: 20px;
            margin-bottom: 12px
        }
    </style>
</head>

<body>
    <div class="card"><img src="../logo.png" class="logo" onerror="this.style.display='none'">
        <div class="badge">🎯 BÉNÉFICIAIRE</div>
        <h1>Connexion <span>Bénéficiaire</span></h1>
        <p>Vois tes projets et ton argent</p><?php if ($erreur): ?><div class="err"><?= $erreur ?></div><?php endif; ?><form method="POST"><label>Email</label><input type="email" name="email" required placeholder="ton email"><label>Mot de passe</label><input type="password" name="mot_de_passe" required placeholder="••••••••"><button class="btn">🚀 Se connecter</button></form><a href="../index.php" class="back">← Retour à l'accueil</a>
    </div>
</body>

</html><?php
        session_start();
        $_SESSION = [];
        session_destroy();
        session_start();
        require_once __DIR__ . '/../config/db.php';
        require_once __DIR__ . '/../config/session.php';
        $erreur = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $mdp = $_POST['mot_de_passe'] ?? $_POST['password'] ?? '';
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email=?");
            $stmt->execute([$email]);
            $u = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($u && password_verify($mdp, $u['mot_de_passe'])) {
                $role = strtolower(trim($u['role'] ?? ''));
                if ($role === 'beneficiaire') {
                    if (strtolower($u['statut'] ?? 'actif') === 'bloque') $erreur = '⛔ Compte bloqué. Contacte l\'Admin.';
                    else {
                        loginUser($u);
                        header("Location: dashboard.php");
                        exit;
                    }
                } else $erreur = '⛔ Ce compte est "' . $u['role'] . '". Va sur la page ' . $u['role'] . '.';
            } else $erreur = '❌ Email ou mot de passe incorrect.';
        }
        ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Connexion Bénéficiaire - Tontine Invest</title>
    <link rel="icon" href="../logo.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #2d0a5e, #7C3AED, #FFC107);
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 16px
        }

        .card {
            background: #fff;
            border-radius: 24px;
            padding: 32px;
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .3)
        }

        .logo {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            object-fit: cover;
            border: 3px solid #7C3AED;
            margin: 0 auto 14px
        }

        .card h1 {
            font-size: 22px
        }

        .card h1 span {
            color: #7C3AED
        }

        .card p {
            color: #6B7280;
            font-size: 13px;
            margin: 8px 0 20px
        }

        label {
            display: block;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            margin: 12px 0 6px
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            font-size: 14px;
            background: #F9FAFB;
            outline: none
        }

        input:focus {
            border-color: #7C3AED;
            background: #fff
        }

        .btn {
            width: 100%;
            border: 0;
            border-radius: 12px;
            padding: 14px;
            font-weight: 800;
            font-size: 15px;
            cursor: pointer;
            background: #7C3AED;
            color: #fff;
            margin-top: 18px
        }

        .err {
            background: #FEE2E2;
            color: #991B1B;
            padding: 12px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 12px
        }

        .back {
            display: block;
            margin-top: 16px;
            font-size: 13px;
            color: #6B7280;
            text-decoration: none
        }

        .badge {
            display: inline-block;
            background: #EDE9FE;
            color: #7C3AED;
            font-size: 11px;
            font-weight: 800;
            padding: 5px 12px;
            border-radius: 20px;
            margin-bottom: 12px
        }
    </style>
</head>

<body>
    <div class="card"><img src="../logo.png" class="logo" onerror="this.style.display='none'">
        <div class="badge">🎯 BÉNÉFICIAIRE</div>
        <h1>Connexion <span>Bénéficiaire</span></h1>
        <p>Vois tes projets et ton argent</p><?php if ($erreur): ?><div class="err"><?= $erreur ?></div><?php endif; ?><form method="POST"><label>Email</label><input type="email" name="email" required placeholder="ton email"><label>Mot de passe</label><input type="password" name="mot_de_passe" required placeholder="••••••••"><button class="btn">🚀 Se connecter</button></form><a href="../index.php" class="back">← Retour à l'accueil</a>
    </div>
</body>

</html>