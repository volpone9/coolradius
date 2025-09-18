<?php
require_once '/var/www/secure_config/config.php';
require_once 'vendor/autoload.php';

use Picqer\Barcode\BarcodeGeneratorPNG;

// فلترة واستعلام ديناميكي
$where = [];
$params = [];

if (!empty($_GET['status']) && in_array($_GET['status'], ['مستخدم', 'غير مستخدم'])) {
    $where[] = 'v.status = ?';
    $params[] = $_GET['status'];
}

if (!empty($_GET['plan_id'])) {
    $where[] = 'v.plan_id = ?';
    $params[] = $_GET['plan_id'];
}

if (!empty($_GET['search_code'])) {
    $where[] = 'v.code LIKE ?';
    $params[] = '%' . $_GET['search_code'] . '%';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT v.*, s.plan_name, s.duration_days FROM vouchers v JOIN service_plans s ON v.plan_id = s.id $where_sql ORDER BY v.created_at DESC");
$stmt->execute($params);
$vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الخطط للفلترة
$plans = $pdo->query("SELECT id, plan_name FROM service_plans")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>📊 إدارة الفاوتشرات</title>
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 30px; background: #f4f4f4; }
    form.filter { background: #fff; padding: 15px; border: 1px solid #ccc; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    select, input[type="text"] { padding: 8px; font-size: 14px; }
    button { padding: 8px 12px; font-size: 14px; cursor: pointer; }
    table { width: 100%; border-collapse: collapse; background: #fff; }
    th, td { padding: 10px; border: 1px solid #ccc; text-align: center; font-size: 14px; }
    th { background: #eee; }
    .barcode-img { height: 40px; }
    .action-btn { padding: 6px 12px; margin: 2px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
    .delete-btn { background: #dc3545; color: #fff; }
    .activate-btn { background: #28a745; color: #fff; }
    .print-btn { background: #007bff; color: #fff; }
    .pdf-btn { background: #6c757d; color: #fff; }
    .used { color: red; font-weight: bold; }
    .unused { color: green; font-weight: bold; }
  </style>
</head>
<body>

  <h2 style="text-align:center;">📊 إدارة الفاوتشرات</h2>

  <form method="get" class="filter">
    <label>الحالة:</label>
    <select name="status">
      <option value="">-- الكل --</option>
      <option value="مستخدم" <?= ($_GET['status'] ?? '') === 'مستخدم' ? 'selected' : '' ?>>مستخدم</option>
      <option value="غير مستخدم" <?= ($_GET['status'] ?? '') === 'غير مستخدم' ? 'selected' : '' ?>>غير مستخدم</option>
    </select>

    <label>الخطة:</label>
    <select name="plan_id">
      <option value="">-- الكل --</option>
      <?php foreach ($plans as $p): ?>
        <option value="<?= $p['id'] ?>" <?= ($_GET['plan_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['plan_name']) ?></option>
      <?php endforeach; ?>
    </select>

    <label>بحث بالكود:</label>
    <input type="text" name="search_code" value="<?= htmlspecialchars($_GET['search_code'] ?? '') ?>">

    <button type="submit">🔍 بحث</button>
  </form>

  <table>
    <thead>
      <tr>
        <th>الكود</th>
        <th>الخطة</th>
        <th>المدة</th>
        <th>السعر</th>
        <th>الحالة</th>
        <th>تاريخ الإنشاء</th>
        <th>باركود</th>
        <th>إجراءات</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $generator = new BarcodeGeneratorPNG();
      foreach ($vouchers as $v):
        $code = $v['code'];
        $plan = $v['plan_name'];
        $duration = $v['duration_days'];
        $price = $v['price'];
        $status = $v['status'];
        $created = date('Y-m-d', strtotime($v['created_at']));
        $barcode = base64_encode($generator->getBarcode($code, $generator::TYPE_CODE_128));
      ?>
        <tr>
          <td><?= $code ?></td>
          <td><?= htmlspecialchars($plan) ?></td>
          <td><?= $duration ?> يوم</td>
          <td><?= $price ?> ل.س</td>
          <td class="<?= $status === 'مستخدم' ? 'used' : 'unused' ?>"><?= $status ?></td>
          <td><?= $created ?></td>
          <td><img src="data:image/png;base64,<?= $barcode ?>" class="barcode-img"></td>
          <td>
            <?php if ($status === 'غير مستخدم'): ?>
              <form method="post" action="voucher_activate_action.php" style="display:inline;">
                <input type="hidden" name="code" value="<?= $code ?>">
                <button type="submit" class="action-btn activate-btn">🔓 تفعيل</button>
              </form>
            <?php endif; ?>

            <form method="post" action="print_vouchers.php" style="display:inline;">
              <input type="hidden" name="codes[]" value="<?= $code ?>">
              <button type="submit" class="action-btn print-btn">🖨️ طباعة</button>
            </form>

            <form method="post" action="delete_voucher.php" style="display:inline;">
              <input type="hidden" name="code" value="<?= $code ?>">
              <button type="submit" class="action-btn delete-btn">🗑️ حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

</body>
</html>
