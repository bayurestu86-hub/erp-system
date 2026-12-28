# Fitur Visibilitas Gudang untuk Formulasi (Finishing & Dyeing)

**Tanggal**: 2026-12-16  
**Versi**: 1.0  
**Status**: ✅ Implementasi Lengkap

---

## 📋 Deskripsi Fitur

Fitur ini memungkinkan administrator untuk mengatur gudang mana saja yang dapat menampilkan formulasi (Finishing & Dyeing) di halaman **Stok Formulasi**. Pengaturan dilakukan **sekali untuk semua formulasi** di setiap tipe (tidak per formulasi individual).

---

## 🎯 Tujuan

1. **Kontrol Visibilitas**: Batasi formulasi hanya tampil di gudang tertentu
2. **Setting Global**: Satu kali setting berlaku untuk semua formulasi dalam tipe yang sama
3. **Fleksibilitas**: Jika tidak ada setting, formulasi tampil di semua gudang
4. **Konsistensi**: Implementasi sama untuk Finishing dan Dyeing

---

## 🗄️ Database

### Tabel: `formulation_type_warehouse_settings`

```sql
CREATE TABLE formulation_type_warehouse_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    formulation_type VARCHAR(50) COMMENT 'Tipe formulasi: finishing, dyeing, dll',
    warehouse_id INT UNSIGNED,
    created_at DATETIME NULL,
    UNIQUE KEY ft_warehouse_settings_unique (formulation_type, warehouse_id),
    FOREIGN KEY (warehouse_id) REFERENCES chemical_warehouses(id) ON DELETE CASCADE
);
```

**Columns**:
- `id`: Primary key
- `formulation_type`: Tipe formulasi (`finishing`, `dyeing`, dll)
- `warehouse_id`: ID gudang yang dapat menampilkan formulasi
- `created_at`: Timestamp pembuatan

**Contoh Data**:
```sql
-- Finishing hanya tampil di Gudang 1 dan 3
INSERT INTO formulation_type_warehouse_settings VALUES
(1, 'finishing', 1, '2026-12-16 08:00:00'),
(2, 'finishing', 3, '2026-12-16 08:00:00');

-- Dyeing hanya tampil di Gudang 2
INSERT INTO formulation_type_warehouse_settings VALUES
(3, 'dyeing', 2, '2026-12-16 08:00:00');
```

---

## 📂 File yang Dibuat/Diubah

### 1. **Migration**
- `app/Database/Migrations/2026-12-16-075040_CreateFormulationTypeWarehouseSettings.php`

### 2. **Model**
- `Modules/Warehouse/Models/FormulationTypeWarehouseSettingsModel.php`

### 3. **Controllers**
- `Modules/Warehouse/Controllers/FinishingFormulations.php`
  - Method `index()`: Load warehouses & settings
  - Method `warehouseSettings()`: Save settings
- `Modules/Warehouse/Controllers/DyeingFormulations.php` (NEW)
  - Method `index()`: Load warehouses & settings
  - Method `warehouseSettings()`: Save settings
- `Modules/Warehouse/Controllers/FinishingFormulationStocks.php`
  - Method `index()`: Filter formulations based on settings

### 4. **Views**
- `Modules/Warehouse/Views/finishing_formulations.php`
  - Tambah tombol "Atur Gudang"
  - Tambah modal untuk setting visibility
- `Modules/Warehouse/Views/dyeing_formulations.php`
  - Tambah tombol "Atur Gudang"
  - Tambah modal untuk setting visibility
- `Modules/Warehouse/Views/finishing_formulation_form.php`
  - Hapus per-formulasi warehouse visibility fields

### 5. **Routes**
- `Modules/Warehouse/Config/Routes.php`
  - `POST /warehouse/finishing-formulations/warehouse-settings`
  - `POST /warehouse/dyeing-formulations/warehouse-settings`

---

## 🚀 Cara Penggunaan

### A. Setting Visibilitas Gudang (Admin)

#### **Master Formulasi Finishing**
1. Buka: `/warehouse/finishing-formulations`
2. Klik tombol **"Atur Gudang"**
3. Modal akan muncul dengan daftar semua gudang aktif
4. **Centang** gudang yang boleh menampilkan formulasi finishing
5. Klik **"Simpan"**

#### **Master Formulasi Dyeing**
1. Buka: `/warehouse/dyeing-formulations`
2. Klik tombol **"Atur Gudang"**
3. Modal akan muncul dengan daftar semua gudang aktif
4. **Centang** gudang yang boleh menampilkan formulasi dyeing
5. Klik **"Simpan"**

**Catatan**: 
- Jika tidak ada gudang yang dicentang = formulasi tampil di **SEMUA gudang**
- Jika ada gudang yang dicentang = formulasi hanya tampil di gudang tersebut

---

### B. Melihat Hasil di Stok Formulasi

1. Buka: `/warehouse/formulation-stocks`
2. Pilih gudang dari dropdown
3. Formulasi yang tampil akan otomatis terfilter berdasarkan setting

**Contoh Skenario**:

**Skenario 1: Tidak Ada Setting**
```
Setting: Tidak ada gudang yang dipilih untuk Finishing
Hasil: 
- Gudang A → Semua formulasi finishing tampil ✅
- Gudang B → Semua formulasi finishing tampil ✅
- Gudang C → Semua formulasi finishing tampil ✅
```

**Skenario 2: Ada Setting Spesifik**
```
Setting: Finishing hanya untuk Gudang A dan B
Hasil:
- Gudang A → Formulasi finishing tampil ✅
- Gudang B → Formulasi finishing tampil ✅
- Gudang C → Formulasi finishing TIDAK tampil ❌
```

**Skenario 3: Mixed Settings**
```
Setting Finishing: Gudang A, B
Setting Dyeing: Gudang C

Hasil di Gudang A:
- Formulasi Finishing: Tampil ✅
- Formulasi Dyeing: Tidak Tampil ❌

Hasil di Gudang C:
- Formulasi Finishing: Tidak Tampil ❌
- Formulasi Dyeing: Tampil ✅
```

---

## 🔄 Alur Kerja (Flow)

### 1. **Setting Warehouse Visibility**
```
User → Klik "Atur Gudang" 
     → Modal terbuka dengan checkbox gudang
     → Centang gudang yang diinginkan
     → Klik "Simpan"
     → POST ke /warehouse/{type}-formulations/warehouse-settings
     → Controller validasi & simpan ke database
     → Redirect dengan success message
```

### 2. **Filter di Stok Formulasi**
```
User → Pilih gudang di halaman Stok Formulasi
     → Controller load settings untuk tipe formulasi
     → Query ambil formulations:
        IF settings kosong:
            Tampilkan SEMUA formulasi
        ELSE IF gudang terpilih ADA di settings:
            Tampilkan formulasi
        ELSE:
            TIDAK tampilkan formulasi
     → Render view dengan formulations terfilter
```

---

## 💻 Kode Penting

### Model Method

```php
// Get warehouse IDs for specific formulation type
$settingsModel = new FormulationTypeWarehouseSettingsModel();
$assignedWarehouses = $settingsModel->getWarehouseIdsForType('finishing');
// Returns: [1, 3, 5] atau []

// Set warehouses for specific type
$settingsModel->setWarehousesForType('finishing', [1, 3, 5]);
```

### Controller Logic (Stok Formulasi)

```php
if ($warehouseId > 0) {
    $settingsModel = new FormulationTypeWarehouseSettingsModel();
    $assignedWarehouses = $settingsModel->getWarehouseIdsForType('finishing');
    
    // Jika ada setting, filter berdasarkan gudang yang dipilih
    if (!empty($assignedWarehouses)) {
        // Jika warehouse ini tidak di-assign, jangan tampilkan formulasi
        if (!in_array($warehouseId, $assignedWarehouses, true)) {
            $formulationsQuery->where('1', 0, false); // Return empty result
        }
    }
}
```

---

## 🧪 Testing

### Test Case 1: Default Behavior (No Settings)
```
Given: Tidak ada warehouse settings
When: User membuka stok formulasi gudang manapun
Then: Semua formulasi tampil di semua gudang
```

### Test Case 2: Specific Warehouse Only
```
Given: Finishing di-assign hanya ke Gudang A (ID: 1)
When: User membuka stok formulasi Gudang A
Then: Formulasi finishing tampil
When: User membuka stok formulasi Gudang B
Then: Formulasi finishing TIDAK tampil
```

### Test Case 3: Multiple Warehouses
```
Given: Finishing di-assign ke Gudang A dan B
When: User membuka stok formulasi Gudang A atau B
Then: Formulasi finishing tampil
When: User membuka stok formulasi Gudang C
Then: Formulasi finishing TIDAK tampil
```

### Test Case 4: Clear Settings
```
Given: Finishing ada settings
When: Admin uncheck semua gudang dan simpan
Then: Settings dihapus, formulasi tampil di semua gudang lagi
```

---

## 🔐 Keamanan

1. **Authorization**: Hanya admin yang dapat mengatur visibility (`filter: 'auth:admin'`)
2. **Validation**: Warehouse IDs divalidasi terhadap gudang aktif
3. **CSRF Protection**: Form menggunakan `csrf_field()`
4. **SQL Injection**: Menggunakan query builder CodeIgniter (prepared statements)

---

## 📊 Performa

- **Query Optimization**: Filter dilakukan di level database, bukan aplikasi
- **Caching**: Bisa ditambahkan caching untuk settings (future enhancement)
- **Index**: Unique key pada `(formulation_type, warehouse_id)` untuk performa optimal

---

## 🔮 Future Enhancements

1. **Bulk Operations**: Set multiple formulation types sekaligus
2. **History Tracking**: Log perubahan warehouse settings
3. **API Endpoint**: REST API untuk mobile app
4. **Permission Granular**: Setting per user role
5. **Notification**: Alert ketika settings berubah

---

## 📝 Catatan Implementasi

### Perbedaan dari Versi Sebelumnya

**Sebelumnya**: 
- Visibility diatur per formulasi individual
- Tabel: `finishing_formulation_warehouse_visibility`
- Kompleks dan redundan

**Sekarang**:
- Visibility diatur global untuk semua formulasi dalam satu tipe
- Tabel: `formulation_type_warehouse_settings`
- Sederhana dan efisien

### Migration Path

Jika sudah ada data di tabel lama `finishing_formulation_warehouse_visibility`, data tersebut tidak otomatis terhapus. Admin perlu:
1. Set ulang visibility di halaman master formulasi
2. Tabel lama bisa dihapus dengan migration baru (opsional)

---

## ✅ Checklist Implementasi

- [x] Migration dibuat dan dijalankan
- [x] Model `FormulationTypeWarehouseSettingsModel` dibuat
- [x] Controller `FinishingFormulations` updated
- [x] Controller `DyeingFormulations` dibuat
- [x] Controller `FinishingFormulationStocks` updated
- [x] View `finishing_formulations.php` updated (tombol + modal)
- [x] View `dyeing_formulations.php` updated (tombol + modal)
- [x] View `finishing_formulation_form.php` cleaned up
- [x] Routes ditambahkan untuk warehouse-settings
- [x] Dokumentasi lengkap

---

## 📞 Support

Untuk pertanyaan atau issue terkait fitur ini, hubungi tim development atau buat issue di repository.

---

**Selesai! Fitur siap digunakan.** 🎉
