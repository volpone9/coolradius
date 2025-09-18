<?php
session_start();
require_once '/var/www/secure_config/config.php';
if (!isset($_SESSION['admin_id'])) { http_response_code(403); exit('غير مصرح'); }

$errors=[]; $success=false;

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $errors[]='CSRF غير صالح';
  } else {
    if (isset($_POST['add_plan'])) {
      $plan_name=trim($_POST['plan_name']??'');
      $speed_limit=trim($_POST['speed_limit']??'');
      $duration_days=(int)($_POST['duration_days']??0);
      $price=(float)($_POST['price']??0);
      $data_limit_gb=(int)($_POST['data_limit_gb']??0);
      $description=trim($_POST['description']??'');

      if (!$plan_name||!$duration_days||!$price) {
        $errors[]='الحقول الأساسية مطلوبة.';
      } else {
        $st=$pdo->prepare("SELECT COUNT(*) FROM service_plans WHERE plan_name=?");
        $st->execute([$plan_name]);
        if ($st->fetchColumn()>0) {
          $errors[]='اسم الخطة مستخدم مسبقًا.';
        } else {
          $st=$pdo->prepare("INSERT INTO service_plans (plan_name,speed_limit,duration_days,price,description,data_limit_gb) VALUES (?,?,?,?,?,?)");
          $st->execute([$plan_name,$speed_limit,$duration_days,$price,$description,$data_limit_gb]);
          $success=true;
        }
      }
    }

    if (isset($_POST['delete_plan'])) {
      $id=(int)($_POST['delete_id']??0);
      $pdo->prepare("DELETE FROM service_plans WHERE id=?")->execute([$id]);
      $success=true;
    }
  }
}

$plans=$pdo->query("SELECT * FROM service_plans ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div>
  <h2>📦 خطط الخدمة</h2>

  <?php if($success): ?><div class="tag status-green">تم التنفيذ بنجاح</div><?php endif; ?>
  <?php if($errors): ?><div class="tag status-red"><?= htmlspecialchars(implode(' | ',$errors)) ?></div><?php endif; ?>

  <form data-ajax method="post" style="margin:12px 0">
    <input type="hidden" name="csrf_token" value="">
    <div class="form-row">
      <div>
        <label>اسم الخطة *</label>
        <input class="input" name="plan_name" required>
      </div>
      <div>
        <label>السرعة</label>
        <input class="input" name="speed_limit" placeholder="512k/2M">
      </div>
    </div>
    <div class="form-row">
      <div>
        <label>المدة (أيام) *</label>
        <input class="input" type="number" name="duration_days" required>
      </div>
      <div>
        <label>السعر *</label>
        <input class="input" type="number" step="0.01" name="price" required>
      </div>
    </div>
    <div class="form-row">
      <div>
        <label>الحد (GB)</label>
        <input class="input" type="number" name="data_limit_gb" placeholder="مثال: 20">
      </div>
      <div>
        <label>الوصف</label>
        <input class="input" name="description">
      </div>
    </div>
    <button class="btn primary" name="add_plan" value="1" data-success="تمت إضافة الخطة">💾 إضافة الخطة</button>
  </form>

  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <th>الاسم</th><th>السرعة</th><th>المدة</th><th>السعر</th><th>الحد</th><th>الوصف</th><th>إنشاء</th><th>إجراء</th>
      </tr></thead>
      <tbody>
      <?php foreach($plans as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['plan_name']) ?></td>
          <td><?= htmlspecialchars($p['speed_limit']) ?: '—' ?></td>
          <td><?= (int)$p['duration_days'] ?> يوم</td>
          <td><?= number_format((float)$p['price'],2) ?> ل.س</td>
          <td><?= ((int)$p['data_limit_gb']>0) ? ((int)$p['data_limit_gb'].' GB') : 'غير محدودة' ?></td>
          <td><?= htmlspecialchars($p['description']) ?></td>
          <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($p['created_at']))) ?></td>
          <td>
            <form data-ajax method="post" style="display:inline">
              <input type="hidden" name="csrf_token" value="">
              <input type="hidden" name="delete_id" value="<?= (int)$p['id'] ?>">
              <button class="btn danger" name="delete_plan" value="1" onclick="return confirm('حذف الخطة؟')">🗑️ حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
