<?php
require_once '/var/www/secure_config/config.php';
require_once 'vendor/autoload.php';

use Picqer\Barcode\BarcodeGeneratorPNG;

$success = false;
$error = null;
$vouchers = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_id = $_POST['plan_id'] ?? null;
    $quantity = intval($_POST['quantity'] ?? 0);

    if (!$plan_id || $quantity <= 0) {
        $error = "يرجى اختيار الخطة وتحديد عدد الفاوتشرات.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM service_plans WHERE id = ?");
        $stmt->execute([$plan_id]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plan) {
            $error = "الخطة غير موجودة.";
        } else {
            $duration = $plan['duration_days'];
            $price = $plan['price'];
            $plan_name = $plan['plan_name'];

            for ($i = 0; $i < $quantity; $i++) {
                $code = str_pad(mt_rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);

                $stmt = $pdo->prepare("INSERT INTO vouchers (code, plan_id, duration_days, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$code, $plan_id, $duration, $price]);

                $vouchers[] = [
                    'code' => $code,
                    'plan_name' => $plan_name
                ];
            }

            $success = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
  <meta charset="UTF-8">
  <title>🎟️ توليد الفاوتشرات</title>
  <style>
    body { font-family: 'Tahoma', sans-serif; direction: rtl; padding: 20px; background: #f4f4f4; }
    form { background: #fff; padding: 20px; border: 1px solid #ccc; max-width: 500px; margin: auto; }
    input, select, button { width: 100%; padding: 10px; margin-bottom: 10px; }
    .success { color: green; text-align: center; }
    .error { color: red; text-align: center; }
    .voucher-list { display: flex; flex-wrap: wrap; justify-content: center; gap: 20px; margin-top: 20px; }
    .voucher-card { background: #fff; padding: 10px; border: 1px solid #ccc; text-align: center; width: 200px; box-shadow: 0 0 5px rgba(0,0,0,0.1); }
    img { max-width: 100%; }
    .label { font-weight: bold; margin-bottom: 5px; }
    .print-button { display: block; margin: 30px auto; padding: 10px 20px; background: #007bff; color: #fff; border: none; cursor: pointer; font-size: 16px; border-radius: 5px; }
  </style>
</head>
<body>

  <h2 style="text-align:center;">🎟️ توليد الفاوتشرات المرتبطة بالخطة</h2>

  <?php if ($success): ?>
    <p class="success">✅ تم توليد <?= count($vouchers) ?> فاوتشر بنجاح.</p>
  <?php elseif ($error): ?>
    <p class="error"><?= $error ?></p>
  <?php endif; ?>

  <form method="post">
    <label>اختر الخطة:</label>
    <select name="plan_id" required>
      <option value="">-- اختر --</option>
      <?php
      $plans = $pdo->query("SELECT id, plan_name FROM service_plans")->fetchAll(PDO::FETCH_ASSOC);
      foreach ($plans as $p):
      ?>
        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['plan_name']) ?></option>
      <?php endforeach; ?>
    </select>

    <label>عدد الفاوتشرات:</label>
    <input type="number" name="quantity" min="1" required>

    <button type="submit">⚙️ توليد</button>
  </form>

  <?php if ($success): ?>
    <div class="voucher-list">
      <?php
      $generator = new BarcodeGeneratorPNG();
      foreach ($vouchers as $v):
        $barcode = base64_encode($generator->getBarcode($v['code'], $generator::TYPE_CODE_128));
      ?>
        <div class="voucher-card">
          <div class="label">كود: <?= $v['code'] ?></div>
          <div class="label">الخطة: <?= htmlspecialchars($v['plan_name']) ?></div>
          <img src="data:image/png;base64,<?= $barcode ?>">
        </div>
      <?php endforeach; ?>
    </div>

    <form method="post" action="print_vouchers.php">
      <?php foreach ($vouchers as $v): ?>
        <input type="hidden" name="codes[]" value="<?= $v['code'] ?>">
      <?php endforeach; ?>
      <button type="submit" class="print-button">🖨️ حفظ PDF / طباعة</button>
    </form>
  <?php endif; ?>

</body>
</html>
