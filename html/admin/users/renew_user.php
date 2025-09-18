<?php
require_once '/var/www/secure_config/config.php';

$errors = [];
$success = false;

// جلب اسم المستخدم من الرابط
$username = $_GET['username'] ?? null;
if (!$username) {
    die("❌ اسم المستخدم غير محدد.");
}

// جلب بيانات المستخدم
$stmt = $pdo->prepare("
    SELECT rc.value AS password, rc.expiration, rc.account_status,
           ub.plan_id, ub.payment_status,
           sp.plan_name
    FROM radcheck rc
    LEFT JOIN user_billing ub ON rc.username = ub.username
    LEFT JOIN service_plans sp ON ub.plan_id = sp.id
    WHERE rc.username = ? AND rc.attribute = 'Cleartext-Password'
    LIMIT 1
");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("❌ المستخدم غير موجود.");
}

// جلب الخطط المتاحة
$plans = $pdo->query("SELECT id, plan_name FROM service_plans")->fetchAll(PDO::FETCH_ASSOC);

// عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['password'];
    $plan_id = $_POST['plan_id'] ?? null;
    $payment_status = $_POST['payment_status'];
    $expiration_date = $_POST['expiration_date'];
    $account_status = $_POST['account_status'];

    if (!$new_password || !$payment_status || !$expiration_date || !$account_status) {
        $errors[] = "جميع الحقول المطلوبة يجب تعبئتها.";
    }

    $server_time = date('H:i:s');
    $expiration = $expiration_date . ' ' . $server_time;

    if (empty($errors)) {
        try {
            // تحديث كلمة المرور
            $pdo->prepare("UPDATE radcheck SET value = ?, expiration = ?, account_status = ? WHERE username = ? AND attribute = 'Cleartext-Password'")
                ->execute([$new_password, $expiration, $account_status, $username]);

            // تحديث الفوترة
            if ($plan_id) {
                $stmt = $pdo->prepare("SELECT speed_limit, price FROM service_plans WHERE id = ?");
                $stmt->execute([$plan_id]);
                $plan = $stmt->fetch(PDO::FETCH_ASSOC);
                $speed = $plan['speed_limit'];
                $price = $plan['price'];

                // تحديث أو إدخال بيانات الفوترة
                $pdo->prepare("REPLACE INTO user_billing (username, plan_id, start_date, end_date, status, amount_due, payment_status)
                               VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 'فعال', ?, ?)")
                    ->execute([$username, $plan_id, $price, $payment_status]);

                // تحديث السرعة في radreply
                $pdo->prepare("DELETE FROM radreply WHERE username = ? AND attribute = 'Mikrotik-Rate-Limit'")
                    ->execute([$username]);

                if ($speed) {
                    $pdo->prepare("INSERT INTO radreply (username, attribute, op, value) VALUES (?, 'Mikrotik-Rate-Limit', '=', ?)")
                        ->execute([$username, $speed]);
                }
            }

            $success = true;
        } catch (PDOException $e) {
            $errors[] = "خطأ في التحديث: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>🔄 تجديد المستخدم</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f9f9f9; }
    form { background: #fff; padding: 20px; border: 1px solid #ccc; max-width: 600px; margin: auto; }
    input, select { width: 100%; padding: 8px; margin-bottom: 10px; }
    button { padding: 10px 20px; background: #007bff; color: #fff; border: none; cursor: pointer; }
    .success { color: green; text-align: center; }
    .error { color: red; text-align: center; }
  </style>
</head>
<body>

  <h2 style="text-align:center;">🔄 تجديد بيانات المستخدم: <?= htmlspecialchars($username) ?></h2>

  <?php if ($success): ?>
    <p class="success">✅ تم تحديث بيانات المستخدم بنجاح.</p>
  <?php elseif ($errors): ?>
    <ul class="error">
      <?php foreach ($errors as $error): ?>
        <li><?= $error ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post">
    <label>اسم المستخدم</label>
    <input type="text" value="<?= htmlspecialchars($username) ?>" disabled>

    <label>كلمة المرور الجديدة *</label>
    <input type="text" name="password" value="<?= htmlspecialchars($user['password']) ?>" required>

    <label>الخطة (اختياري)</label>
    <select name="plan_id">
      <option value="">بدون تغيير</option>
      <?php foreach ($plans as $plan): ?>
        <option value="<?= $plan['id'] ?>" <?= $plan['id'] == $user['plan_id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($plan['plan_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>طريقة الدفع *</label>
    <select name="payment_status" required>
      <option value="مدفوع" <?= $user['payment_status'] === 'مدفوع' ? 'selected' : '' ?>>مدفوع</option>
      <option value="غير مدفوع" <?= $user['payment_status'] === 'غير مدفوع' ? 'selected' : '' ?>>غير مدفوع</option>
    </select>

    <label>تاريخ انتهاء الصلاحية *</label>
    <input type="date" name="expiration_date" value="<?= date('Y-m-d', strtotime($user['expiration'])) ?>" required>

    <label>حالة الحساب *</label>
    <select name="account_status" required>
      <option value="نشط" <?= $user['account_status'] === 'نشط' ? 'selected' : '' ?>>نشط</option>
      <option value="معطل" <?= $user['account_status'] === 'معطل' ? 'selected' : '' ?>>معطل</option>
    </select>

    <button type="submit">💾 حفظ التعديلات</button>
  </form>

</body>
</html>
