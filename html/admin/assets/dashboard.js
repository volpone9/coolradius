// خريطة أسماء الوحدات إلى العناوين التي ستظهر في رأس الصفحة
const linksToTitle = {
  welcome: 'الرئيسية',
  vouchers: 'إدارة الفواتشر',
  users: 'قائمة المستخدمين',
  nas_devices: 'أجهزة NAS',
  service_plans: 'خطط الخدمة',
  session_log: 'سجل الجلسات',
  voucher_logs: 'سجل الفواتشر',
  admins: 'إدارة المشرفين'
};

// عناصر أساسية
const panel = document.getElementById('panel');
const links = document.querySelectorAll('.nav a[data-module]');
const title = document.getElementById('pageTitle');
const toast = document.getElementById('toast');

// عرض رسالة منبثقة (Toast)
function showToast(msg) {
  toast.textContent = msg;
  toast.style.display = 'block';
  setTimeout(() => toast.style.display = 'none', 2500);
}

// تحميل وحدة داخل اللوحة
async function loadModule(name, params = '') {
  const url = `modules/${name}.php${params ? ('?' + params) : ''}`;
  title.textContent = linksToTitle[name] || 'لوحة التحكم';

  // تمييز الرابط النشط
  links.forEach(a => a.classList.remove('active'));
  document.querySelector(`.nav a[data-module="${name}"]`)?.classList.add('active');

  // رسالة انتظار
  panel.innerHTML = '<div class="info">… جاري التحميل</div>';

  try {
    const res = await fetch(url, { credentials: 'same-origin' });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const html = await res.text();
    panel.innerHTML = html;
    injectCsrf(panel);
    wireAjaxForms(panel);
  } catch (e) {
    panel.innerHTML = `<div class="info">تعذر تحميل الوحدة: ${e.message}</div>`;
  }
}

// حقن CSRF Token في النماذج
function injectCsrf(root) {
  root.querySelectorAll('form').forEach(f => {
    if (!f.querySelector('input[name="csrf_token"]')) {
      const inp = document.createElement('input');
      inp.type = 'hidden';
      inp.name = 'csrf_token';
      inp.value = CSRF; // متغير CSRF قادم من PHP في dashboard.php
      f.appendChild(inp);
    }
  });
}

// ربط النماذج وروابط التحميل الداخلي
function wireAjaxForms(root) {
  // النماذج التي تحمل data-ajax
  root.querySelectorAll('form[data-ajax]').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const action = form.getAttribute('action') || window.location.href;
      const method = (form.getAttribute('method') || 'POST').toUpperCase();
      const formData = new FormData(form);
      if (!formData.get('csrf_token')) formData.append('csrf_token', CSRF);

      try {
        const res = await fetch(action, {
          method,
          body: formData,
          credentials: 'same-origin'
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const html = await res.text();
        panel.innerHTML = html;
        injectCsrf(panel);
        wireAjaxForms(panel);
        const msg = form.dataset.success || 'تم التنفيذ بنجاح';
        showToast(msg);
      } catch (err) {
        showToast('حدث خطأ أثناء الطلب');
      }
    });
  });

  // الروابط الداخلية التي تحمل data-load
  root.querySelectorAll('a[data-load]').forEach(a => {
    a.addEventListener('click', (e) => {
      e.preventDefault();
      const target = a.dataset.load;
      const params = a.dataset.params || '';
      loadModule(target, params);
    });
  });
}

// تحميل الوحدة الأولى عند فتح اللوحة
loadModule('welcome');

// التنقل بين التبويبات
links.forEach(a => {
  a.addEventListener('click', (e) => {
    e.preventDefault();
    const mod = a.getAttribute('data-module');
    if (mod) loadModule(mod);
  });
});

// زر التحديث
document.getElementById('refreshBtn').addEventListener('click', () => {
  const active = document.querySelector('.nav a.active')?.getAttribute('data-module') || 'welcome';
  loadModule(active);
});
