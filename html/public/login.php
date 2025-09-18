<?php
session_start();

// عرض الأخطاء مؤقتًا أثناء التطوير (يمكنك إزالته لاحقًا)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// استدعاء ملف الإعدادات من المسار الصحيح
require_once '/var/www/secure_config/config.php';

// إذا كان المشرف مسجل دخول بالفعل، أعد توجيهه للوحة التحكم
if (isset($_SESSION['admin_id'])) {
    header('Location: ../admin/dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$username || !$password) {
        $error = "يرجى إدخال اسم المستخدم وكلمة المرور.";
    } else {
        // تعديل الاستعلام ليتوافق مع عمود password_hash
        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['password_hash'])) {
            // نجاح تسجيل الدخول
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // إنشاء CSRF Token
            header('Location: ../admin/dashboard.php');
            exit;
        } else {
            $error = "❌ اسم المستخدم أو كلمة المرور غير صحيحة.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تسجيل الدخول - لوحة التحكم</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body {
    font-family: 'Tajawal', Tahoma, sans-serif;
    background: linear-gradient(180deg, #0b1220, #050812);
    color: #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100vh;
    margin: 0;
}
.login-box {
    background: rgba(17, 24, 39, 0.85);
    padding: 30px;
    border-radius: 12px;
    border: 1px solid #1f2937;
    width: 100%;
    max-width: 350px;
}
h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #06b6d4;
}
.input {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #1f2937;
    background: #0b1220;
    color: #e5e7eb;
    outline: none;
}
.input:focus {
    border-color: #334155;
}
.button {
    width: 100%;
    padding: 10px;
    background: linear-gradient(135deg, #06b6d4, #3b82f6);
    border: none;
    border-radius: 8px;
    color: #fff;
    font-weight: bold;
    cursor: pointer;
}
.button:hover {
    opacity: 0.9;
}
.error {
    background: rgba(239, 68, 68, 0.15);
    color: #fecaca;
    padding: 8px;
    border-radius: 8px;
    margin-bottom: 15px;
    text-align: center;
}
</style>
</head>
<body>

<div class="login-box">
    <h2>🔐 تسجيل الدخول</h2>
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="text" name="username" class="input" placeholder="اسم المستخدم" required>
        <input type="password" name="password" class="input" placeholder="كلمة المرور" required>
        <button type="submit" class="button">تسجيل الدخول</button>
    </form>
</div>

</body>
</html>

