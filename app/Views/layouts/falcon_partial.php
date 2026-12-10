<?php
/**
 * Layout parsial: HANYA isi #page-content (flash + konten + script halaman).
 * Tanpa <html>, sidebar, topbar, atau footer.
 */
?>
<?= $this->include('layouts/falcon_flash') ?>
<?= $this->renderSection('content') ?>
<?= $this->renderSection('scripts') ?>
