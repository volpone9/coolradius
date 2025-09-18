<?php
session_start();
require_once '/var/www/secure_config/config.php';
if (!isset($_SESSION['admin_id'])) { http_response_code(403); exit('غير مصرح'); }

// تعطيل حساب
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['deactivate_username'])) {
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) { http_response_code(400); exit('CSRF'); }
  $u=trim($_POST['deactivate_username']);
  $pdo->prepare("UPDATE radcheck SET account_status='معطل' WHERE username=? AND attribute='Cleartext-Password'")->execute([$u]);
}

// جلب المستخدمين
$stmt = $pdo->query("
  SELECT rc.username, rc.expiration, rc.account_status,
         ci.full_name, ci.mobile, ci.client_type,
         ub.payment_status, sp.plan_name,
         EXISTS (SELECT 1 FROM radacct r WHERE r.username=rc.username AND r.acctstoptime IS NULL LIMIT 1) AS is_connected
  FROM radcheck rc
  LEFT JOIN client_info ci ON rc.username=ci.username
  LEFT JOIN user_billing ub ON rc.username=ub.username
  LEFT JOIN service_plans sp ON ub.plan_id=sp.id
  WHERE rc.attribute='Cleartext-Password'
  ORDER BY rc.username ASC
");
?>
<div>
  <h2>👥 المستخدمون</h2>
  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <th>المستخدم</th><th>العميل</th><th>الهاتف</th><th>النوع</th><th>الخطة</th><th>الدفع</th><th>انتهاء</th><th>الحالة</th><th>الاتصال</th><th>إجراءات</th>
      </tr></thead>
      <tbody>
      <?php while($row=$stmt->fetch(PDO::FETCH_ASSOC)):
        $now=date('Y-m-d H:i:s');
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
          <td><span class="tag"><?= htmlspecialchars($row['payment_status'] ?? '—') ?></span></td>
          <td><?= $row['expiration'] ? date('Y-m-d H:i', strtotime($row['expiration'])) : '—' ?></td>
          <td><?= $account_status ?></td>
          <td><?= $connected ? '<span class="tag status-green">🟢 متصل</span>' : '<span class="tag status-red">🔴 غير متصل</span>' ?></td>
          <td>
            <?php if ($expired || $row['account_status']==='معطل'): ?>
              <a class="btn primary" data-load="vouchers" href="#">🔓 تفعيل بالفاوتشر</a>
            <?php else: ?>
              <form data-ajax method="post" style="display:inline" onsubmit="return confirm('تعطيل الحساب؟')">
                <input type="hidden" name="csrf_token" value="">
                <input type="hidden" name="deactivate_username" value="<?= htmlspecialchars($row['username']) ?>">
                <button class="btn danger">🔒 تعطيل</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
