/*
 * Penyempurnaan global DataTables (errMode 'none' diset di erp-nav.js):
 *  - toast saat data gagal dimuat (sebelumnya tabel diam-diam kosong),
 *  - status kosong dengan ikon: "belum ada data" vs "tidak ada yang cocok".
 * Memakai event delegasi di document, jadi berlaku untuk semua tabel, termasuk
 * yang dibuat setelah navigasi parsial.
 */
(function () {
  'use strict';
  if (!window.jQuery) { return; }
  var $ = window.jQuery;
  var lastToast = 0;

  // Matikan processing indicator bawaan DataTables secara global.
  // Loading ditampilkan oleh progress bar ERP melalui event Ajax di bawah.
  if ($.fn.dataTable) {
    $.extend(true, $.fn.dataTable.defaults, {
      processing: false,
      lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']]
    });
  }

  // Samakan label page size pada seluruh tabel, termasuk konfigurasi lokal.
  $(document).on('preInit.dt', function (e, settings) {
    var menu = settings && settings.aLengthMenu;
    if (!Array.isArray(menu) || !Array.isArray(menu[1])) { return; }
    menu[1] = menu[1].map(function (label, index) {
      var value = Array.isArray(menu[0]) ? menu[0][index] : null;
      return value === -1 || String(label).trim().toLowerCase() === 'all' ? 'Semua' : label;
    });
  });

  function setTableLoading(settings, loading) {
    var table = settings && settings.nTable;
    if (!table) { return; }
    var wrapper = table.closest('.dataTables_wrapper, .dt-container');
    if (!wrapper) { return; }
    wrapper.classList.toggle('erp-dt-loading', !!loading);
    if (loading) {
      wrapper.setAttribute('aria-busy', 'true');
    } else {
      wrapper.removeAttribute('aria-busy');
    }
  }

  // Progress bar milik ERP, terpisah dari fitur processing DataTables.
  $(document).on('preXhr.dt', function (e, settings) {
    setTableLoading(settings, true);
  });
  $(document).on('xhr.dt draw.dt error.dt dt-error.dt', function (e, settings) {
    setTableLoading(settings, false);
  });

  // DataTables 2.x memakai "dt-error"; "error.dt" untuk versi 1.x.
  $(document).on('dt-error.dt error.dt', function (e, settings) {
    var xhr = settings && settings.jqXHR;
    // Sesi habis / terkunci ditangani redirect di erp-nav.js, jangan tampilkan toast.
    if (xhr && (xhr.status === 401 || xhr.status === 423 || (xhr.getResponseHeader && xhr.getResponseHeader('X-Redirect')))) { return; }
    var now = Date.now();
    if (now - lastToast < 4000) { return; }   // satu toast per beberapa detik
    lastToast = now;
    if (window.ERPToast) {
      window.ERPToast.error('Data tabel gagal dimuat. Coba muat ulang halaman.');
    }
  });

  $(document).on('draw.dt', function (e, settings) {
    var table = settings && settings.nTable;
    if (!table) { return; }
    var cells = table.querySelectorAll('td.dt-empty, td.dataTables_empty');
    if (!cells.length) { return; }

    var filtered = false;
    try {
      var info = new $.fn.dataTable.Api(settings).page.info();
      filtered = info.recordsTotal > 0 && info.recordsDisplay === 0;
    } catch (err) { /* abaikan */ }

    Array.prototype.forEach.call(cells, function (td) {
      if (td.querySelector('.erp-empty-state')) { return; }
      var box = document.createElement('div');
      box.className = 'erp-empty-state';
      var icon = document.createElement('span');
      icon.className = 'fas ' + (filtered ? 'fa-search' : 'fa-inbox');
      icon.setAttribute('aria-hidden', 'true');
      var text = document.createElement('div');
      while (td.firstChild) { text.appendChild(td.firstChild); }   // pertahankan teks/HTML bawaan
      box.appendChild(icon);
      box.appendChild(text);
      td.appendChild(box);
    });
  });
})();
