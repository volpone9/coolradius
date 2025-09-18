<?php
session_start();
require_once '/var/www/secure_config/config.php';

// إنشاء CSRF Token إذا لم يكن موجود
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$step = 1; // 1 = إدخال البيانات، 2 = تأكيد، 3 = نجاح
$error = null;
$success = false;
$plan = null;
$voucher_code = '';
$username = '';
$expiration = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // تحقق من CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "طلب غير صالح (CSRF). يرجى إعادة المحاولة.";
    } else {
        // الخطوة الأولى: التحقق من الكود
        if (isset($_POST['check_voucher'])) {
            $username = trim($_POST['username'] ?? '');
            $voucher_code = trim($_POST['voucher_code'] ?? '');

            if (!$username || !$voucher_code) {
                $error = "يرجى إدخال اسم المستخدم وكود الفاوتشر.";
            } else {
                $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE code = ? AND status = 'غير مستخدم'");
                $stmt->execute([$voucher_code]);
                $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$voucher) {
                    $error = "❌ كود الفاوتشر غير صالح أو مستخدم.";
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM service_plans WHERE id = ?");
                    $stmt->execute([$voucher['plan_id']]);
                    $plan = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$plan) {
                        $error = "الخطة المرتبطة بالفاوتشر غير موجودة.";
                    } else {
                        $step = 2; // عرض التأكيد
                    }
                }
            }
        }

        // الخطوة الثانية: تنفيذ التجديد
        if (isset($_POST['confirm_voucher'])) {
            $username = trim($_POST['username']);
            $voucher_code = trim($_POST['voucher_code']);

            $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE code = ? AND status = 'غير مستخدم'");
            $stmt->execute([$voucher_code]);
            $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($voucher) {
                $stmt = $pdo->prepare("SELECT plan_name, speed_limit, price, duration_days, data_limit_gb FROM service_plans WHERE id = ?");
                $stmt->execute([$voucher['plan_id']]);
                $plan = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($plan) {
                    $expiration = date('Y-m-d H:i:s', strtotime("+{$plan['duration_days']} days"));
                    $data_limit_mb = $plan['data_limit_gb'] > 0 ? $plan['data_limit_gb'] * 1024 : null;

                    try {
                        // تحديث بيانات المستخدم
                        $pdo->prepare("UPDATE radcheck SET expiration = ?, account_status = 'نشط' WHERE username = ? AND attribute = 'Cleartext-Password'")
                            ->execute([$expiration, $username]);

                        // تحديث السرعة
                        $pdo->prepare("DELETE FROM radreply WHERE username = ? AND attribute = 'Mikrotik-Rate-Limit'")
                            ->execute([$username]);
                        if ($plan['speed_limit']) {
                            $pdo->prepare("INSERT INTO radreply (username, attribute, op, value) VALUES (?, 'Mikrotik-Rate-Limit', '=', ?)")
                                ->execute([$username, $plan['speed_limit']]);
                        }

                        // تحديث الفوترة
                        $pdo->prepare("REPLACE INTO user_billing (username, plan_id, start_date, end_date, status, amount_due, payment_status, data_limit_mb, data_used_mb)
                                       VALUES (?, ?, NOW(), ?, 'فعال', ?, 'مدفوع', ?, 0)")
                            ->execute([$username, $voucher['plan_id'], $expiration, $plan['price'], $data_limit_mb]);

                        // تحديث حالة الفاوتشر
                        $pdo->prepare("UPDATE vouchers SET status = 'مستخدم', used_by = ?, used_at = NOW() WHERE code = ?")
                            ->execute([$username, $voucher_code]);

                        // تسجيل العملية في جدول السجلات
                        $pdo->prepare("INSERT INTO voucher_logs (username, voucher_code, plan_name, action, ip_address, created_at)
                                       VALUES (?, ?, ?, 'تجديد', ?, NOW())")
                            ->execute([
                                $username,
                                $voucher_code,
                                $plan['plan_name'],
                                $_SERVER['REMOTE_ADDR'] ?? 'غير معروف'
                            ]);

                        $success = true;
                        $step = 3; // عرض رسالة النجاح
                    } catch (PDOException $e) {
                        $error = "خطأ في التحديث: " . htmlspecialchars($e->getMessage());
                    }
                }
            } else {
                $error = "❌ كود الفاوتشر غير صالح أو مستخدم.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تجديد الحساب بالفاوتشر</title>
<style>
body { font-family: Tahoma, sans-serif; background: #f4f4f4; padding: 20px; }
form { background: #fff; padding: 20px; max-width: 400px; margin: auto; border-radius: 8px; border: 1px solid #ccc; }
input, button { width: 100%; padding: 10px; margin-bottom: 10px; }
.success { color: green; text-align: center; }
.error { color: red; text-align: center; }
.plan-details { background: #eef; padding: 10px; margin-bottom: 10px; border-radius: 5px; }
</style>
</head>
<body>

<h2 style="text-align:center;">🔑 تجديد الحساب باستخدام كود الفاوتشر</h2>

<?php if ($error): ?>
    <p class="error"><?= $error ?></p>
<?php endif; ?>

<?php if ($step === 1): ?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <label>اسم المستخدم PPPoE:</label>
    <input type="text" name="username" required>

    <label>كود الفاوتشر:</label>
    <input type="text" name="voucher_code" required>

    <button type="submit" name="check_voucher">🔍 تحقق من الكود</button>
</form>

<?php elseif ($step === 2 && $plan): ?>
<div class="plan-details">
    <p>📦 <strong>الخطة:</strong> <?= htmlspecialchars($plan['plan_name']) ?></p>
    <p>⏳ <strong>المدة:</strong> <?= $plan['duration_days'] ?> يوم</p>
    <p>🚀 <strong>السرعة:</strong> <?= $plan['speed_limit'] ?: 'غير محددة' ?></p>
    <p>💰 <strong>السعر:</strong> <?= number_format($plan['price'], 2) ?> ل.س</p>
    <p>📊 <strong>الحد:</strong> <?= $plan['data_limit_gb'] > 0 ? $plan['data_limit_gb'].' GB' : 'غير محدود' ?></p>
</div>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="username" value="<?= htmlspecialchars($username) ?>">
    <input type="hidden" name="voucher_code" value="<?= htmlspecialchars($voucher_code) ?>">
    <button type="submit" name="confirm_voucher">✅ تأكيد التجديد</button>
</form>

<?php elseif ($step === 3 && $success): ?>
<p class="success">✅ تم تجديد حسابك بنجاح حتى <?= date('Y-m-d', strtotime($expiration)) ?></p>
<?php endif; ?>

</body>
</html>
