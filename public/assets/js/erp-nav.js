/*
 * Navigasi parsial: pindah halaman hanya mengambil & mengganti #page-content.
 * Sidebar, topbar, CSS, dan JS tidak dimuat ulang.
 *
 * Server mengenali request ini lewat header "X-Partial: 1" dan membalas
 * hanya fragment konten (layouts/falcon_partial.php).
 *
 * Pengecualian (full page load biasa):
 *   - link/form dengan atribut data-full atau target
 *   - semua URL di bawah /auth/ (login, logout, lock)
 *   - link download / mailto / #hash / tombol dengan data-bs-toggle
 */
(function () {
  'use strict';

  var cfg = window.ERP;
  var container = document.getElementById('page-content');
  var supported = window.fetch && window.history && history.pushState && window.URL;

  // DataTables: jangan tampilkan alert() bila ajax gagal (mis. sesi habis).
  if (window.jQuery && jQuery.fn.dataTable) {
    jQuery.fn.dataTable.ext.errMode = 'none';
  }
  // Sesi habis / terkunci pada request AJAX jQuery -> redirect penuh.
  if (window.jQuery) {
    jQuery(document).ajaxError(function (e, xhr) {
      var to = xhr.getResponseHeader('X-Redirect');
      if (to && (xhr.status === 401 || xhr.status === 423)) { location.href = to; }
    });
  }

  if (!cfg || !cfg.partial || !container || !supported) { return; }

  var basePath = new URL(cfg.baseUrl).pathname.replace(/\/+$/, '');
  var controller = null;
  var ticket = 0;

  // ---- progress bar ------------------------------------------------------
  var bar = document.createElement('div');
  bar.id = 'erp-progress';
  document.body.appendChild(bar);
  var barTimer;
  function barStart() {
    clearTimeout(barTimer);
    bar.style.opacity = '1'; bar.style.width = '25%';
    barTimer = setTimeout(function () { bar.style.width = '70%'; }, 200);
  }
  function barDone() {
    clearTimeout(barTimer);
    bar.style.width = '100%';
    barTimer = setTimeout(function () { bar.style.opacity = '0'; bar.style.width = '0'; }, 250);
  }

  // ---- helpers -----------------------------------------------------------
  function relPath(url) {
    var p = url.pathname;
    if (basePath && p.indexOf(basePath) === 0) { p = p.slice(basePath.length); }
    return p.replace(/^\/+|\/+$/g, '');
  }
  function eligible(url) {
    if (url.origin !== location.origin) { return false; }
    if (basePath && url.pathname !== basePath && url.pathname.indexOf(basePath + '/') !== 0) { return false; }
    var rel = relPath(url);
    return !(rel === 'auth' || rel.indexOf('auth/') === 0);
  }
  function samePage(a, b) { return a.pathname === b.pathname && a.search === b.search; }

  // Pola glob ('*' = sembarang karakter) dari atribut JSON, mis. data-nav-match.
  function globMatch(a, attr, rel) {
    var raw = a.getAttribute(attr);
    if (!raw) { return false; }
    try {
      return JSON.parse(raw).some(function (p) {
        var re = new RegExp('^' + p.replace(/^\/+|\/+$/g, '').replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$');
        return re.test(rel);
      });
    } catch (e) { return false; }
  }

  function setActive(url) {
    var rel = relPath(new URL(url, location.href));
    var best = null, bestLen = -1;

    document.querySelectorAll('#erp-sidebar a.nav-link[data-nav-url]').forEach(function (a) {
      a.classList.remove('active');
      a.removeAttribute('aria-current');

      var u = a.getAttribute('data-nav-url');
      if (globMatch(a, 'data-nav-except', rel)) { return; }

      // Pola match eksplisit menang atas prefix URL biasa.
      if (globMatch(a, 'data-nav-match', rel)) {
        if (bestLen < 1e6) { best = a; bestLen = 1e6; }
        return;
      }

      if (u && (rel === u || rel.indexOf(u + '/') === 0) && u.length > bestLen) {
        best = a;
        bestLen = u.length;
      }
    });

    // Tutup status aktif lama pada seluruh indikator dropdown.
    document.querySelectorAll('#erp-sidebar a.dropdown-indicator').forEach(function (toggle) {
      toggle.classList.add('collapsed');
      toggle.setAttribute('aria-expanded', 'false');
    });

    if (!best) { return; }

    best.classList.add('active');
    best.setAttribute('aria-current', 'page');

    // Buka SEMUA tingkat parent, bukan hanya submenu terdekat.
    var parent = best.parentElement;
    while (parent && parent.id !== 'erp-sidebar') {
      if (parent.matches && parent.matches('ul.collapse')) {
        parent.classList.add('show');
        var toggle = parent.previousElementSibling;
        if (toggle && toggle.matches('a.dropdown-indicator')) {
          toggle.classList.remove('collapsed');
          toggle.setAttribute('aria-expanded', 'true');
        }
      }
      parent = parent.parentElement;
    }
  }

  function runScripts(root) {
    root.querySelectorAll('script').forEach(function (old) {
      var s = document.createElement('script');
      Array.prototype.forEach.call(old.attributes, function (a) { s.setAttribute(a.name, a.getAttribute ? a.value : ''); });
      s.text = old.textContent;
      old.parentNode.replaceChild(s, old);
    });
  }

  function closeMobileMenu() {
    var el = document.getElementById('navbarVerticalCollapse');
    if (el && el.classList.contains('show') && window.bootstrap) {
      var inst = bootstrap.Collapse.getInstance(el);
      if (inst) { inst.hide(); }
    }
  }

  function closePageModals() {
    if (!window.bootstrap || !window.bootstrap.Modal) { return Promise.resolve(); }

    var modals = Array.prototype.slice.call(container.querySelectorAll('.modal.show'));
    return Promise.all(modals.map(function (modal) {
      return new Promise(function (resolve) {
        var instance = window.bootstrap.Modal.getOrCreateInstance(modal);
        var finished = false;

        function finish() {
          if (finished) { return; }
          finished = true;
          modal.removeEventListener('shown.bs.modal', hideAfterShow);
          resolve();
        }

        function hideAfterShow() {
          instance.hide();
        }

        modal.addEventListener('hidden.bs.modal', finish, { once: true });
        modal.addEventListener('shown.bs.modal', hideAfterShow, { once: true });
        instance.hide();

        if (!modal.classList.contains('show')) { finish(); }
      });
    }));
  }

  // ---- inti: ambil & ganti konten ---------------------------------------
  function visit(url, opts) {
    opts = opts || {};
    if (controller) { controller.abort(); }
    controller = new AbortController();
    var mine = ++ticket;

    barStart();
    container.classList.add('erp-loading');

    return fetch(url, {
      method: opts.method || 'GET',
      body: opts.body,
      // X-Requested-With: agar Debug Toolbar CI4 tidak menyuntikkan HTML ke fragmen.
      headers: { 'X-Partial': '1', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
      cache: 'no-store',
      signal: controller.signal
    }).then(function (res) {
      if (mine !== ticket) { return; }

      var to = res.headers.get('X-Redirect');
      if (to) { location.href = to; return; }

      // Bukan fragment (halaman login, error 404/500, file) -> muat penuh.
      if (!res.headers.get('X-Partial-Response')) { location.href = res.url || url; return; }

      return res.text().then(function (html) {
        if (mine !== ticket) { return; }

        return closePageModals().then(function () {
          if (mine !== ticket) { return; }

          document.querySelectorAll('.tooltip').forEach(function (t) { t.remove(); });
          container.innerHTML = html;
          if (window.ERPChoices) { window.ERPChoices.init(container); }
          runScripts(container);

          var title = res.headers.get('X-Page-Title');
          if (title) { document.title = decodeURIComponent(title); }

          var finalUrl = res.url || url;
          if (opts.push !== false && finalUrl !== location.href) {
            history.pushState({ erp: true }, '', finalUrl);
          }

          setActive(finalUrl);
          closeMobileMenu();
          if (opts.push !== false) { window.scrollTo(0, 0); }

          if (window.bootstrap) {
            container.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { new bootstrap.Tooltip(el); });
          }
        });
      });
    }).catch(function (err) {
      if (err && err.name === 'AbortError') { return; }
      location.href = url; // fallback aman: full page load
    }).then(function () {
      if (mine === ticket) { barDone(); container.classList.remove('erp-loading'); }
    });
  }

  // ---- link --------------------------------------------------------------
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }

    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.hasAttribute('data-full') || a.hasAttribute('data-erp-lock') || a.hasAttribute('download') ||
        a.hasAttribute('data-bs-toggle') || (a.target && a.target !== '_self')) { return; }

    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) { return; }

    var url = new URL(a.href, location.href);
    if (!eligible(url)) { return; }
    if (samePage(url, location) && url.hash) { return; } // anchor di halaman yang sama

    e.preventDefault();
    visit(url.href);
  });

  // ---- form --------------------------------------------------------------
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !container.contains(form) || form.hasAttribute('data-full') || form.target) { return; }

    var method = (form.getAttribute('method') || 'GET').toUpperCase();
    var action = new URL(form.getAttribute('action') || location.href, location.href);
    if (!eligible(action)) { return; }

    e.preventDefault();
    var data = new FormData(form);
    if (e.submitter && e.submitter.name) { data.append(e.submitter.name, e.submitter.value); }

    if (method === 'GET') {
      data.forEach(function (v, k) { action.searchParams.set(k, v); });
      visit(action.href);
      return;
    }

    var hasFile = false;
    data.forEach(function (v) { if (v instanceof File && v.name) { hasFile = true; } });
    visit(action.href, { method: method, body: hasFile ? data : new URLSearchParams(data) });
  });

  // ---- tombol back/forward ----------------------------------------------
  var current = new URL(location.href);
  history.replaceState({ erp: true }, '', location.href);
  window.addEventListener('popstate', function () {
    var next = new URL(location.href);
    var same = samePage(next, current);
    current = next;
    if (same) { return; } // hanya hash berubah
    visit(location.href, { push: false });
  });
  // jaga "current" tetap mutakhir saat pushState
  var push = history.pushState;
  history.pushState = function () {
    var r = push.apply(history, arguments);
    current = new URL(location.href);
    return r;
  };
})();
