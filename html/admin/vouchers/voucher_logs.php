<?php
session_start();
require_once '/var/www/secure_config/config.php';

// حماية الوصول (يمكنك تعديلها حسب نظامك)
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// فلترة حسب التاريخ أو اسم المستخدم
$from = $_GET['from'] ?? null;
$to = $_GET['to'] ?? null;
$search_user = $_GET['username'] ?? null;

$query = "SELECT * FROM voucher_logs WHERE 1";
$params = [];

if ($from) {
    $query .= " AND created_at >= ?";
    $params[] = $from . " 00:00:00";
}
if ($to) {
    $query .= " AND created_at <= ?";
    $params[] = $to . " 23:59:59";
}
if ($search_user) {
    $query .= " AND username LIKE ?";
    $params[] = "%$search_user%";
}

$query .= " ORDER BY created_at DESC LIMIT 200";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// تصدير CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=voucher_logs.csv');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF"); // BOM UTF-8 لدعم العربية
    fputcsv($output, ['اسم المستخدم', 'كود الفاوتشر', 'الخطة', 'الإجراء', 'IP', 'التاريخ']);
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['username'],
            $log['voucher_code'],
            $log['plan_name'],
            $log['action'],
            $log['ip_address'],
            $log['created_at']
        ]);
    }
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>📜 سجل تجديدات الفاوتشر</title>
<style>
body { font-family: Tahoma, sans-serif; background: #f4f4f4; padding: 20px; }
table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 20px; }
th, td { padding: 8px; border: 1px solid #ccc; text-align: center; }
form { background: #fff; padding: 10px; border: 1px solid #ccc; margin-bottom: 15px; }
input, button { padding: 5px; margin: 3px; }
h2 { text-align: center; }
</style>
</head>
<body>

<h2>📜 سجل تجديدات الفاوتشر</h2>

<form method="get">
    <label>من:</label>
    <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
    <label>إلى:</label>
    <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
    <label>اسم المستخدم:</label>
    <input type="text" name="username" value="<?= htmlspecialchars($search_user) ?>">
    <button type="submit">🔍 بحث</button>
    <button type="submit" name="export" value="csv">📤 تصدير CSV</button>
</form>

<table>
    <thead>
        <tr>
            <th>اسم المستخدم</th>
            <th>كود الفاوتشر</th>
            <th>الخطة</th>
            <th>الإجراء</th>
            <th>IP</th>
            <th>التاريخ</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($logs): ?>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= htmlspecialchars($log['username']) ?></td>
                    <td><?= htmlspecialchars($log['voucher_code']) ?></td>
                    <td><?= htmlspecialchars($log['plan_name']) ?></td>
                    <td><?= htmlspecialchars($log['action']) ?></td>
                    <td><?= htmlspecialchars($log['ip_address']) ?></td>
                    <td><?= $log['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6">لا توجد سجلات مطابقة.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
