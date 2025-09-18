<?php
require_once '/var/www/secure_config/config.php';

$stmt = $pdo->query("
    SELECT 
        rc.username,
        rc.expiration,
        rc.account_status,
        ci.full_name,
        ci.mobile,
        ci.client_type,
        ub.payment_status,
        sp.plan_name,
        EXISTS (
            SELECT 1 FROM radacct r
            WHERE r.username = rc.username
              AND r.acctstarttime IS NOT NULL
              AND (r.acctstoptime IS NULL OR r.acctstoptime < r.acctstarttime)
              AND r.framedipaddress IS NOT NULL
              ORDER BY r.acctstarttime DESC
              LIMIT 1
        ) AS is_connected
    FROM radcheck rc
    LEFT JOIN client_info ci ON rc.username = ci.username
    LEFT JOIN user_billing ub ON rc.username = ub.username
    LEFT JOIN service_plans sp ON ub.plan_id = sp.id
    WHERE rc.attribute = 'Cleartext-Password'
    ORDER BY rc.username ASC
");
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>📋 قائمة المستخدمين</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f0f0f0; }
    table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 20px; }
    th, td { padding: 10px; border: 1px solid #ccc; text-align: center; }
    h2 { text-align: center; color: #333; }
    .btn { padding: 5px 10px; border: none; cursor: pointer; text-decoration: none; }
    .activate { background: #28a745; color: #fff; }
    .deactivate { background: #dc3545; color: #fff; }
    .status-green { background: #28a745; color: #fff; border-radius: 5px; padding: 5px; }
    .status-red { background: #dc3545; color: #fff; border-radius: 5px; padding: 5px; }
  </style>
</head>
<body>

  <h2>📋 قائمة المستخدمين</h2>

  <table>
    <thead>
      <tr>
        <th>اسم المستخدم</th>
        <th>اسم العميل</th>
        <th>رقم الموبايل</th>
        <th>نوع العميل</th>
        <th>الخطة</th>
        <th>حالة الدفع</th>
        <th>انتهاء الصلاحية</th>
        <th>الحالة</th>
        <th>الاتصال</th>
        <th>إجراءات</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): 
        $now = date('Y-m-d H:i:s');
        $expired = ($row['expiration'] && $row['expiration'] < $now);
        $account_status = $expired ? 'معطل' : $row['account_status'];
        $connected = !$expired && $row['is_connected'];
      ?>
        <tr>
          <td><?= htmlspecialchars($row['username']) ?></td>
          <td><?= htmlspecialchars($row['full_name']) ?></td>
          <td><?= htmlspecialchars($row['mobile']) ?></td>
          <td><?= htmlspecialchars($row['client_type']) ?></td>
          <td><?= htmlspecialchars($row['plan_name'] ?? '—') ?></td>
          <td><?= htmlspecialchars($row['payment_status'] ?? '—') ?></td>
          <td><?= $row['expiration'] ?></td>
          <td><?= $account_status ?></td>
          <td>
            <?php if ($connected): ?>
              <span class="status-green">🟢 متصل</span>
            <?php else: ?>
              <span class="status-red">🔴 غير متصل</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($expired || $row['account_status'] === 'معطل'): ?>
              <a href="renew_user.php?username=<?= urlencode($row['username']) ?>" class="btn activate">🔓 تفعيل الحساب</a>
            <?php else: ?>
              <a href="deactivate_user.php?username=<?= urlencode($row['username']) ?>" class="btn deactivate" onclick="return confirm('هل تريد تعطيل هذا الحساب؟')">🔒 تعطيل</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

</body>
</html>
