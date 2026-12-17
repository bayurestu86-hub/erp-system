/*
 * Dialog konfirmasi bersama (pengganti window.confirm).
 *
 * Form:   <form data-confirm="Hapus gudang X?" data-confirm-ok="Hapus"> ... </form>
 *         Opsi lain: data-confirm-title, data-confirm-variant (danger|warning|primary|success).
 * Kode:   ERPConfirm.ask({ message: '...', okText: 'Ya', variant: 'danger' }).then(function (yes) { ... });
 *
 * Memakai event delegasi, jadi form yang dibuat DataTables / navigasi parsial ikut tercakup.
 */
(function (global) {
  'use strict';

  var VARIANTS = { danger: 'fa-exclamation-triangle', warning: 'fa-exclamation-circle', primary: 'fa-question-circle', success: 'fa-check-circle' };
  var modalEl = null, titleEl, messageEl, iconEl, okBtn, cancelBtn, pending = null;

  function build() {
    if (modalEl && modalEl.isConnected) { return; }
    modalEl = document.createElement('div');
    modalEl.className = 'modal fade';
    modalEl.id = 'erp-confirm-modal';
    modalEl.tabIndex = -1;
    modalEl.setAttribute('aria-labelledby', 'erp-confirm-title');
    modalEl.setAttribute('aria-hidden', 'true');
    modalEl.innerHTML =
      '<div class="modal-dialog modal-dialog-centered">' +
        '<div class="modal-content">' +
          '<div class="modal-body p-4 text-center">' +
            '<span class="erp-confirm-icon mb-3"><span class="fas"></span></span>' +
            '<h5 class="mb-2" id="erp-confirm-title"></h5>' +
            '<p class="fs-10 mb-0 erp-confirm-message"></p>' +
          '</div>' +
          '<div class="modal-footer justify-content-center border-0 pt-0 pb-4">' +
            '<button type="button" class="btn btn-falcon-default btn-sm" data-erp-cancel>Batal</button>' +
            '<button type="button" class="btn btn-sm" data-erp-ok></button>' +
          '</div>' +
        '</div>' +
      '</div>';
    document.body.appendChild(modalEl);
    titleEl = modalEl.querySelector('#erp-confirm-title');
    messageEl = modalEl.querySelector('.erp-confirm-message');
    iconEl = modalEl.querySelector('.erp-confirm-icon');
    okBtn = modalEl.querySelector('[data-erp-ok]');
    cancelBtn = modalEl.querySelector('[data-erp-cancel]');
    modalEl.addEventListener('shown.bs.modal', function () { cancelBtn.focus(); });
  }

  function ask(opts) {
    opts = opts || {};
    var message = opts.message || 'Yakin ingin melanjutkan?';
    if (!global.bootstrap || !global.bootstrap.Modal) { return Promise.resolve(global.confirm(message)); }

    build();
    if (pending) { pending(false); }

    var variant = VARIANTS[opts.variant] ? opts.variant : 'danger';
    titleEl.textContent = opts.title || 'Konfirmasi';
    messageEl.textContent = message;
    okBtn.textContent = opts.okText || 'Ya, lanjutkan';
    okBtn.className = 'btn btn-sm btn-' + variant;
    iconEl.className = 'erp-confirm-icon is-' + variant + ' mb-3';
    // Font Awesome (mode SVG) mengganti <span class="fas"> menjadi <svg> yang className-nya
    // read-only, jadi ikon dibuat ulang tiap dialog dibuka, bukan diubah di tempat.
    iconEl.textContent = '';
    var glyph = document.createElement('span');
    glyph.className = 'fas ' + VARIANTS[variant];
    glyph.setAttribute('aria-hidden', 'true');
    iconEl.appendChild(glyph);

    var instance = global.bootstrap.Modal.getOrCreateInstance(modalEl);
    return new Promise(function (resolve) {
      var settled = false;
      function done(value) {
        if (settled) { return; }
        settled = true;
        pending = null;
        resolve(value);
      }
      pending = done;
      okBtn.onclick = function () { done(true); instance.hide(); };
      cancelBtn.onclick = function () { done(false); instance.hide(); };
      modalEl.addEventListener('hidden.bs.modal', function () { done(false); }, { once: true });
      instance.show();
    });
  }

  function optionsFrom(el) {
    return {
      message: el.getAttribute('data-confirm'),
      title: el.getAttribute('data-confirm-title'),
      okText: el.getAttribute('data-confirm-ok'),
      variant: el.getAttribute('data-confirm-variant')
    };
  }

  // Capture phase: berjalan sebelum handler submit erp-nav.js (navigasi parsial).
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.hasAttribute || !form.hasAttribute('data-confirm')) { return; }
    if (form.__erpConfirmed) { form.__erpConfirmed = false; return; }

    e.preventDefault();
    e.stopImmediatePropagation();
    var submitter = e.submitter || null;
    ask(optionsFrom(form)).then(function (yes) {
      if (!yes) { return; }
      form.__erpConfirmed = true;
      try {
        if (form.requestSubmit) { submitter ? form.requestSubmit(submitter) : form.requestSubmit(); }
        else { form.submit(); }
      } catch (err) {
        form.submit();
      }
      setTimeout(function () { form.__erpConfirmed = false; }, 0);
    });
  }, true);

  global.ERPConfirm = { ask: ask };
})(window);
