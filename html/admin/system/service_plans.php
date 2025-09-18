<?php
require_once '/var/www/secure_config/config.php';

$errors = [];
$success = false;

// إضافة خطة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_plan'])) {
    $plan_name = trim($_POST['plan_name']);
    $speed_limit = trim($_POST['speed_limit']);
    $duration_days = intval($_POST['duration_days']);
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    $data_limit_gb = intval($_POST['data_limit_gb']);

    if (!$plan_name || !$duration_days || !$price) {
        $errors[] = "الحقول الأساسية مطلوبة.";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM service_plans WHERE plan_name = ?");
        $stmt->execute([$plan_name]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = "اسم الخطة مستخدم مسبقًا.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO service_plans (plan_name, speed_limit, duration_days, price, description, data_limit_gb) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$plan_name, $speed_limit, $duration_days, $price, $description, $data_limit_gb]);
            $success = true;
        }
    }
}

// حذف خطة
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM service_plans WHERE id = ?")->execute([$id]);
    header("Location: service_plan.php");
    exit;
}

// جلب الخطط الحالية
$plans = $pdo->query("SELECT * FROM service_plans ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>📦 إدارة خطط الخدمة</title>
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f4f4f4; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; background: #fff; }
    th, td { padding: 10px; border: 1px solid #ccc; text-align: center; }
    h2 { color: #333; }
    form { background: #fff; padding: 20px; border: 1px solid #ccc; margin-bottom: 30px; max-width: 600px; }
    input, select, textarea { width: 100%; padding: 8px; margin-bottom: 10px; font-size: 14px; }
    button { padding: 10px 20px; background: #007bff; color: #fff; border: none; cursor: pointer; border-radius: 4px; }
    .success { color: green; text-align: center; margin-bottom: 10px; }
    .error { color: red; text-align: center; margin-bottom: 10px; }
    .delete-btn { background: #dc3545; color: #fff; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; }
  </style>
</head>
<body>

  <h2>📦 إدارة خطط الخدمة</h2>

  <?php if ($success): ?>
    <p class="success">✅ تم إضافة الخطة بنجاح.</p>
  <?php elseif ($errors): ?>
    <ul class="error">
      <?php foreach ($errors as $error): ?>
        <li><?= $error ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post">
    <h3>➕ إضافة خطة جديدة</h3>
    <label>اسم الخطة *</label>
    <input type="text" name="plan_name" required>

    <label>السرعة (اختياري)</label>
    <input type="text" name="speed_limit" placeholder="مثال: 512k/2M">

    <label>مدة الخطة بالأيام *</label>
    <input type="number" name="duration_days" required>

    <label>السعر *</label>
    <input type="number" step="0.01" name="price" required>

    <label>الحد الأقصى للحجم (GB) - اختياري</label>
    <input type="number" name="data_limit_gb" placeholder="مثال: 20">

    <label>الوصف (اختياري)</label>
    <textarea name="description"></textarea>

    <button type="submit" name="add_plan">💾 إضافة الخطة</button>
  </form>

  <h3>📋 الخطط الحالية</h3>
  <table>
    <thead>
      <tr>
        <th>الاسم</th>
        <th>السرعة</th>
        <th>المدة</th>
        <th>السعر</th>
        <th>الحجم المحدد</th>
        <th>الوصف</th>
        <th>تاريخ الإنشاء</th>
        <th>حذف</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($plans as $plan): ?>
        <tr>
          <td><?= htmlspecialchars($plan['plan_name']) ?></td>
          <td><?= htmlspecialchars($plan['speed_limit']) ?></td>
          <td><?= $plan['duration_days'] ?> يوم</td>
          <td><?= number_format($plan['price'], 2) ?> ل.س</td>
          <td><?= $plan['data_limit_gb'] > 0 ? $plan['data_limit_gb'] . ' GB' : 'غير محدودة' ?></td>
          <td><?= htmlspecialchars($plan['description']) ?></td>
          <td><?= $plan['created_at'] ?></td>
          <td>
            <a href="?delete=<?= $plan['id'] ?>" onclick="return confirm('هل أنت متأكد من حذف هذه الخطة؟');">
              <button class="delete-btn">🗑️ حذف</button>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

</body>
</html>
