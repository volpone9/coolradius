<?php
require_once '/var/www/secure_config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $username = $_POST['username'];

    // حذف الجلسة من radacct (اختياري)
    $stmt = $pdo->prepare("DELETE FROM radacct WHERE username = ? AND acctstoptime IS NULL");
    $stmt->execute([$username]);

    // أو تنفيذ أمر MikroTik لفصل المستخدم (يتطلب إعداد API أو SSH)

    header("Location: active_users.php");
    exit;
}
