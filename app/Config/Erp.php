<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Pengaturan aplikasi ERP (branding, navigasi parsial, lock screen).
 *
 * Semua nilai bisa di-override lewat file .env, contoh:
 *     erp.lockTimeout = 600
 *     erp.appName     = 'Regency ERP'
 */
class Erp extends BaseConfig
{
    /** Nama aplikasi (judul halaman, brand sidebar, halaman auth). */
    public string $appName = 'ERP System';

    /** Teks singkat di panel kiri halaman login/register/lock. */
    public string $appTagline = 'Kelola seluruh proses bisnis perusahaan Anda dalam satu platform terintegrasi.';

    /** Logo, relatif terhadap folder public/. */
    public string $logo = 'assets/img/logo-regency.png';

    /**
     * Navigasi parsial: pindah halaman hanya me-render area konten
     * (sidebar, topbar, CSS dan JS tidak dimuat ulang). false = full page load biasa.
     */
    public bool $partialNavigation = true;

    /**
     * Izinkan pendaftaran mandiri lewat halaman Register? Default false:
     * akun dibuat oleh admin di menu Pengguna. Aktifkan dengan  erp.allowRegistration = true
     */
    public bool $allowRegistration = false;

    /** Detik tanpa aktivitas sebelum layar dikunci otomatis. 0 = auto lock nonaktif. */
    public int $lockTimeout = 300;

    /** Detik peringatan (hitung mundur) sebelum layar benar-benar dikunci. */
    public int $lockWarning = 30;

    /**
     * Toleransi tambahan (detik) untuk pengecekan idle di sisi server.
     * Server menjadi "jaring pengaman" jika JavaScript di browser tidak berjalan.
     */
    public int $lockGrace = 90;

    /** Jumlah salah password di lock screen sebelum user otomatis di-logout. */
    public int $unlockMaxAttempts = 5;
}
