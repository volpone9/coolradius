<?php
session_start();
if (!isset($_SESSION['admin_id'])) { http_response_code(403); exit('غير مصرح'); }
?>
<div>
  <h2>👋 أهلاً بك</h2>
  <p class="info">اختر تبويبًا من القائمة اليمنى لإدارة النظام. كل العمليات تتم هنا داخل لوحة التحكم.</p>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:12px">
    <div class="card" style="background:#0b1220;border:1px solid #1f2937;border-radius:12px;padding:14px">
      <div class="tag status-green">نصيحة</div>
      <h3>أمان اللوحة</h3>
      <p class="info">تم تفعيل CSRF لكل النماذج؛ حافظ على الجلسة آمنة.</p>
    </div>
    <div class="card" style="background:#0b1220;border:1px solid #1f2937;border-radius:12px;padding:14px">
      <div class="tag">تلميح</div>
      <h3>أداء أفضل</h3>
      <p class="info">استخدم التصفية والحدود في الجداول الكبيرة لتقليل الحمل.</p>
    </div>
  </div>
</div>
