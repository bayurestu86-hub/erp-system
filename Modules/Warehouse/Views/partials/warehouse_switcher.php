<?php
/**
 * Dropdown "Ganti Gudang" bersama untuk halaman Stok Kimia dan Stok Formulasi.
 * Item berupa tautan biasa, jadi berpindah gudang lewat navigasi parsial (tanpa muat ulang penuh).
 *
 * Data:
 *   $warehouses  array  daftar gudang yang bisa dipilih (id, code, name, status)
 *   $currentId   int    id gudang yang sedang dibuka (0 bila belum ada)
 *   $urlPattern  string URL tujuan, mengandung __ID__ sebagai pengganti id gudang
 *   $footerUrl   string (opsional) tautan tambahan di bawah daftar
 *   $footerLabel string (opsional) teks tautan tambahan
 */
$footerUrl   = $footerUrl ?? '';
$footerLabel = $footerLabel ?? '';
?>
<div class="dropdown">
    <button class="btn btn-falcon-default btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="fas fa-warehouse me-1" aria-hidden="true"></span>Ganti Gudang
    </button>
    <div class="dropdown-menu dropdown-menu-end py-2">
        <?php foreach ($warehouses as $option): ?>
            <?php $isCurrent = (int) $option['id'] === (int) $currentId; ?>
            <a class="dropdown-item d-flex align-items-center gap-2<?= $isCurrent ? ' fw-semi-bold' : '' ?>"
               href="<?= esc(str_replace('__ID__', (string) (int) $option['id'], $urlPattern), 'attr') ?>"
               <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                <span class="badge badge-subtle-primary"><?= esc($option['code']) ?></span>
                <span class="flex-grow-1"><?= esc($option['name']) ?></span>
                <?php if ($option['status'] !== 'active'): ?><span class="badge badge-subtle-secondary">Nonaktif</span><?php endif; ?>
                <?php if ($isCurrent): ?><span class="fas fa-check text-primary" aria-hidden="true"></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
        <?php if ($warehouses === []): ?>
            <span class="dropdown-item-text fs-10 text-600">Belum ada gudang yang dapat dipilih.</span>
        <?php endif; ?>
        <?php if ($footerUrl !== ''): ?>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="<?= esc($footerUrl, 'attr') ?>">
                <span class="fas fa-cog me-2" aria-hidden="true"></span><?= esc($footerLabel) ?>
            </a>
        <?php endif; ?>
    </div>
</div>
