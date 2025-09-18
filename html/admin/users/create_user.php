<?php
require_once '/var/www/secure_config/config.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $plan_id = $_POST['plan_id'] ?? null;
    $payment_status = $_POST['payment_status'];
    $full_name = trim($_POST['full_name']);
    $mobile = trim($_POST['mobile']);
    $address = trim($_POST['address']);
    $contract = isset($_POST['contract']) ? 1 : 0;
    $client_type = $_POST['client_type'] ?? null;
    $expiration_date = $_POST['expiration_date'] ?? null;

    // التحقق من الحقول المطلوبة
    if (!$username || !$password || !$payment_status || !$full_name || !$mobile || !$contract || !$client_type || !$expiration_date) {
        $errors[] = "جميع الحقول المطلوبة يجب تعبئتها.";
    }

    // التحقق من توفر اسم المستخدم
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM radcheck WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "اسم المستخدم مستخدم مسبقًا.";
    }

    // دمج التاريخ المختار مع الوقت الحالي من السيرفر
    $server_time = date('H:i:s'); // الوقت الحالي
    $expiration = $expiration_date . ' ' . $server_time;

    if (empty($errors)) {
        try {
            // إدخال بيانات المصادقة
            $pdo->prepare("INSERT INTO radcheck (username, attribute, op, value, expiration) VALUES (?, 'Cleartext-Password', ':=', ?, ?)")
                ->execute([$username, $password, $expiration]);

            // إدخال بيانات الفوترة إذا تم اختيار خطة
            if ($plan_id) {
                $stmt = $pdo->prepare("SELECT speed_limit, price FROM service_plans WHERE id = ?");
                $stmt->execute([$plan_id]);
                $plan = $stmt->fetch(PDO::FETCH_ASSOC);
                $speed = $plan['speed_limit'];
                $price = $plan['price'];

                // إدخال السرعة في radreply
                if ($speed) {
                    $pdo->prepare("INSERT INTO radreply (username, attribute, op, value) VALUES (?, 'Mikrotik-Rate-Limit', '=', ?)")
                        ->execute([$username, $speed]);
                }

                // إدخال بيانات الفوترة
                $pdo->prepare("INSERT INTO user_billing (username, plan_id, start_date, end_date, status, amount_due, payment_status)
                               VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 'فعال', ?, ?)")
                    ->execute([$username, $plan_id, $price, $payment_status]);
            }

            // إدخال بيانات العميل
            $pdo->prepare("INSERT INTO client_info (username, full_name, mobile, address, contract_accepted, client_type)
                           VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$username, $full_name, $mobile, $address, $contract, $client_type]);

            $success = true;
        } catch (PDOException $e) {
            $errors[] = "خطأ في الإدخال: " . htmlspecialchars($e->getMessage());
        }
    }
}

// جلب الخطط المتاحة
$plans = $pdo->query("SELECT id, plan_name FROM service_plans")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>إنشاء مستخدم جديد</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f9f9f9; }
    form { background: #fff; padding: 20px; border: 1px solid #ccc; max-width: 600px; margin: auto; }
    input, select, textarea { width: 100%; padding: 8px; margin-bottom: 10px; }
    button { padding: 10px 20px; background: #007bff; color: #fff; border: none; cursor: pointer; }
    .success { color: green; text-align: center; }
    .error { color: red; text-align: center; }
  </style>
</head>
<body>

  <h2 style="text-align:center;">➕ إنشاء مستخدم جديد</h2>

  <?php if ($success): ?>
    <p class="success">✅ تم إنشاء المستخدم بنجاح.</p>
  <?php elseif ($errors): ?>
    <ul class="error">
      <?php foreach ($errors as $error): ?>
        <li><?= $error ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post">
    <label>اسم المستخدم *</label>
    <input type="text" name="username" required>

    <label>كلمة المرور *</label>
    <input type="password" name="password" required>

    <label>الخطة (اختياري)</label>
    <select name="plan_id">
      <option value="">بدون خطة</option>
      <?php foreach ($plans as $plan): ?>
        <option value="<?= $plan['id'] ?>"><?= htmlspecialchars($plan['plan_name']) ?></option>
      <?php endforeach; ?>
    </select>

    <label>طريقة الدفع *</label>
    <select name="payment_status" required>
      <option value="مدفوع">مدفوع</option>
      <option value="غير مدفوع">غير مدفوع</option>
    </select>

    <label>اسم العميل *</label>
    <input type="text" name="full_name" required>

    <label>رقم الموبايل *</label>
    <input type="text" name="mobile" required>

    <label>عنوان المنزل</label>
    <textarea name="address"></textarea>

    <label>نوع العميل *</label>
    <select name="client_type" required>
      <option value="فردي">فردي</option>
      <option value="شركة">شركة</option>
    </select>

    <label>تاريخ انتهاء الصلاحية *</label>
    <input type="date" name="expiration_date" required>

    <label><input type="checkbox" name="contract" required> أوافق على شروط العقد *</label>

    <button type="submit">إنشاء المستخدم</button>
  </form>

</body>
</html>
