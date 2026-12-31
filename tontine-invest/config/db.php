<?php
$host = getenv("DB_HOST") ?: "gateway01.ap-northeast-1.prod.aws.tidbcloud.com";
$port = getenv("DB_PORT") ?: "4000";
$db = getenv("DB_NAME") ?: "tontineinvest";
$user = getenv("DB_USER") ?: "3BQu4osJidsvFMd.root";
$pass = getenv("DB_PASS") ?: "";
try {
  $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_SSL_CA => "/etc/ssl/certs/ca-certificates.crt",
    PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
  ]);
} catch (PDOException $e) {
  die("Erreur DB: " . $e->getMessage());
}
