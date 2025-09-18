<?php
session_start();
require_once '/var/www/secure_config/config.php';
if (!isset($_SESSION['admin_id'])) { http_response_code(403); exit('غير مصرح'); }

$errors=[]; $success=null;

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['use_voucher'])) {
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) { $errors[]='CSRF غير صالح'; }
  $username=trim($_POST['username']??'');
  $code=trim($_POST['voucher_code']??'');
  if(!$username||!$code){ $errors[]='أدخل اسم المستخدم والكود'; }
  if(!$errors){
    $st=$pdo->prepare("SELECT * FROM vouchers WHERE code=? AND status='غير مستخدم'");
    $st->execute([$code]); $voucher=$st->fetch(PDO::FETCH_ASSOC);
    if(!$voucher){ $errors[]='الكود غير صالح/مستخدم'; }
    else{
      $st=$pdo->prepare("SELECT id,plan_name,speed_limit,price,duration_days,data_limit_gb FROM service_plans WHERE id=?");
      $st->execute([$voucher['plan_id']]); $plan=$st->fetch(PDO::FETCH_ASSOC);
      if(!$plan){ $errors[]='الخطة غير موجودة'; }
      else{
        $expiration=date('Y-m-d H:i:s', strtotime("+{$plan['duration_days']} days"));
        $data_limit_mb = $plan['data_limit_gb']>0 ? $plan['data_limit_gb']*1024 : null;
        try {
          $pdo->beginTransaction();
          $pdo->prepare("UPDATE radcheck SET expiration=?, account_status='نشط' WHERE username=? AND attribute='Cleartext-Password'")
              ->execute([$expiration,$username]);

          $pdo->prepare("DELETE FROM radreply WHERE username=? AND attribute='Mikrotik-Rate-Limit'")->execute([$username]);
          if(!empty($plan['speed_limit'])){
            $pdo->prepare("INSERT INTO radreply (username,attribute,op,value) VALUES (?,?,?,?)")
                ->execute([$username,'Mikrotik-Rate-Limit','=',''.$plan['speed_limit']]);
          }

          $pdo->prepare("REPLACE INTO user_billing (username,plan_id,start_date,end_date,status,amount_due,payment_status,data_limit_mb,data_used_mb)
                         VALUES (?,?,NOW(),?,'فعال',?,'مدفوع',?,0)")
              ->execute([$username,$plan['id'],$expiration,$plan['price'],$data_limit_mb]);

          $pdo->prepare("UPDATE vouchers SET status='مستخدم', used_by=?, used_at=NOW() WHERE code=?")
              ->execute([$username,$code]);

          $pdo->prepare("INSERT INTO voucher_logs (username,voucher_code,plan_name,action,ip_address,created_at)
                         VALUES (?,?,?,?,?,NOW())")
              ->execute([$username,$code,$plan['plan_name'],'تجديد',$_SERVER['REMOTE_ADDR'] ?? 'غير معروف']);

          $pdo->commit();
          $success="تم التجديد للمستخدم {$username} حتى ".date('Y-m-d',strtotime($expiration));
        } catch (Exception $e) {
          $pdo->rollBack(); $errors[]='فشل العملية: '.htmlspecialchars($e->getMessage());
        }
      }
    }
  }
}

$list=$pdo->query("SELECT code,plan_id,status,used_by,used_at,created_at FROM vouchers ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
$plansMap = [];
foreach ($pdo->query("SELECT id, plan_name FROM service_plans") as $p) { $plansMap[$p['id']]=$p['plan_name']; }
?>
<div>
  <h2>🎟️ الفواتشر</h2>
  <?php if($success): ?><div class="tag status-green"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if($errors): ?><div class="tag status-red"><?= htmlspecialchars(implode(' | ',$errors)) ?></div><?php endif; ?>

  <form data-ajax method="post" style="margin:12px 0">
    <input type="hidden" name="csrf_token" value="">
    <div class="form-row">
      <div>
        <label>اسم المستخدم</label>
        <input class="input" name="username" required>
      </div>
      <div>
        <label>كود الفاوتشر</label>
        <input class="input" name="voucher_code" required>
      </div>
    </div>
    <button class="btn primary" name="use_voucher" value="1" data-success="تم استخدام الفاوتشر">✅ تجديد بالفاوتشر</button>
  </form>

  <h3 style="margin-top:16px">أحدث الفواتشر</h3>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>الكود</th><th>الخطة</th><th>الحالة</th><th>المستخدم</th><th>وقت الاستخدام</th><th>إنشاء</th></tr></thead>
      <tbody>
        <?php foreach($list
