# Modules

Setiap folder di sini adalah satu **modul ERP** (namespace `Modules\<Nama>`).
Folder otomatis terdaftar (lihat `app/Config/Autoload.php`), route-nya ditemukan
otomatis, dan menunya muncul di sidebar. Folder berawalan `_` diabaikan.

## Membuat modul baru

    php spark make:module Accounting --title "Accounting" --icon "fas fa-calculator" --order 50

## Struktur

    Modules/<Nama>/
      module.php              manifest: judul, ikon, grup, urutan, role, menu/submenu
      Config/Routes.php       route modul (ditemukan otomatis)
      Controllers/            extends App\Controllers\BaseController
      Models/
      Views/                  mulai dengan <?= $this->extend($pageLayout) ?>
      Database/Migrations/    migrasi modul (spark migrate -all)

## Aturan penulisan halaman

- Controller memakai `return $this->render('Modules\<Nama>\Views\index', $data);`
  (bukan `view()`), supaya navigasi parsial berfungsi.
- View: `<?= $this->extend($pageLayout) ?>`, isi di `section('content')`,
  JavaScript halaman di `section('scripts')`.
- Link/form di dalam halaman otomatis dimuat parsial. Untuk download file atau
  link yang harus memuat penuh, tambahkan atribut `data-full`.
- Batasi role di route: `['filter' => 'auth:admin,manager']`.

## Konteks periode akuntansi

`App\Libraries\AccountingPeriodContext` menyediakan konteks periode global.
Pilihan pengguna disimpan dalam session; tanpa pilihan, konteks memakai periode
berstatus `open` yang mencakup tanggal hari ini. Jika tidak ada periode aktif,
mode konteks menjadi `none` dan query tidak mengembalikan transaksi secara
tidak sengaja. Pengguna juga dapat memilih semua periode atau periode lain
untuk kebutuhan baca/laporan.

Terapkan konteks ke query transaksi:

```php
$context = new \App\Libraries\AccountingPeriodContext();
$builder = $context->applyTo($model->builder());
```

Setiap transaksi perlu menyimpan `period_id`. Sebelum menulis transaksi, panggil
`requireWritablePeriod($transactionDate)`; metode ini menolak mode semua/tanpa
periode, periode selain `open`, dan tanggal di luar rentang periode terpilih.
Relasi `period_id` serta pemeriksaan ini harus digunakan di setiap endpoint
penulisan transaksi.

## Gudang Kimia

Master kimia merupakan bagian dari modul `Warehouse` dan tersedia di
`/warehouse/chemicals`. Data mencakup part number unik, nama dagang, tag penggunaan
untuk proses tekstil, dan supplier. Supplier disarankan dari nilai unik yang
sudah tersimpan, tetapi pengguna tetap dapat mengetik nama baru. Harga, saldo
stok, lot, atau tanggal kedaluwarsa belum dicatat; fitur tersebut termasuk
pengembangan pembelian dan pergerakan stok.

Admin dapat mengimpor master kimia dari XLS, XLSX, atau CSV melalui tombol
Import di halaman tersebut. Wizard Falcon menyediakan pemilihan sheet, preview,
pemetaan kolom, pencarian, dan pilihan baris. Progress unggah menunjukkan byte
yang terkirim; validasi sheet memakai indikator proses, sedangkan progress import
diperbarui berdasarkan batch baris yang selesai diproses server. Part No. yang
telah tersimpan atau berulang pada file ditandai dan dilewati saat penyimpanan.
Part No. dapat mengandung spasi dan supplier boleh dikosongkan. Preview mendukung
pengurutan kolom, badge tag penggunaan dengan warna konsisten sesuai nilainya,
serta pilihan menampilkan semua baris tanpa paginasi. Nilai yang diedit inline
dikirim ke server dan divalidasi ulang saat import. Part No. mendukung karakter
`+`, `-`, `_`, dan `@`.
Tombol hapus duplikat hanya mengeluarkan baris duplikat dari pilihan import,
bukan menghapus data master yang sudah tersimpan. File kerja disimpan sementara
di `writable/uploads/chemical-imports` dan dibersihkan setelah proses selesai atau
preview dibatalkan.
Daftar master kimia, periode akuntansi, dan pengguna menggunakan DataTables
server-side dengan pencarian, pengurutan, paginasi, nomor urut dinamis, serta
tombol aksi ikon outline Falcon. Page size menyediakan pilihan Semua, dan
header tabel menggunakan ekstensi FixedHeader DataTables saat halaman digulir.

Master gudang kimia tersedia di `/warehouse/chemical-warehouses` dan mendukung
banyak lokasi. Setiap gudang memiliki kode unik, nama, lokasi, keterangan, serta
status aktif/nonaktif. Saldo per bahan kimia menampilkan Available, allocated,
On Hand (Available + allocated), dan total stok masuk pada periode tersebut.
Form saldo awal gudang mencatat Available saja. Stok awal formulasi/Allocated
dicatat terpisah dari form tersebut; On Hand merupakan Available ditambah
Allocated. Saldo Available dan allocated yang masih terbuka dibawa ke periode
berikutnya. Ringkasan total saldo ditampilkan dalam KG menggunakan faktor
konversi global per satuan di menu Converter KG; setiap satuan
memakai faktor yang sama untuk semua bahan kimia. Satuan yang belum
dikonfigurasi menggunakan faktor 1 KG per satuan.
Saldo awal juga dapat diimpor dari tombol **Import Saldo** pada halaman
stok gudang. Wizard Falcon menerima XLS, XLSX, atau CSV hingga 5 MB, 5.000
baris data, dan 40 kolom dengan progres unggah byte, validasi sheet dengan
indikator proses, langkah pemetaan kolom dan preview (pencarian, pengurutan,
paginasi termasuk pilihan Semua, pemilihan baris, edit nilai preview inline,
serta hapus duplikat dari pilihan), serta langkah import bertahap per batch
(100 baris) yang melaporkan progres server dan memvalidasi ulang nilai edit
inline di server. Pengguna dapat mengatur baris header dan baris pertama data;
kolom yang dikenali otomatis disarankan dari header.
Pemetaan mencakup Part No. atau Nama Kimia, jumlah Available, dan satuan.
Nama Kimia dicocokkan tepat tanpa membedakan kapitalisasi; nama yang digunakan
oleh lebih dari satu bahan dianggap tidak dikenal. Jika Part No. dan Nama Kimia
sama-sama dipetakan, keduanya harus merujuk bahan yang sama. Baris dengan bahan
kimia yang tidak dikenal, data tidak valid, saldo yang sudah tercatat, atau
konflik transaksi/alokasi dilewati; hasil import menampilkan jumlah tiap baris
yang berhasil maupun dilewati. File kerja sementara disimpan di
`writable/uploads/chemical-opening-imports/<warehouse_id>` dan dibersihkan
setelah import selesai atau preview dibatalkan.
Transfer antar gudang mencatat pengurangan dan penerimaan berpasangan dalam
transaksi atomik. Transaksi eksternal membedakan penerimaan/pengeluaran pinjaman
dan sample. Stok masuk dari gudang besar dan pengembaliannya dicatat sebagai
pergerakan masuk/keluar terpisah; gudang besar berada di luar sistem dan
saldonya tidak diperbarui. Tujuan eksternal dan alasan adjustment dapat dipilih
dari opsi tersedia atau diisi dengan nilai baru. Alokasi manual wajib memiliki referensi resep/dokumen; pengembalian
allocated hanya dapat dilakukan sampai jumlah yang masih dialokasikan pada
referensi tersebut dan memindahkan saldo kembali ke Available tanpa mengubah
On Hand. Satu pencatatan transaksi stok dapat memuat hingga 100 jenis kimia
dengan jenis transaksi, tanggal, referensi, dan catatan yang sama; seluruh
baris disimpan atomik sebagai satu batch. Adjustment naik/turun hanya mengubah Available. Integrasi otomatis
gudang utama dan pemakaian resep ke produksi belum termasuk.

Setiap transaksi memiliki satuan, referensi, catatan, waktu, dan pengguna yang
mencatat serta terikat ke periode akuntansi terpilih. Saldo awal dicatat per
bahan kimia untuk periode pertama; saldo awal setiap periode berikutnya dibawa
otomatis dari saldo akhir periode sebelumnya, termasuk allocated yang masih
terbuka. Saldo awal periode pertama dapat diperbaiki sebelum transaksi periode
tersebut dicatat. Saldo tidak boleh negatif dan Available tidak
boleh kurang dari nol; satuan untuk kombinasi bahan kimia/gudang harus konsisten.
Saldo gudang lama
yang belum memiliki periode digunakan sebagai saldo awal periode paling awal saat
data periode gudang pertama kali dibuka; transaksi lama tetap tersimpan tanpa
periode dan tidak dimasukkan ulang ke saldo periode. Saldo awal akan diteruskan ke
periode-periode berikutnya yang sudah disiapkan, selama belum ada transaksi stok
pada periode tersebut. Periode yang sudah memiliki pencatatan saldo tidak dapat
dihapus atau diubah tanggalnya. Gudang dan bahan kimia yang sudah memiliki stok
atau riwayat transaksi juga tidak dapat dihapus; nonaktifkan gudang agar tetap
menjaga histori.
Field angka dapat memakai komponen kalkulator bersama dengan atribut
`data-calculator`; tombol pemicu opsional memakai
`data-calculator-trigger="#id-input"`. Nilai ditampilkan dengan pemisah ribuan
dan dua angka desimal. Secara default nilai dikirim sebagai angka desimal
standar; field yang memakai `data-calculator-locale-format="true"` dikirim
dengan format Indonesia agar pemisah ribuan tidak tertukar dengan desimal.

Master formulasi finishing tersedia di `/warehouse/finishing-formulations` dan
terpisah dari formulasi dyeing. Header menyimpan Group Name, Process Name,
Segment, dan Note. Detail menyimpan Part No, status, tag, dokumen, Last Used,
nomor versi, dan resep bahan kimia beserta dosis/satuannya. Part No unik dan
Group Name dapat digunakan ulang. Setiap detail baru otomatis dimulai dari
versi 1; penyuntingan membuat baris versi baru tanpa menimpa versi sebelumnya,
dan resep selalu terhubung ke versi detailnya. Group Name, Process Name,
Segment, dan Tag memakai pilihan Select2 yang dapat menerima nilai baru.
Process Name juga menyediakan metode lama seperti Coating, Dipping, SG, SRT,
RF, dan Spray. Tabel memiliki tampilan terpisah untuk data header dan seluruh
versi detail; header menampilkan Part No aktif secara utuh, sedangkan badge
Segment dan Tag membedakan nilai pada tabel versi. Detail bahan dan total dosis
per satuan tersedia melalui modal. Last Used akan terisi ketika integrasi
pemakaian tersedia.
Pengelolaan ini adalah master mandiri, belum terintegrasi dengan transaksi
produksi atau stok.
Tabel aktif menggunakan `finishing_formulation_headers`,
`finishing_formulation_details`, dan `finishing_formulation_items`.
Stok formulasi jadi tersedia terpisah di `/warehouse/formulation-stocks`.
Saldo disimpan per gudang kimia, periode akuntansi, dan versi detail formulasi
yang tepat, dengan satuan tetap KG. Penerimaan hasil formulasi tidak mengurangi
stok bahan kimia; pengeluaran, saldo awal, dan adjustment dicatat sebagai
pergerakan stok tersendiri. Saldo penutupan periode dibawa sebagai saldo awal
periode berikutnya.

## Akuntansi

Modul `Accounting` mengelola periode akuntansi di `/accounting/periods`.
`App\Libraries\AccountingPeriodContext` menggunakan model periode modul ini.
Pilihan periode disimpan per pengguna; tanpa pilihan, konteks otomatis memakai
periode berstatus `open`. Jika periode pilihan yang sebelumnya terbuka ditutup,
konteks otomatis beralih ke periode terbuka terbaru. Periode tertutup tetap dapat
dipilih secara manual untuk melihat data historis.

Migrasi tabel `chemicals` sudah diterapkan ketika modul tersebut masih bernama
`ChemicalMaster`. File migrasi historis tetap berada di folder asal agar
namespace/version yang tersimpan di tabel migrasi CodeIgniter tidak berubah.
