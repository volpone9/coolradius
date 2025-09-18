<?php
require_once '/var/www/secure_config/config.php';

$stmt = $pdo->query("
    SELECT 
        ra.username,
        ra.acctstarttime,
        ra.framedipaddress,
        ra.callingstationid,
        ra.acctinputoctets,
        ra.acctoutputoctets,
        rc.account_status,
        sp.plan_name,
        sp.speed_limit
    FROM radacct ra
    LEFT JOIN radcheck rc ON ra.username = rc.username AND rc.attribute = 'Cleartext-Password'
    LEFT JOIN user_billing ub ON ra.username = ub.username
    LEFT JOIN service_plans sp ON ub.plan_id = sp.id
    WHERE ra.acctstoptime IS NULL
    ORDER BY ra.acctstarttime DESC
");
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>🟢 المستخدمون النشيطون</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f4f4f4; }
    table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 20px; }
    th, td { padding: 10px; border: 1px solid #ccc; text-align: center; }
    h2 { text-align: center; color: #333; }
    .status-green { background: #28a745; color: #fff; border-radius: 5px; padding: 5px; }
    .status-red { background: #dc3545; color: #fff; border-radius: 5px; padding: 5px; }
    .disconnect { background: #ffc107; color: #000; padding: 5px 10px; border: none; cursor: pointer; }
  </style>
</head>
<body>

  <h2>🟢 المستخدمون النشيطون الآن</h2>

  <table>
    <thead>
      <tr>
        <th>اسم المستخدم</th>
        <th>بداية الجلسة</th>
        <th>IP</th>
        <th>MAC</th>
        <th>الخطة</th>
        <th>السرعة</th>
        <th>البيانات المستلمة</th>
        <th>البيانات المرسلة</th>
        <th>الحالة</th>
        <th>إجراء</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
        <tr>
          <td><?= htmlspecialchars($row['username']) ?></td>
          <td><?= $row['acctstarttime'] ?></td>
          <td><?= $row['framedipaddress'] ?></td>
          <td><?= $row['callingstationid'] ?></td>
          <td><?= htmlspecialchars($row['plan_name'] ?? '—') ?></td>
          <td><?= htmlspecialchars($row['speed_limit'] ?? '—') ?></td>
          <td><?= number_format($row['acctinputoctets'] / 1024 / 1024, 2) ?> MB</td>
          <td><?= number_format($row['acctoutputoctets'] / 1024 / 1024, 2) ?> MB</td>
          <td>
            <?php if ($row['account_status'] === 'نشط'): ?>
              <span class="status-green">نشط</span>
            <?php else: ?>
              <span class="status-red">معطل</span>
            <?php endif; ?>
          </td>
          <td>
            <form method="post" action="disconnect_user.php" onsubmit="return confirm('هل تريد فصل هذا المستخدم؟')">
              <input type="hidden" name="username" value="<?= htmlspecialchars($row['username']) ?>">
              <button type="submit" class="disconnect">🔌 فصل</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

</body>
</html>
