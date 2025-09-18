<?php
require_once '/var/www/secure_config/config.php';
require_once 'vendor/autoload.php';

use Picqer\Barcode\BarcodeGeneratorPNG;

// جلب جميع الفاوتشرات من قاعدة البيانات
$stmt = $pdo->query("SELECT v.*, s.plan_name, s.duration_days FROM vouchers v JOIN service_plans s ON v.plan_id = s.id ORDER BY v.created_at DESC");
$vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>🔓 إدارة وتفعيل الفاوتشرات</title>
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 30px; background: #f4f4f4; }
    table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 20px; }
    th, td { padding: 10px; border: 1px solid #ccc; text-align: center; font-size: 14px; }
    th { background: #eee; }
    .barcode-img { height: 40px; }
    .action-btn { padding: 6px 12px; margin: 2px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
    .activate-btn { background: #28a745; color: #fff; }
    .print-btn { background: #007bff; color: #fff; }
    .pdf-btn { background: #6c757d; color: #fff; }
    .used { color: red; font-weight: bold; }
    .unused { color: green; font-weight: bold; }
  </style>
</head>
<body>

  <h2 style="text-align:center;">🔓 إدارة وتفعيل الفاوتشرات</h2>

  <table>
    <thead>
      <tr>
        <th>الكود</th>
        <th>الخطة</th>
        <th>المدة (يوم)</th>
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
          <td><?= $duration ?></td>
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

            <form method="post" action="print_vouchers.php" style="display:inline;">
              <input type="hidden" name="codes[]" value="<?= $code ?>">
              <button type="submit" class="action-btn pdf-btn">💾 حفظ PDF</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

</body>
</html>
