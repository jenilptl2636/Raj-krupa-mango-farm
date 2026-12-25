/**
 * assets/js/admin.js
 * Admin Panel interactive helpers: Password visibility toggle, real-time order polling,
 * chime alerts, modals, and multi-tab `?as_role=` synchronization.
 */
(function () {
  'use strict';

  window.toggleInputPassword = function (inputId, iconId) {
    const inp = document.getElementById(inputId);
    const ico = document.getElementById(iconId);
    if (!inp) return;
    if (inp.type === 'password') {
      inp.type = 'text';
      if (ico) {
        ico.classList.remove('fa-eye');
        ico.classList.add('fa-eye-slash');
      }
    } else {
      inp.type = 'password';
      if (ico) {
        ico.classList.remove('fa-eye-slash');
        ico.classList.add('fa-eye');
      }
    }
  };

  window.escapeHtml = function (str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  };

  window.rkmAdminToast = function (message, type) {
    const box = document.createElement('div');
    const isErr = type === 'error';
    box.className = 'fixed top-5 right-5 z-[95] px-4 py-3 rounded-2xl text-xs font-bold shadow-2xl border ' +
      (isErr ? 'bg-red-950/95 border-red-500/50 text-red-200' : 'bg-onyx-900/95 border-gold-500/50 text-gold-300');
    box.textContent = message;
    document.body.appendChild(box);
    setTimeout(() => box.remove(), 3500);
  };

  window.initOrderPolling = function (apiUrl, asRole, initialMaxId) {
    let lastMaxId = Number(initialMaxId || 0);
    setInterval(async () => {
      try {
        const res = await fetch(apiUrl + '?last_id=' + encodeURIComponent(lastMaxId) + '&as_role=' + encodeURIComponent(asRole));
        const data = await res.json();
        if (data.success && Number(data.max_id) > lastMaxId) {
          lastMaxId = Number(data.max_id);
          if (data.new_orders_count > 0) {
            window.rkmAdminToast('New Mango Order Received! (' + data.new_orders_count + ' new)');
            const badge = document.getElementById('liveOrderCount');
            if (badge && data.stats) badge.textContent = data.stats.total;
          }
        }
      } catch (e) {}
    }, 18000);
  };
})();
