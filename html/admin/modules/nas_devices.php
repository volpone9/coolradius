    <div class="form-row">
      <div><label>النوع</label>
        <select class="input" name="type">
          <option value="mikrotik">MikroTik</option>
          <option value="cisco">Cisco</option>
          <option value="other">Other</option>
        </select>
      </div>
      <div><label>السر</label><input class="input" name="secret" required></div>
    </div>
    <button class="btn primary" name="add_nas" value="1" data-success="تمت إضافة الجهاز">➕ إضافة جهاز</button>
  </form>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>الاسم</th><th>IP</th><th>النوع</th><th>إنشاء</th><th>إجراء</th></tr></thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= htmlspecialchars($r['ip']) ?></td>
            <td><?= htmlspecialchars($r['type']) ?></td>
            <td><?= htmlspecialchars($r['created_at']) ?></td>
            <td>
              <form data-ajax method="post" style="display:inline" onsubmit="return confirm('حذف الجهاز؟')">
                <input type="hidden" name="csrf_token" value="">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn danger" name="delete_nas" value="1">🗑️ حذف</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
