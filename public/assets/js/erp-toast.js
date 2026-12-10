(function (global) {
  'use strict';

  var queue = [];
  var container = null;
  var defaultDelay = 5000;

  var config = {
    success:  { title: 'Berhasil',  bg: 'bg-success',  icon: 'check-circle' },
    error:    { title: 'Gagal',     bg: 'bg-danger',   icon: 'exclamation-circle' },
    warning:  { title: 'Peringatan',bg: 'bg-warning',  icon: 'exclamation-triangle', dark: true },
    info:     { title: 'Informasi', bg: 'bg-info',     icon: 'info-circle', dark: true },
    primary:  { title: 'Notifikasi',bg: 'bg-primary',  icon: 'circle-info' },
    secondary:{ title: 'Notifikasi',bg: 'bg-secondary',icon: 'circle-info' }
  };

  function getContainer() {
    if (container && container.isConnected) { return container; }
    container = document.getElementById('erp-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'erp-toast-container';
      container.className = 'toast-container position-fixed top-0 end-0 p-3';
      container.style.zIndex = '1080';
      container.setAttribute('aria-live', 'polite');
      container.setAttribute('aria-atomic', 'true');
      document.body.appendChild(container);
    }
    return container;
  }

  function createToast(message, type, title, options) {
    var normalized = String(type || 'info').toLowerCase();
    if (normalized === 'danger') { normalized = 'error'; }
    var setting = config[normalized] || config.info;
    var toast = document.createElement('div');
    toast.className = 'toast';
    toast.setAttribute('role', normalized === 'error' || normalized === 'warning' ? 'alert' : 'status');
    toast.setAttribute('aria-live', normalized === 'error' || normalized === 'warning' ? 'assertive' : 'polite');
    toast.setAttribute('aria-atomic', 'true');
    var autohide = !(options && options.autohide === false);
    var delay = options && Number.isFinite(Number(options.delay))
      ? Math.max(0, Number(options.delay))
      : defaultDelay;
    toast.setAttribute('data-bs-autohide', autohide ? 'true' : 'false');
    toast.setAttribute('data-bs-delay', String(delay));

    var header = document.createElement('div');
    header.className = 'toast-header ' + setting.bg + (setting.dark ? ' text-dark' : ' text-white');
    var icon = document.createElement('span');
    icon.className = 'fas fa-' + setting.icon + ' me-2';
    var strong = document.createElement('strong');
    strong.className = 'me-auto';
    strong.textContent = title || setting.title;
    var closeWrap = document.createElement('div');
    closeWrap.setAttribute('data-bs-theme', setting.dark ? 'light' : 'dark');
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close';
    close.setAttribute('data-bs-dismiss', 'toast');
    close.setAttribute('aria-label', 'Tutup');
    closeWrap.appendChild(close);
    header.appendChild(icon);
    header.appendChild(strong);
    header.appendChild(closeWrap);

    var body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = String(message);

    toast.appendChild(header);
    toast.appendChild(body);
    getContainer().appendChild(toast);

    if (global.bootstrap && global.bootstrap.Toast) {
      toast.addEventListener('hidden.bs.toast', function () {
        toast.remove();
      }, { once: true });
      global.bootstrap.Toast.getOrCreateInstance(toast, {
        autohide: autohide,
        delay: delay
      }).show();
    } else {
      toast.classList.add('show');
      close.addEventListener('click', function () {
        toast.remove();
      });
      if (autohide) {
        global.setTimeout(function () {
          toast.remove();
        }, delay);
      }
    }
  }

  function show(message, type, title, options) {
    if (message === undefined || message === null || String(message).trim() === '') { return; }
    if (!document.body) {
      queue.push([message, type, title, options]);
      return;
    }
    createToast(message, type, title, options);
  }

  function flush() {
    while (queue.length) {
      var item = queue.shift();
      createToast(item[0], item[1], item[2], item[3]);
    }
  }

  global.ERPToast = {
    show: show,
    success: function (message, title, options) { show(message, 'success', title, options); },
    error: function (message, title, options) { show(message, 'error', title, options); },
    warning: function (message, title, options) { show(message, 'warning', title, options); },
    info: function (message, title, options) { show(message, 'info', title, options); },
    showMany: function (items) {
      if (!Array.isArray(items)) { return; }
      items.forEach(function (item) {
        show(item.message, item.type, item.title, item.options);
      });
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', flush);
  } else {
    flush();
  }
})(window);
