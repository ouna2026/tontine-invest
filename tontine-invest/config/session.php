<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function currentUser()
{
    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) return $_SESSION['user'];
    if (!empty($_SESSION['user_id'])) {
        return ['id' => $_SESSION['user_id'], 'nom' => $_SESSION['user_nom'] ?? '', 'email' => $_SESSION['user_email'] ?? '', 'role' => $_SESSION['user_role'] ?? '', 'photo' => $_SESSION['user_photo'] ?? '../logo.png', 'telephone' => $_SESSION['user_telephone'] ?? '', 'adresse' => $_SESSION['user_adresse'] ?? '', 'cote' => $_SESSION['user_cote'] ?? 5, 'statut' => 'actif'];
    }
    return null;
}
function requireLogin($roleAttendu = null)
{
    $user = currentUser();
    if (!$user) {
        header("Location: ../index.php?erreur=acces_refuse");
        exit;
    }
    if ($roleAttendu) {
        $role = strtolower(trim($user['role'] ?? ''));
        $attendu = strtolower(trim($roleAttendu));
        if ($role === 'superadmin') return $user;
        if ($role !== $attendu) {
            header("Location: ../index.php?erreur=acces_refuse");
            exit;
        }
    }
    return $user;
}
function loginUser($u)
{
    $_SESSION['user'] = $u;
    $_SESSION['user_id'] = $u['id'];
    $_SESSION['user_nom'] = $u['nom'];
    $_SESSION['user_email'] = $u['email'];
    $_SESSION['user_role'] = $u['role'];
    $_SESSION['user_photo'] = $u['photo'] ?? '../logo.png';
    $_SESSION['user_telephone'] = $u['telephone'] ?? '';
    $_SESSION['user_adresse'] = $u['adresse'] ?? '';
    $_SESSION['user_cote'] = $u['cote'] ?? 5;
}
