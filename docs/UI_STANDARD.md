# Standar UI & Menu — ERP System

Dasar tampilan: template **Falcon** (Bootstrap 5.3) yang sudah ada di `public/falcon`.
Semua halaman memakai layout `falcon_main.php`. Bahasa antarmuka: Bahasa Indonesia.

## 1. Struktur menu

- Menu dibaca dari `Modules/<Nama>/module.php`. Setiap modul punya `title`, `icon`, `order`, dan `enabled`.
- Maksimal dua tingkat di bawah modul: **Modul → Grup → Halaman**. Grup tanpa `url` hanya berfungsi sebagai pengelompok.
- `order` harus unik antar modul. Kisaran: SDM 20, Produksi 30, Gudang 40, Akuntansi 50, Inventori 60, Pengguna 900.
- Modul yang belum punya fitur diberi `'enabled' => false` agar tidak tampil di sidebar. Route-nya boleh tetap ada.
- Item yang sedang disiapkan diberi `'soon' => true`. Item ini tampil nonaktif dengan label **Segera**, tidak bisa diklik.
- Urutan halaman di dalam grup: Ringkasan → Stok/transaksi → Master → Formulasi/konfigurasi.
- Nama item menu sama dengan judul halaman. Gunakan kata benda: *Stok Kimia*, *Master Gudang*, bukan *Gudang Kimia*.
- Route lama yang sudah tidak dipakai menu cukup dialihkan (`redirect`), jangan dibiarkan sebagai halaman terpisah.

## 2. Struktur halaman

Urutan wajib dari atas ke bawah:

1. **Header halaman** — kartu dengan judul `h4` dan keterangan `fs-10 text-600`. Tombol aksi utama di kanan.
   Gudang, periode, dan kode ditampilkan sebagai `badge-subtle-primary` di keterangan.
2. **Pemberitahuan** — `alert-success` / `alert-danger` untuk flash, `alert-warning` untuk kondisi yang menghalangi pencatatan.
3. **Toolbar** — pilihan tanggal atau periode, dalam kartu `py-3`.
4. **Kartu KPI** — `row row-cols-2 row-cols-xl-5 g-3`. Lihat bagian 4.
5. **Konten utama** — tabel atau tab. Jika halaman punya lebih dari satu tabel, pakai tab (`card-header-tabs`).

Hal yang tidak boleh:
- Form input panjang yang selalu terbuka di atas tabel. Gunakan modal.
- Tombol aksi yang tidak punya route. Ganti dengan badge **Segera hadir** atau sembunyikan.
- Catatan pengembang di halaman pengguna.

## 3. Komponen

| Kebutuhan | Komponen |
|---|---|
| Kartu konten | `card` › `card-header bg-body-tertiary` › `card-body` |
| Tab | `nav nav-tabs card-header-tabs` di `card-header bg-body-tertiary pb-0` |
| Tombol utama | `btn btn-falcon-primary btn-sm` (satu per halaman) |
| Tombol sekunder | `btn btn-falcon-default btn-sm` |
| Tombol hapus | `btn btn-falcon-danger btn-sm`, selalu lewat `data-confirm` |
| Tombol ikon | `btn btn-falcon-default btn-sm` + `aria-label` dan `title` |
| Status | `badge badge-subtle-success` (aktif), `badge-subtle-secondary` (nonaktif / tidak dilacak), `badge-subtle-warning` (perhatian), `badge-subtle-danger` (gagal) |
| Ikon KPI | `icon-item icon-item-lg bg-<tone>-subtle text-<tone>` dengan `fas` di dalamnya |
| Pemilih gudang | Partial `Views/partials/warehouse_switcher.php` (tanpa muat ulang halaman) |
| Form | `modal-lg`, label di atas input, bantuan di bawah input |
| Filter tabel | `row g-2 align-items-end`, setiap kolom `col-6 col-md-*`, label `fs-11 mb-1` |
| Tabel | `table table-sm table-striped fs-10 w-100 text-nowrap`, header satu baris, `thead class="bg-200"` |
| Kosong | `erp-empty-state`: ikon + teks + satu tombol aksi bila ada |

Warna nada yang dipakai: `primary` (jumlah/umum), `info` (saldo awal), `success` (masuk), `danger` (keluar), `warning` (saldo akhir / perhatian), `secondary` (nonaktif).

## 4. Kartu KPI

- Satu baris, maksimal lima kartu.
- Label `fs-11 text-600 text-uppercase`, nilai `fs-4 fw-bold`, satuan `fs-10 fw-normal text-600`.
- Angka arus: masuk `text-success` dengan awalan `+`, keluar `text-danger` dengan awalan `-`.

## 5. Angka, tanggal, satuan

- Desimal: koma. Ribuan: titik. Contoh: `1.250,500`. Nol di belakang dihapus untuk stok (`100,5`), tetapi tidak untuk nilai uang.
- Satuan selalu tertulis: `KG`, `kg`, `versi`, `bahan`. Di tabel, satuan cukup di header kolom.
- Tanggal tampil `dd/mm/yyyy` (`d/m/Y`). Input tanggal memakai `type="date"`.
- Kolom angka rata kanan (`text-end`) dan memakai kelas `erp-num` (angka sejajar).

## 6. Interaksi

- **Konfirmasi hapus / kosongkan:** `data-confirm="..."` pada form, atau `ERPConfirm.ask({...})`. Jangan pakai `confirm()` bawaan browser.
- **Notifikasi:** `ERPToast.success()` / `ERPToast.error()` untuk hasil AJAX. Flash message untuk hasil submit form.
- **Gagal memuat tabel:** ditangani `erp-datatables.js` (toast otomatis).
- **Pilih gudang / periode / tanggal:** tidak memuat ulang halaman. Gunakan AJAX (`summary`, `datatable`) dan `ajax.reload()`.
- **Form gagal:** tampilkan pesan di atas form, isi ulang nilai yang dimasukkan, dan buka lagi modalnya.
- **Mode hanya-baca:** periode tertutup, gudang nonaktif, atau gudang belum ditetapkan — tombol aksi disembunyikan dan alasannya ditampilkan di alert.

## 7. Aksesibilitas

- Setiap input punya `<label>` atau `aria-label`.
- Tombol ikon wajib `aria-label`.
- Tab dan modal memakai atribut Bootstrap (`role`, `aria-controls`, `aria-selected`).

## 8. Checklist sebelum merge halaman baru

- [ ] Menu sudah ada di `module.php` dengan `order` unik, atau `soon` jika belum siap.
- [ ] Semua tombol punya route yang berfungsi.
- [ ] Tidak ada `style="..."` baru; gunakan kelas `erp.css` atau kelas Falcon.
- [ ] Tidak ada `confirm()` / `alert()` bawaan.
- [ ] Tidak ada catatan pengembang di tampilan.
- [ ] Halaman diuji render (HTTP 200) dan tidak ada error di log.

## 9. Pengecualian

- Lebar progress bar pada halaman import (`style="width:..."`) dikendalikan JavaScript saat unggah berjalan. Ini satu-satunya inline style yang diizinkan.
- Halaman placeholder modul yang belum siap memakai page shell yang sama, tanpa catatan pengembang.
