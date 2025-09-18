<?php
require_once '/var/www/secure_config/config.php';

$success = false;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $voucher_code = $_POST['voucher_code'] ?? '';

    if (!$username || !$voucher_code) {
        $error = "يرجى إدخال اسم المستخدم وكود الفاوتشر.";
    } else {
        // التحقق من الفاوتشر
        $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE code = ? AND status = 'غير مستخدم'");
        $stmt->execute([$voucher_code]);
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$voucher) {
            $error = "❌ كود الفاوتشر غير صالح أو مستخدم.";
        } else {
            $plan_id = $voucher['plan_id'];
            $duration_days = $voucher['duration_days'] ?? 30;
            $price = $voucher['price'];

            // جلب تفاصيل الخطة
            $stmt = $pdo->prepare("SELECT speed_limit FROM service_plans WHERE id = ?");
            $stmt->execute([$plan_id]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);
            $speed = $plan['speed_limit'] ?? null;

            // حساب تاريخ الانتهاء بدقة شهر واحد
            $expiration = date('Y-m-d H:i:s', strtotime('+1 month'));

            // تحديث بيانات المستخدم
            $pdo->prepare("UPDATE radcheck SET expiration = ?, account_status = 'نشط' WHERE username = ? AND attribute = 'Cleartext-Password'")
                ->execute([$expiration, $username]);

            // تحديث السرعة
            $pdo->prepare("DELETE FROM radreply WHERE username = ? AND attribute = 'Mikrotik-Rate-Limit'")
                ->execute([$username]);

            if ($speed) {
                $pdo->prepare("INSERT INTO radreply (username, attribute, op, value) VALUES (?, 'Mikrotik-Rate-Limit', '=', ?)")
                    ->execute([$username, $speed]);
            }

            // تسجيل الفوترة (اختياري)
            $pdo->prepare("REPLACE INTO user_billing (username, plan_id, start_date, end_date, status, amount_due, payment_status)
                           VALUES (?, ?, NOW(), ?, 'فعال', ?, 'مدفوع')")
                ->execute([$username, $plan_id, $expiration, $price]);

            // تحديث حالة الفاوتشر
            $pdo->prepare("UPDATE vouchers SET status = 'مستخدم', used_by = ?, used_at = NOW() WHERE code = ?")
                ->execute([$username, $voucher_code]);

            $success = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>🔓 تفعيل الفاوتشر</title>
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f9f9f9; }
    form { background: #fff; padding: 20px; border: 1px solid #ccc; max-width: 500px; margin: auto; }
    input, button { width: 100%; padding: 10px; margin-bottom: 10px; }
    .success { color: green; text-align: center; }
    .error { color: red; text-align: center; }
    .info { text-align: center; font-weight: bold; margin-bottom: 10px; }
  </style>
</head>
<body>

  <h2 style="text-align:center;">🔓 تفعيل الفاوتشر لحساب PPPoE</h2>

  <?php if ($success): ?>
    <p class="success">✅ تم تفعيل الحساب بنجاح. يرجى إعادة الاتصال بـ PPPoE.</p>
  <?php elseif ($error): ?>
    <p class="error"><?= $error ?></p>
  <?php endif; ?>

  <div class="info">
    📅 سيتم تمديد صلاحية الحساب لمدة شهر واحد حتى تاريخ: <?= date('Y-m-d', strtotime('+1 month')) ?>
  </div>

  <form method="post">
    <label>اسم المستخدم PPPoE:</label>
    <input type="text" name="username" required>

    <label>كود الفاوتشر:</label>
    <input type="text" name="voucher_code" required>

    <button type="submit">🔑 تفعيل</button>
  </form>

</body>
</html>
