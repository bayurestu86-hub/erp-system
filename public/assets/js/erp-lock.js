/*
 * Auto lock screen.
 *  - Layar dikunci setelah ERP.lock.timeout detik tanpa aktivitas.
 *  - Peringatan hitung mundur ERP.lock.warning detik sebelum dikunci.
 *  - Tombol lock di topbar: elemen dengan atribut [data-erp-lock].
 *  - Sinkron antar tab (localStorage) + heartbeat ke server saat user aktif.
 */
(function () {
  'use strict';

  var cfg = window.ERP && window.ERP.lock;
  if (!cfg) { return; }

  var K_ACTIVITY = 'erp:lastActivity', K_LOCKED = 'erp:locked', K_UNLOCKED = 'erp:unlocked';
  var timeout = (cfg.timeout || 0) * 1000;
  var warning = Math.min(cfg.warning || 0, cfg.timeout || 0) * 1000;
  var locking = false, last = Date.now(), lastPing = Date.now(), warnEl = null;

  function lsGet(k) { try { return +localStorage.getItem(k) || 0; } catch (e) { return 0; } }
  function lsSet(k, v) { try { localStorage.setItem(k, String(v)); } catch (e) {} }

  function lockNow() {
    if (locking) { return; }
    locking = true;
    lsSet(K_LOCKED, Date.now());
    location.href = cfg.lockUrl + '?next=' + encodeURIComponent(location.pathname + location.search);
  }

  // ---- peringatan --------------------------------------------------------
  function ensureWarn() {
    if (warnEl) { return warnEl; }
    warnEl = document.createElement('div');
    warnEl.className = 'erp-lock-warning';
    warnEl.setAttribute('role', 'alert');
    warnEl.innerHTML =
      '<span class="fas fa-lock text-warning fs-5"></span>' +
      '<div class="flex-1"><strong>Layar akan terkunci</strong>' +
      '<div class="fs-10">dalam <span data-count>0</span> detik karena tidak ada aktivitas.</div></div>' +
      '<button type="button" class="btn btn-primary btn-sm">Tetap aktif</button>';
    warnEl.querySelector('button').addEventListener('click', markActive);
    document.body.appendChild(warnEl);
    return warnEl;
  }
  function showWarn(sec) {
    var el = ensureWarn();
    el.querySelector('[data-count]').textContent = sec;
    el.classList.add('show');
  }
  function hideWarn() { if (warnEl) { warnEl.classList.remove('show'); } }

  // ---- aktivitas ---------------------------------------------------------
  var throttleAt = 0;
  function markActive() {
    var now = Date.now();
    last = now;
    hideWarn();
    if (now - throttleAt > 1000) { throttleAt = now; lsSet(K_ACTIVITY, now); }
  }
  ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart', 'click'].forEach(function (ev) {
    window.addEventListener(ev, markActive, { passive: true, capture: true });
  });
  window.addEventListener('scroll', markActive, { passive: true, capture: true });

  // ---- heartbeat ke server ----------------------------------------------
  function ping() {
    lastPing = Date.now();
    fetch(cfg.pingUrl, {
      method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (res) {
      if (res.status === 401 || res.status === 423) {
        locking = true;
        location.href = res.headers.get('X-Redirect') || cfg.screenUrl;
      }
    }).catch(function () {});
  }

  // ---- timer -------------------------------------------------------------
  function tick() {
    if (locking) { return; }
    var idleSince = Math.max(last, lsGet(K_ACTIVITY));
    var idle = Date.now() - idleSince;

    if (timeout > 0) {
      if (idle >= timeout) { lockNow(); return; }
      if (warning > 0 && idle >= timeout - warning) { showWarn(Math.ceil((timeout - idle) / 1000)); }
      else { hideWarn(); }
    }

    var every = timeout > 0 ? Math.max(15000, Math.min(60000, timeout / 3)) : 60000;
    if (Date.now() - lastPing >= every && idle < every) { ping(); }
  }
  setInterval(tick, 1000);
  document.addEventListener('visibilitychange', tick);

  // ---- tombol lock + sinkron tab ----------------------------------------
  document.addEventListener('click', function (e) {
    var el = e.target.closest && e.target.closest('[data-erp-lock]');
    if (el) { e.preventDefault(); lockNow(); }
  });
  window.addEventListener('storage', function (e) {
    if (e.key === K_LOCKED && !locking) { locking = true; location.href = cfg.screenUrl; }
  });

  // Halaman ini hanya bisa dimuat saat sesi tidak terkunci.
  lsSet(K_UNLOCKED, Date.now());
  markActive();
})();
