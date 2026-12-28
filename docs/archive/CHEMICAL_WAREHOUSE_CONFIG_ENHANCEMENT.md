# Chemical Warehouse Configuration Enhancement

## 📋 Deskripsi Fitur

Menambahkan halaman konfigurasi gudang kimia yang memungkinkan user mengatur threshold/nilai default untuk expired date pada form transaksi. Konfigurasi disimpan dalam file config CodeIgniter dan dapat diubah kapan saja dari UI modal.

**Tanggal Implementasi**: 2026-12-10

---

## 🎯 Fitur Utama

### 1. **Button Konfigurasi**
- Tombol "Konfigurasi" ditambahkan di header halaman stok gudang kimia
- Terletak di sebelah tombol "Daftar Gudang" dan "Catat Saldo Awal"
- Icon: `fa-cog` (gear icon)
- Membuka modal konfigurasi saat diklik

### 2. **Modal Konfigurasi**
- Menampilkan form dengan field:
  - **Default Expired Date (Bulan)**: Input number 1-120
  - Validasi: wajib diisi, min 1, max 120
  - Helper text menjelaskan fungsi field
- UI Bootstrap 5 dengan modal yang responsive
- Button Cancel dan Save
- Loading spinner saat menyimpan

### 3. **Data Persistence**
- Konfigurasi disimpan di file: `Modules/Warehouse/Config/ChemicalWarehouse.php`
- Format: PHP class dengan property `public int $defaultExpiryMonths`
- Tidak memerlukan database migration
- Mudah di-manage dan version control friendly

### 4. **Frontend Experience**
- Load konfigurasi saat modal dibuka (fetch GET)
- Display nilai current di input field
- Submit form via AJAX POST
- Loading spinner pada button submit
- Success/error alert notification
- Modal auto-close setelah save berhasil
- **Auto-refresh halaman** untuk reflect perubahan config

---

## 📁 Perubahan File

### 1. **Config File: [`ChemicalWarehouse.php`](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/Modules/Warehouse/Config/ChemicalWarehouse.php)** ✨ BARU

**File baru** dengan struktur:
```php
<?php
namespace Modules\Warehouse\Config;

use CodeIgniter\Config\BaseConfig;

class ChemicalWarehouse extends BaseConfig
{
    public int $defaultExpiryMonths = 6;
    public array $defaultCategories = ['Produksi', 'Litbang'];
}
```

**Keuntungan**:
- Native CodeIgniter config
- Tidak perlu database
- Mudah di-backup (version control)
- Mudah di-restore
- Fast access

### 2. **View: [`chemical_warehouse_stock.php`](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/Modules/Warehouse/Views/chemical_warehouse_stock.php)**

**Tambahan:**
- Button "Konfigurasi" di header
  ```php
  <button class="btn btn-falcon-default btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#chemicalWarehouseConfigModal">
      <span class="fas fa-cog me-1"></span>Konfigurasi
  </button>
  ```

- Modal konfigurasi HTML structure
  - Modal ID: `chemicalWarehouseConfigModal`
  - Form ID: `chemicalWarehouseConfigForm`
  - Input ID: `defaultExpiryMonths`

- JavaScript handler improvements:
  - Loading spinner saat submit
  - Auto-refresh halaman setelah save (1.5 detik delay)
  - Better error handling

### 3. **Controller: [`ChemicalWarehouses.php`](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/Modules/Warehouse/Controllers/ChemicalWarehouses.php)**

**Method 1: `getConfig(int $warehouseId)`**
```php
public function getConfig(int $warehouseId)
```
- **Purpose**: Retrieve current config
- **Method**: GET
- **Logic**:
  - Load config: `config('ChemicalWarehouse')`
  - Return property `$defaultExpiryMonths`
- **Response**: 
  ```json
  {
    "success": true,
    "config": {
      "default_expiry_months": 6
    }
  }
  ```

**Method 2: `saveConfig(int $warehouseId)`**
```php
public function saveConfig(int $warehouseId)
```
- **Purpose**: Save/update config
- **Method**: POST
- **Input**: 
  - `default_expiry_months`: integer (required, 1-120)
- **Validation**:
  - Required
  - Integer type
  - Greater than 0
  - Less than or equal to 120
- **Logic**:
  1. Validate warehouse exists
  2. Validate input
  3. Read config file content
  4. Use regex replace: `s/public int \$defaultExpiryMonths = \d+;/public int \$defaultExpiryMonths = {newValue};/`
  5. Write updated content back to file
  6. Return success/error
- **Response**: 
  ```json
  {
    "success": true,
    "message": "Konfigurasi berhasil disimpan. Refresh halaman untuk melihat perubahan."
  }
  ```

### 4. **Routes: [`Config/Routes.php`](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/Modules/Warehouse/Config/Routes.php)**

**Routes yang sudah ada:**
```php
$routes->get('(:num)/config', 'ChemicalWarehouses::getConfig/$1');
$routes->post('(:num)/config', 'ChemicalWarehouses::saveConfig/$1');
```

---

## 🔄 Workflow

### User Flow
```
1. User membuka halaman stok gudang kimia
2. User klik tombol "Konfigurasi"
3. Modal terbuka, fetch current config (GET)
4. Config ditampilkan di input field
5. User ubah nilai
6. User klik "Simpan Konfigurasi"
7. Button loading spinner tampil
8. Form submit via AJAX POST
9. Backend validate & update file config
10. Frontend tampilkan success alert
11. Modal close otomatis
12. Halaman auto-refresh (1.5s kemudian)
13. Config baru berlaku untuk expired date auto-calculation
```

### Technical Flow
```
Frontend (Modal)
    ↓ (fetch GET)
Backend (getConfig)
    ↓ (config('ChemicalWarehouse'))
ChemicalWarehouse.php config file
    ↓ (read $defaultExpiryMonths)
    ↓ (return JSON)
Frontend (populate input)
    ↓ (user change value)
Frontend (submit POST)
    ↓
Backend (saveConfig)
    ├─ Validate input
    ├─ Read file content
    ├─ Regex replace value
    ├─ Write file back
    └─ Return JSON
    ↓
Frontend (show alert)
    ├─ Close modal
    └─ Auto-refresh page
Done
```

---

## 🔗 Integrasi dengan Feature Lain

### Hubungan dengan Expired Date Auto-Calculation

Ketika user membuka form transaksi:
1. JavaScript baca config: `config('ChemicalWarehouse')->defaultExpiryMonths`
2. Gunakan value untuk hitung expired date
3. Formula: `transaction_date + defaultExpiryMonths bulan`
4. Contoh: Jika config = 6 bulan dan transaction_date = 2026-12-10, maka expired_date = 2027-06-10

**Update required di form JavaScript:**
```javascript
// Fetch default_expiry_months dari config
var config = <?= json_encode(['default_expiry_months' => config('ChemicalWarehouse')->defaultExpiryMonths]) ?>;
var defaultExpiryMonths = config.default_expiry_months || 6;

// Gunakan untuk auto-calculate
var newDate = new Date(transactionDate);
newDate.setMonth(newDate.getMonth() + defaultExpiryMonths);
```

---

## 📊 Config File Structure

### File: `Modules/Warehouse/Config/ChemicalWarehouse.php`

```php
<?php

namespace Modules\Warehouse\Config;

use CodeIgniter\Config\BaseConfig;

class ChemicalWarehouse extends BaseConfig
{
    /**
     * Default expired date dalam bulan setelah tanggal transaksi/pengambilan.
     * Digunakan untuk auto-calculate expired date pada form transaksi.
     * Range: 1-120 bulan
     * Default: 6 bulan
     *
     * @var int
     */
    public int $defaultExpiryMonths = 6;

    /**
     * Kategori penggunaan kimia default.
     * User masih bisa menambah kategori custom saat transaksi.
     *
     * @var array<string>
     */
    public array $defaultCategories = [
        'Produksi',
        'Litbang',
    ];
}
```

---

## ✅ Testing Checklist

### Manual Testing

- [ ] Halaman stok gudang kimia terbuka tanpa error
- [ ] Button "Konfigurasi" visible di header
- [ ] Click button membuka modal
- [ ] Modal load current config (cek Network tab → GET request)
- [ ] Input field terisi dengan value dari config file (default: 6)
- [ ] Ubah value input (contoh: 6 → 12)
- [ ] Click "Simpan Konfigurasi"
- [ ] Button menampilkan loading spinner
- [ ] Request POST terkirim (cek Network tab)
- [ ] Success alert ditampilkan dengan pesan "Refresh halaman..."
- [ ] Modal auto-close
- [ ] Halaman auto-refresh setelah 1.5 detik
- [ ] Refresh halaman manual, klik config lagi
- [ ] Verify nilai yang baru sudah tersimpan (input field = 12)

### Edge Cases

- [ ] Jika config file tidak exist → create dengan default value
- [ ] Inputan negative number → rejected (validation)
- [ ] Inputan > 120 → rejected (validation)
- [ ] Inputan empty → rejected (validation required)
- [ ] Submit dengan value 1 → accepted
- [ ] Submit dengan value 120 → accepted
- [ ] File permission error → user-friendly error message
- [ ] Regex replace failed → error message dengan instruksi

### Integration Testing

- [ ] Form transaksi sudah membaca config (di expired date auto-calculation)
- [ ] Ubah config dari UI menjadi 12 bulan
- [ ] Halaman refresh otomatis
- [ ] Buat transaksi baru
- [ ] Verify expired date auto-calculate +12 bulan (bukan 6)
- [ ] Ubah config kembali ke 6 bulan via UI
- [ ] Halaman refresh otomatis
- [ ] Buat transaksi baru
- [ ] Verify expired date auto-calculate +6 bulan

---

## 🔐 Security Considerations

1. **Authentication**: Route protected dengan filter `auth:admin`
2. **Input Validation**: 
   - Type check (integer)
   - Range validation (1-120)
   - Required field validation
3. **File Write Protection**:
   - Check file is writable sebelum update
   - Return user-friendly error jika not writable
   - Avoid file corruption dengan regex validation
4. **Regex Safety**:
   - Use `preg_replace()` dengan caution
   - Validate regex result sebelum write
   - Fallback jika regex tidak match (error response)
5. **Authorization**: 
   - Hanya admin yang bisa akses
   - Per-warehouse access control

---

## 📝 Configuration Options

### Current Configuration

| Config Key | Current Value | Type | Min | Max | Description |
|------------|---------------|------|-----|-----|-------------|
| defaultExpiryMonths | 6 | integer | 1 | 120 | Bulan expired date setelah transaksi |

### How to Edit Config Manually

Jika ingin edit config tanpa UI:

**Edit file**: `Modules/Warehouse/Config/ChemicalWarehouse.php`
```php
public int $defaultExpiryMonths = 12; // Change dari 6 ke 12
```

Simpan file dan config akan langsung berlaku (CodeIgniter auto-load config).

---

## 🐛 Troubleshooting

### Modal tidak terbuka
- **Cause**: Bootstrap JS tidak loaded
- **Solution**: Verifikasi Bootstrap 5 JS di layout template

### GET /config returns 404
- **Cause**: Route belum di-register atau cache
- **Solution**: 
  - Verify routes di `Config/Routes.php`
  - Clear cache: `php spark cache:clear`

### POST /config tidak menyimpan (error "File konfigurasi tidak dapat ditulis")
- **Cause**: File permission issue
- **Solution**: 
  - Set folder permission: `chmod 755 Modules/Warehouse/Config/`
  - Set file permission: `chmod 644 Modules/Warehouse/Config/ChemicalWarehouse.php`
  - Atau di Windows: Properties → Security → Edit Permissions

### POST /config returns "Gagal mengupdate konfigurasi"
- **Cause**: Regex replace failed (file format changed)
- **Solution**: 
  - Verify file content masih match regex pattern
  - File structure tidak boleh diubah
  - Revert file ke format standard: `public int $defaultExpiryMonths = 6;`

### Config tidak ter-load di form transaksi
- **Cause**: Form JavaScript tidak fetch config
- **Solution**: Update form JavaScript untuk load config dengan:
  ```javascript
  config('ChemicalWarehouse')->defaultExpiryMonths
  ```

### Halaman tidak auto-refresh
- **Cause**: JavaScript tidak set timeout untuk reload
- **Solution**: 
  - Check browser console untuk errors
  - Verify `location.reload()` tidak di-block

---

## 📚 Related Files

- [INDEX.md](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/INDEX.md) - Project structure
- [CHEMICAL_TRANSACTION_CATEGORY_EXPIRY_ENHANCEMENT.md](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/CHEMICAL_TRANSACTION_CATEGORY_EXPIRY_ENHANCEMENT.md) - Expired date feature
- [CHEMICAL_MASTER_ENHANCEMENT_PLAN.md](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/CHEMICAL_MASTER_ENHANCEMENT_PLAN.md) - Future enhancements
- [ChemicalWarehouse.php](C:/Users/Bayu/Videos/ERP%20WEB/erp-system/Modules/Warehouse/Config/ChemicalWarehouse.php) - Config file

---

## 🚀 Next Steps / Future Enhancements

1. **Extend Config**: Tambah config lain ke dalam file (auto_calculate_expiry, warning_days, dll)
2. **Config UI Dashboard**: Buat halaman admin untuk manage semua config system-wide
3. **Config Versioning**: Track perubahan config dalam file (comment dengan timestamp)
4. **Config Backup**: Auto-backup config sebelum update
5. **Multiple Thresholds**: Support multiple expired date thresholds berdasarkan kategori kimia
6. **Environment Override**: Allow .env override untuk config tertentu (dev/staging/prod)

---

## 📞 Support & Questions

Untuk pertanyaan atau issue, hubungi tim development.

**Last Updated**: 2026-12-10  
**Version**: 2.0 (Changed from Database to Config File)  
**Storage**: CodeIgniter Config File

