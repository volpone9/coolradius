<?php
session_start();

// استدعاء ملف الاتصال من المسار الآمن
$configPath = '/var/www/secure_config/config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    die('خطأ: ملف الاتصال بقاعدة البيانات غير موجود في المسار المحدد.');
}
require_once $configPath;

// إضافة مدير جديد
if (isset($_POST['add_admin'])) {
    $username   = trim($_POST['username']);
    $full_name  = trim($_POST['full_name']);
    $email      = trim($_POST['email']);
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role_id    = intval($_POST['role_id']);
    $status     = $_POST['status'];

    $stmt = $pdo->prepare("
        INSERT INTO admins (username, password_hash, full_name, email, role_id, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$username, $password, $full_name, $email, $role_id, $status]);
}

// حذف مدير
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM admins WHERE id = ?")->execute([$id]);
}

// جلب الأدوار
$roles = $pdo->query("SELECT * FROM roles")->fetchAll(PDO::FETCH_ASSOC);

// جلب المديرين
$admins = $pdo->query("
    SELECT a.*, r.role_name 
    FROM admins a 
    JOIN roles r ON a.role_id = r.id
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>إدارة المديرين</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1>إدارة المديرين</h1>

<!-- نموذج إضافة مدير -->
<div class="form-container">
    <h2>إضافة مدير جديد</h2>
    <form method="post">
        <label>اسم المستخدم</label>
        <input type="text" name="username" required>

        <label>الاسم الكامل</label>
        <input type="text" name="full_name">

        <label>البريد الإلكتروني</label>
        <input type="email" name="email">

        <label>كلمة المرور</label>
        <input type="password" name="password" required>

        <label>الدور</label>
        <select name="role_id" required>
            <?php foreach ($roles as $role): ?>
                <option value="<?= $role['id'] ?>">
                    <?= htmlspecialchars($role['role_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>الحالة</label>
        <select name="status">
            <option value="نشط">نشط</option>
            <option value="موقوف">موقوف</option>
        </select>

        <button type="submit" name="add_admin">إضافة</button>
    </form>
</div>

<!-- جدول المديرين -->
<h2>قائمة المديرين</h2>
<table>
    <thead>
        <tr>
            <th>المعرف</th>
            <th>اسم المستخدم</th>
            <th>الاسم الكامل</th>
            <th>البريد الإلكتروني</th>
            <th>الدور</th>
            <th>الحالة</th>
            <th>تاريخ الإنشاء</th>
            <th>إجراءات</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($admins as $admin): ?>
        <tr>
            <td><?= $admin['id'] ?></td>
            <td><?= htmlspecialchars($admin['username']) ?></td>
            <td><?= htmlspecialchars($admin['full_name']) ?></td>
            <td><?= htmlspecialchars($admin['email']) ?></td>
            <td><?= htmlspecialchars($admin['role_name']) ?></td>
            <td><?= $admin['status'] ?></td>
            <td><?= $admin['created_at'] ?></td>
            <td>
                <a href="?delete=<?= $admin['id'] ?>" 
                   onclick="return confirm('هل أنت متأكد من الحذف؟')">🗑 حذف</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
