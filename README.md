# ERP System

ERP berbasis **CodeIgniter 4.7**, PHP 8.2+, dan MySQL/MariaDB. Aplikasi menggunakan modul ERP di direktori `Modules/` dengan namespace `Modules\\<NamaModul>`.

> **Status:** aplikasi aktif dikembangkan. Dokumentasi ini menjelaskan struktur dan setup dasar; selalu periksa migration serta konfigurasi deployment sebelum menjalankan pada database produksi.

## Modul saat ini

| Modul | Area |
|---|---|
| Accounting | Periode akuntansi dan fitur akuntansi |
| ChemicalMaster | Master data kimia |
| HRM | Sumber daya manusia |
| Inventory | Persediaan |
| Production | Produksi |
| User | Pengguna dan hak akses |
| Warehouse | Gudang kimia, gudang formulasi, transaksi stok, dan formulasi dyeing/finishing |

Setiap modul dapat memiliki `Config/Routes.php`, `Controllers/`, `Models/`, `Views/`, dan `Database/Migrations/`. Autoload namespace modul dilakukan dari `app/Config/Autoload.php`; discovery CodeIgniter diatur melalui `app/Config/Modules.php`.

## Persyaratan

- PHP 8.2 atau lebih baru dengan ekstensi yang diperlukan CodeIgniter dan PhpSpreadsheet.
- Composer 2.
- MySQL atau MariaDB yang kompatibel dengan konfigurasi aplikasi.
- Node.js hanya jika menjalankan proses asset yang didefinisikan proyek.

## Setup lokal

1. Clone repository dan install dependency:

   ```bash
   git clone https://github.com/bayurestu86-hub/erp-system.git
   cd erp-system
   composer install
   ```

2. Salin template environment lalu sesuaikan konfigurasi lokal:

   ```bash
   cp .env.example .env
   ```

   Di Windows, salin `.env.example` menjadi `.env` melalui File Explorer atau PowerShell. Isi hostname, nama database, username, password, base URL, dan encryption key sesuai mesin lokal. **Jangan commit file `.env` atau kredensial.**

3. Buat database kosong dengan charset `utf8mb4`, lalu periksa status migration:

   ```bash
   php spark migrate:status
   ```

4. Jalankan migration setelah memastikan target database benar:

   ```bash
   php spark migrate
   ```

   Periksa migration modul yang tersedia dan instruksi modul terkait sebelum menjalankan di lingkungan yang sudah berisi data.

5. (Opsional) Bootstrap administrator pertama. Isi variabel `ERP_BOOTSTRAP_ADMIN_USERNAME`, `ERP_BOOTSTRAP_ADMIN_EMAIL`, dan `ERP_BOOTSTRAP_ADMIN_PASSWORD` di `.env` dengan kredensial unik (password minimal 12 karakter), lalu jalankan:

   ```bash
   php spark db:seed AdminSeeder
   ```

   Seeder tidak membuat akun dengan password bawaan dan tidak menimpa akun yang sudah ada. Hapus nilai bootstrap dari environment setelah akun administrator dibuat.

6. Jalankan server pengembangan:

   ```bash
   php spark serve
   ```

7. Buka URL lokal yang ditampilkan oleh Spark.

## Database dan data awal

- Gunakan database terpisah untuk development, testing, dan production.
- Backup database sebelum migration, import, atau perubahan skema.
- Seeder admin hanya untuk bootstrap lokal. Jangan mengandalkan kredensial default; ganti seluruh akun bootstrap sebelum aplikasi dipakai.
- Jangan menjalankan `migrate:refresh` atau `migrate:rollback` pada database produksi tanpa rencana pemulihan yang telah diuji.

## Pengujian

Jalankan unit test:

```bash
vendor/bin/phpunit -c phpunit.dist.xml
```

Validasi metadata Composer:

```bash
composer validate --no-check-publish
```

Test yang membutuhkan database harus menggunakan database test khusus dan tidak boleh menunjuk ke database produksi.

## Prinsip pengembangan

- Pertahankan pemisahan modul dan namespace yang sudah digunakan.
- Controller menangani HTTP; aturan bisnis ditempatkan pada service/domain layer; query dan persistensi berada di model/repository.
- Validasi input dilakukan di server. Jangan mengandalkan validasi JavaScript.
- Perubahan stok harus atomik, konsisten, dapat diaudit, dan mencegah saldo negatif.
- Periode akuntansi, satuan, lot, referensi transaksi, dan histori tidak boleh dilewati dalam proses penulisan transaksi.
- Perubahan skema harus melalui migration; hindari perubahan manual yang tidak terdokumentasi.
- Gunakan transaksi database untuk operasi multi-tabel dan locking saat mencegah race condition saldo.
- Jangan mengubah endpoint, skema, atau perilaku transaksi yang sudah digunakan tanpa migration/compatibility plan dan regression test.

## Keamanan dan deployment

- `.env`, file upload, log, cache, session, dependency vendor, dan node_modules tidak boleh dipublikasikan sebagai source code.
- Gunakan HTTPS, environment production, encryption key acak, cookie/session yang aman, serta database user dengan hak minimum.
- Aktifkan dan uji security headers, CSRF, validasi upload, pembatasan akses berbasis role, dan audit trail.
- Tinjau semua endpoint AJAX yang dikecualikan dari CSRF; pengecualian hanya boleh untuk endpoint yang memang aman dan memiliki mitigasi yang tepat.
- Rotasi kredensial yang pernah masuk repository. Menghapus file dari branch terbaru tidak menghapus salinan pada histori Git.
- Jangan tampilkan secret, password, token, atau isi file environment pada issue, log, dokumentasi, maupun screenshot.

## Dokumentasi proyek

Dokumentasi enhancement modul berada di file Markdown pada root repository dan `Modules/README.md`. Perbarui dokumentasi ketika perilaku transaksi, schema, route, atau proses deployment berubah.

## Lisensi

MIT. Lihat [LICENSE](LICENSE).
