<?php

$host = "bj5f8jo42f9cyw1f8gin-mysql.services.clever-cloud.com";
$dbname = "bj5f8jo42f9cyw1f8gin";
$username = "u0hw54hu8ffu7gji";
$password = "TLViONguq6I1B2kyvI2l";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4;port=3306",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>
