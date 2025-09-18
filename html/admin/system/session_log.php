<?php
require_once '/var/www/secure_config/config.php';

$errors = [];
$success = false;

// حذف الجلسات حتى تاريخ معين
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_until'])) {
    $delete_until = $_POST['delete_until'];
    try {
        $stmt = $pdo->prepare("DELETE FROM radacct WHERE acctstarttime <= ?");
        $stmt->execute([$delete_until]);
        $success = true;
    } catch (PDOException $e) {
        $errors[] = "خطأ في الحذف: " . htmlspecialchars($e->getMessage());
    }
}

// تصدير CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $from = $_GET['from'] ?? null;
    $to = $_GET['to'] ?? null;

    $query = "SELECT username, acctstarttime, acctstoptime, acctsessiontime, acctinputoctets, acctoutputoctets, framedipaddress FROM radacct WHERE 1";
    $params = [];

    if ($from) {
        $query .= " AND acctstarttime >= ?";
        $params[] = $from;
    }
    if ($to) {
        $query .= " AND acctstarttime <= ?";
        $params[] = $to;
    }

    $query .= " ORDER BY acctstarttime DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=session_log.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['اسم المستخدم', 'بداية الجلسة', 'نهاية الجلسة', 'المدة (ثواني)', 'البيانات المستلمة (MB)', 'البيانات المرسلة (MB)', 'IP']);

    foreach ($sessions as $s) {
        fputcsv($output, [
            $s['username'],
            $s['acctstarttime'],
            $s['acctstoptime'] ?? '—',
            $s['acctsessiontime'] ?? '—',
            number_format($s['acctinputoctets'] / 1024 / 1024, 2),
            number_format($s['acctoutputoctets'] / 1024 / 1024, 2),
            $s['framedipaddress']
        ]);
    }

    fclose($output);
    exit;
}

// عرض الجلسات
$from = $_GET['from'] ?? null;
$to = $_GET['to'] ?? null;

$query = "SELECT username, acctstarttime, acctstoptime, acctsessiontime, acctinputoctets, acctoutputoctets, framedipaddress FROM radacct WHERE 1";
$params = [];

if ($from) {
    $query .= " AND acctstarttime >= ?";
    $params[] = $from;
}
if ($to) {
    $query .= " AND acctstarttime <= ?";
    $params[] = $to;
}

$query .= " ORDER BY acctstarttime DESC LIMIT 100";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>📊 سجل الجلسات</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f4f4f4; }
    table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 20px; }
    th, td { padding: 8px; border: 1px solid #ccc; text-align: center; }
    form { margin-top: 20px; background: #fff; padding: 15px; border: 1px solid #ccc; }
    input, button { padding: 8px; margin: 5px; }
    .success { color: green; text-align: center; }
    .error { color: red; text-align: center; }
  </style>
</head>
<body>

  <h2 style="text-align:center;">📊 سجل الجلسات</h2>

  <?php if ($success): ?>
    <p class="success">✅ تم حذف الجلسات بنجاح حتى <?= htmlspecialchars($delete_until) ?></p>
  <?php elseif ($errors): ?>
    <ul class="error">
      <?php foreach ($errors as $error): ?>
        <li><?= $error ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="get">
    <label>من تاريخ:</label>
    <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
    <label>إلى تاريخ:</label>
    <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
    <button type="submit">🔍 عرض الجلسات</button>
    <button type="submit" name="export" value="csv">📤 تصدير CSV</button>
  </form>

  <form method="post" onsubmit="return confirm('هل أنت متأكد من حذف الجلسات حتى هذا التاريخ؟')">
    <label>🗑️ حذف الجلسات حتى تاريخ:</label>
    <input type="date" name="delete_until" required>
    <button type="submit">🧹 حذف الجلسات</button>
  </form>

  <table>
    <thead>
      <tr>
        <th>اسم المستخدم</th>
        <th>بداية الجلسة</th>
        <th>نهاية الجلسة</th>
        <th>المدة (ثواني)</th>
        <th>البيانات المستلمة</th>
        <th>البيانات المرسلة</th>
        <th>IP</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($sessions as $s): ?>
        <tr>
          <td><?= htmlspecialchars($s['username']) ?></td>
          <td><?= $s['acctstarttime'] ?></td>
          <td><?= $s['acctstoptime'] ?? '—' ?></td>
          <td><?= $s['acctsessiontime'] ?? '—' ?></td>
          <td><?= number_format($s['acctinputoctets'] / 1024 / 1024, 2) ?> MB</td>
          <td><?= number_format($s['acctoutputoctets'] / 1024 / 1024, 2) ?> MB</td>
          <td><?= $s['framedipaddress'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

</body>
</html>
