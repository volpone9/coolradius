<?php
session_start();
require_once '/var/www/secure_config/config.php';
if (!isset($_SESSION['admin_id'])) { http_response_code(403); exit('غير مصرح'); }

$errors=[]; $success=false;

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) { $errors[]='CSRF غير صالح'; }
  else {
    if (isset($_POST['add_admin'])) {
      $username=trim($_POST['username']??''); $password=trim($_POST['password']??'');
      if(!$username||!$password){ $errors[]='المطلوب اسم مستخدم وكلمة مرور'; }
      else{
        $st=$pdo->prepare("SELECT COUNT(*) FROM admins WHERE username=?"); $st->execute([$username]);
        if($st->fetchColumn()>0){ $errors[]='اسم المستخدم موجود'; }
        else{
          $hash=password_hash($password, PASSWORD_BCRYPT);
          $pdo->prepare("INSERT INTO admins (username,password,created_at) VALUES (?,?,NOW())")->execute([$username,$hash]);
          $success=true;
        }
      }
    }
    if (isset($_POST['delete_admin'])) {
      $id=(int)($_POST['id']??0);
      if($id === (int)($_SESSION['admin_id'])) { $errors[]='لا يمكن حذف نفسك'; }
      else { $pdo->prepare("DELETE FROM admins WHERE id=?")->execute([$id]); $success=true; }
    }
  }
}

$rows=$pdo->query("SELECT id,username,created_at FROM admins ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div>
  <h2>⚙️ إدارة المشرفين</h2>
  <?php if($success): ?><div class="tag status-green">تم التنفيذ</div><?php endif; ?>
  <?php if($errors): ?><div class="tag status-red"><?= htmlspecialchars(implode(' | ',$errors)) ?></div><?php endif; ?>

  <form data-ajax method="post" style="margin:12px 0">
    <input type="hidden" name="csrf_token" value="">
    <div class="form-row">
      <div><label>اسم المستخدم</label><input class="input" name="username" required></div>
      <div><label>كلمة المرور</label><input class="input" type="password" name="password" required></div>
    </div>
    <button class="btn primary" name="add_admin" value="1" data-success="تمت إضافة المشرف">➕ إضافة مشرف</button>
  </form>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>المعرف</th><th>اسم المستخدم</th><th>إنشاء</th><th>إجراء</th></tr></thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?= (int)$r['id'] ?></td>
            <td><?= htmlspecialchars($r['username']) ?></td>
            <td><?= htmlspecialchars($r['created_at']) ?></td>
            <td>
              <form data-ajax method="post" style="display:inline" onsubmit="return confirm('حذف المشرف؟')">
                <input type="hidden" name="csrf_token" value="">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn danger" name="delete_admin" value="1">🗑️ حذف</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
