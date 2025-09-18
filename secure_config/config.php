<?php
$host = "localhost";
$dbname = "radius";
$dbuser = "radius";
$dbpass = "Volpone.011235";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    die("فشل الاتصال بقاعدة البيانات: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
