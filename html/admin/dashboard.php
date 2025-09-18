<?php
session_start();

// تحقق من تسجيل الدخول
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../public/login.php');
    exit;
}

// مسار ملف الإعدادات
$cfg1 = '/var/www/secure_config/config.php';
$cfg2 = realpath(__DIR__ . '/../secure_config/config.php');

if (is_readable($cfg1)) {
    require_once $cfg1;
} elseif ($cfg2 && is_readable($cfg2)) {
    require_once $cfg2;
} else {
    http_response_code(500);
    exit('Configuration file not found or not readable.');
}

// إنشاء CSRF Token إذا لم يكن موجود
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>لوحة التحكم</title>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/dashboard.css">
</head>
<body>

<div class="wrapper">
  <!-- القائمة الجانبية -->
  <aside class="sidebar">
    <div class="brand">
      <div class="logo">NW</div>
      <h1>لوحة التحكم</h1>
    </div>
    <nav class="nav">
      <div class="group">عام</div>
      <a href="#" class="active" data-module="welcome"><span class="icon">🏠</span> الرئيسية</a>
      <div class="group">إدارة</div>
      <a href="#" data-module="vouchers"><span class="icon">🎟️</span> الفواتشر</a>
      <a href="#" data-module="users"><span class="icon">👥</span> المستخدمون</a>
      <a href="#" data-module="nas_devices"><span class="icon">🖥️</span> أجهزة NAS</a>
      <a href="#" data-module="service_plans"><span class="icon">📦</span> خطط الخدمة</a>
      <div class="group">السجلات</div>
      <a href="#" data-module="session_log"><span class="icon">📜</span> سجل الجلسات</a>
      <a href="#" data-module="voucher_logs"><span class="icon">📝</span> سجل الفواتشر</a>
      <div class="group">النظام</div>
      <a href="#" data-module="admins"><span class="icon">⚙️</span> إدارة المشرفين</a>
      <a href="../public/logout.php"><span class="icon">🚪</span> تسجيل الخروج</a>
    </nav>
  </aside>

  <!-- منطقة المحتوى -->
  <main class="content">
    <div class="header">
      <div class="title" id="pageTitle">الرئيسية</div>
      <div class="actions">
        <button class="badge" id="refreshBtn">⟳ تحديث</button>
      </div>
    </div>

    <section class="panel" id="panel">
      <!-- يتم تحميل محتوى الوحدات هنا -->
    </section>
  </main>
</div>

<div class="toast" id="toast"></div>

<!-- تمرير CSRF من PHP إلى JS -->
<script>
const CSRF = <?php echo json_encode($csrf); ?>;
</script>
<script src="assets/dashboard.js"></script>
</body>
</html>

