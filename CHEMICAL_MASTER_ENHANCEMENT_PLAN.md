# Chemical Master Data Enhancement Plan

**Project**: ERP System - Chemical Warehouse Management  
**Date Documented**: 2026-12-10  
**Status**: 📝 DOCUMENTATION (Not yet implemented)  
**Last Updated**: 2026-12-10 12:49 UTC+7

---

## 📋 Executive Summary

Dokumentasi lengkap untuk data tambahan yang dapat ditambahkan ke tabel `chemicals` master dalam sistem ERP. Panduan ini mencakup:
- Rekomendasi field baru
- Prioritas implementasi (3 fase)
- Struktur normalisasi database
- Use case untuk setiap field

---

## 🔍 Struktur Data Saat Ini (Existing)

```
✅ id (Primary Key)
✅ part_no (Kode kimia unik)
✅ trade_name (Nama dagang)
✅ usage_tags (Tag penggunaan: DYE, STN, BOILER IPAL, dll)
✅ supplier (Nama pemasok)
✅ kg_conversion_factor (Faktor konversi ke KG)
✅ created_at / updated_at (Timestamps)
```

**Relasi Tabel Existing:**
- `chemical_unit_conversions` - Konversi unit per unit
- `chemical_warehouse_period_stocks` - Stock per periode
- `chemical_stock_movements` - History transaksi

---

## 📊 Saran Data Tambahan (8 Kategori)

### **KATEGORI 1: Informasi Produk Dasar**

**Purpose**: Identifikasi dan referensi teknis produk

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `chemical_name` | VARCHAR | 200 | No | Nama kimia generic/IUPAC | Identifikasi standar internasional |
| `cas_number` | VARCHAR | 50 | Yes | CAS Registry Number | Compliance, standardisasi global |
| `formula` | VARCHAR | 100 | Yes | Rumus kimia (H₂SO₄) | Referensi teknis, perhitungan |
| `molecular_weight` | DECIMAL(10,4) | - | Yes | Berat molekul (g/mol) | Kalkulasi formulasi produk |
| `purity` | DECIMAL(5,2) | - | Yes | Kemurnian (%) | Kontrol kualitas |
| `grade` | VARCHAR | 50 | Yes | ENUM: Technical/Industrial/Pharmaceutical/Food-grade | Kategorisasi kualitas |
| `physical_state` | VARCHAR | 20 | Yes | ENUM: Liquid/Solid/Powder/Gas/Paste | Requirement handling dan storage |
| `color` | VARCHAR | 50 | Yes | Warna produk | Identifikasi visual |
| `odor` | VARCHAR | 100 | Yes | Deskripsi bau karakteristik | Identifikasi visual dan safety |
| `brand` | VARCHAR | 100 | Yes | Merek/brand produk | Tracking kualitas batch |

**Example Data:**
```
chemical_name: 'Sulfuric Acid'
cas_number: '7664-93-9'
formula: 'H₂SO₄'
molecular_weight: 98.0790
purity: 98.00
grade: 'Technical Grade'
physical_state: 'Liquid'
color: 'Colorless'
odor: 'Pungent'
brand: 'Merck'
```

---

### **KATEGORI 2: Safety & Compliance** 🔴 **CRITICAL PRIORITY**

**Purpose**: Keselamatan kerja, compliance regulasi, handling hazardous

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `hazard_class` | VARCHAR | 100 | Yes | UN Hazard Class | Shipping, storage regulation |
| `un_number` | VARCHAR | 10 | Yes | UN Number (UN1830, UN2014) | Transport classification |
| `ghs_pictograms` | TEXT/JSON | - | Yes | GHS pictogram codes (flame, skull) | Safety labeling dan visual |
| `signal_word` | VARCHAR | 20 | Yes | ENUM: Danger/Warning/Caution | Alert level (Danger=highest) |
| `hazard_statements` | TEXT | 1000 | Yes | H-statements (H314, H330, dll) | Hazard description (GHS) |
| `precautionary_statements` | TEXT | 2000 | Yes | P-statements (P280, P305, dll) | Safety procedures (GHS) |
| `flash_point` | DECIMAL(10,2) | - | Yes | Flash point °C (atau "Non-flammable") | Fire safety classification |
| `auto_ignition_temperature` | DECIMAL(10,2) | - | Yes | Auto-ignition temperature °C | Fire prevention |
| `msds_file` | VARCHAR | 255 | Yes | URL/path ke MSDS atau SDS document | Regulatory documentation |
| `risk_level` | VARCHAR | 20 | Yes | ENUM: Low/Medium/High/Critical | Quick risk assessment |
| `ppe_required` | TEXT | 500 | Yes | Required PPE list | Worker safety compliance |
| `storage_temperature` | VARCHAR | 50 | Yes | Contoh: "2-8°C", "RT", "<25°C", "Frozen" | Environmental requirement |
| `shelf_life_days` | INT | - | Yes | Shelf life dalam hari | Expiry management |
| `incompatibility_substances` | TEXT | 1000 | Yes | Substances tidak boleh dicampur | Safety alert |

**Example Data:**
```
hazard_class: 'Corrosive'
un_number: 'UN1830'
signal_word: 'Danger'
hazard_statements: 'H314: Causes severe skin burns and eye damage; H290: May be corrosive to metals'
precautionary_statements: 'P280: Wear protective gloves/eye protection/face protection; P305+P351+P338: IF IN EYES: Rinse cautiously...'
flash_point: NULL (non-flammable)
auto_ignition_temperature: NULL
risk_level: 'High'
ppe_required: 'Chemical safety goggles, acid-resistant gloves (nitrile), lab coat, apron'
storage_temperature: 'Room temperature (15-30°C)'
shelf_life_days: 1825
incompatibility_substances: 'Bases, water, organic compounds, metals'
```

---

### **KATEGORI 3: Procurement & Cost Management** 💰

**Purpose**: Purchasing optimization, cost tracking, supplier management

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `primary_supplier_id` | INT (FK) | - | Yes | Reference ke suppliers table | Main vendor |
| `alternative_suppliers` | JSON | - | Yes | Array of supplier IDs | Backup sourcing, supplier switching |
| `purchase_unit` | VARCHAR | 20 | Yes | Satuan pembelian (Drum, Pail, Bag, Liter, kg) | Ordering unit |
| `minimum_order_qty` | DECIMAL(15,3) | - | Yes | MOQ dari supplier (dalam base unit) | Purchase constraint |
| `lead_time_days` | INT | - | Yes | Lead time pengiriman dalam hari | Inventory planning |
| `last_purchase_price` | DECIMAL(15,2) | - | Yes | Harga beli terakhir per unit | Cost tracking |
| `last_purchase_date` | DATE | - | Yes | Tanggal pembelian terakhir | Price history reference |
| `price_currency` | VARCHAR | 3 | Yes | IDR/USD/EUR/SGD | Multi-currency support |
| `reorder_point_qty` | DECIMAL(15,3) | - | Yes | Titik reorder (auto alert) | Inventory alert trigger |
| `safety_stock_qty` | DECIMAL(15,3) | - | Yes | Minimum safety stock | Buffer stock level |
| `economic_order_qty` | DECIMAL(15,3) | - | Yes | EOQ calculated | Optimal order size |
| `price_per_base_unit` | DECIMAL(15,2) | - | Yes | Harga per unit dasar untuk konversi | Cost calculation |

**Example Data:**
```
primary_supplier_id: 42
purchase_unit: 'Drum 200L'
minimum_order_qty: 200.000
lead_time_days: 30
last_purchase_price: 15000.00
last_purchase_date: '2026-12-05'
price_currency: 'IDR'
reorder_point_qty: 500.000
safety_stock_qty: 200.000
economic_order_qty: 450.000
price_per_base_unit: 75.00
```

---

### **KATEGORI 4: Inventory Management** 📦

**Purpose**: Warehouse optimization, stock tracking, handling requirements

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `default_storage_location` | VARCHAR | 100 | Yes | Lokasi default (Warehouse A - Corrosive Zone) | Warehouse management |
| `bin_location` | VARCHAR | 50 | Yes | Lokasi bin/rack (A-02-15) | Picking efficiency |
| `batch_tracking_required` | BOOLEAN | - | No | Butuh tracking batch? Default: false | Traceability requirement |
| `lot_control_required` | BOOLEAN | - | No | Kontrol lot number? Default: false | Quality tracking |
| `expiry_tracking_required` | BOOLEAN | - | No | Track expiry date? Default: false | FEFO management |
| `serial_number_control` | BOOLEAN | - | No | Track serial number? Default: false | Individual item tracking |
| `abc_classification` | VARCHAR | 1 | Yes | ENUM: A/B/C | Inventory priority/value |
| `movement_frequency` | VARCHAR | 20 | Yes | ENUM: Fast/Medium/Slow | Storage location optimization |
| `packaging_type` | VARCHAR | 100 | Yes | Contoh: "Plastic Drum 200L", "IBC 1000L", "Bag 25kg" | Packaging info |
| `net_weight_per_package` | DECIMAL(10,2) | - | Yes | Berat bersih per kemasan (kg) | Receiving validation |
| `gross_weight_per_package` | DECIMAL(10,2) | - | Yes | Berat kotor per kemasan (kg) | Shipping weight |
| `pallet_weight` | DECIMAL(10,2) | - | Yes | Berat pallet kosong | Logistics calculation |
| `units_per_pallet` | INT | - | Yes | Jumlah kemasan per pallet | Pallet optimization |

**Example Data:**
```
default_storage_location: 'Warehouse A - Corrosive Zone'
bin_location: 'A-02-15'
batch_tracking_required: true
expiry_tracking_required: true
abc_classification: 'A'
movement_frequency: 'Fast'
packaging_type: 'Plastic Drum 200L'
net_weight_per_package: 200.00
gross_weight_per_package: 220.00
pallet_weight: 25.00
units_per_pallet: 25
```

---

### **KATEGORI 5: Quality Control** ✅

**Purpose**: Quality specifications, testing parameters, inspection

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `inspection_required_on_receipt` | BOOLEAN | - | No | Perlu inspeksi saat terima? Default: false | QC workflow |
| `sampling_plan_code` | VARCHAR | 50 | Yes | Rencana sampling (AQL 2.5, single) | QC procedure reference |
| `specification_number` | VARCHAR | 100 | Yes | Nomor spesifikasi QC internal | QC document reference |
| `density_min` | DECIMAL(10,4) | - | Yes | Density minimum (g/cm³) | Quality parameter lower bound |
| `density_max` | DECIMAL(10,4) | - | Yes | Density maximum (g/cm³) | Quality parameter upper bound |
| `viscosity_range` | VARCHAR | 100 | Yes | Contoh: "10-20 cSt", "pH 7.0-8.0" | Quality specification |
| `ph_minimum` | DECIMAL(5,2) | - | Yes | pH minimum | Quality parameter |
| `ph_maximum` | DECIMAL(5,2) | - | Yes | pH maximum | Quality parameter |
| `appearance_specification` | TEXT | 500 | Yes | Deskripsi appearance yang diterima | Visual acceptance criteria |
| `solubility_specification` | TEXT | 500 | Yes | Kelarutan dalam medium (water, alcohol) | Technical specification |
| `boiling_point` | DECIMAL(10,2) | - | Yes | Titik didih °C | Physical property |
| `melting_point` | DECIMAL(10,2) | - | Yes | Titik leleh °C | Physical property |
| `refractive_index` | DECIMAL(10,6) | - | Yes | Indeks bias (nD) | Optical property |
| `heavy_metals_limit` | VARCHAR | 50 | Yes | Contoh: "<10 ppm", "<0.1%" | Contamination limit |
| `testing_frequency` | VARCHAR | 50 | Yes | Contoh: "Every batch", "Monthly" | Inspection schedule |

**Example Data:**
```
inspection_required_on_receipt: true
sampling_plan_code: 'AQL 2.5'
specification_number: 'QC-SPEC-SA-001'
density_min: 1.835
density_max: 1.845
ph_minimum: 0.5
ph_maximum: 1.5
appearance_specification: 'Clear colorless liquid, free from particles'
boiling_point: 337.00
melting_point: -65.00
refractive_index: 1.418000
heavy_metals_limit: '<10 ppm'
testing_frequency: 'Every batch'
```

---

### **KATEGORI 6: Usage & Application** 🎨

**Purpose**: Application guidance, formulation support, compatibility

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `application_method` | TEXT | 500 | Yes | Cara aplikasi (spray, dip, dissolve, mix) | Usage guidance |
| `typical_dosage` | VARCHAR | 100 | Yes | Contoh: "1-5% by weight", "10-20 ml/L" | Formulation guide |
| `dosage_unit` | VARCHAR | 20 | Yes | Unit dosage (%, ml/L, g/L, ppm) | Measurement unit |
| `compatible_materials` | TEXT | 1000 | Yes | Material kompatibel (Stainless 316, PTFE, HDPE) | Compatibility check |
| `incompatible_materials` | TEXT | 1000 | Yes | Material tidak kompatibel (mild steel, aluminum) | Safety warning |
| `application_areas` | JSON | - | Yes | Array area aplikasi (Textile, Water treatment, Food) | Product selection |
| `technical_data_sheet_url` | VARCHAR | 255 | Yes | URL/path ke TDS document | Technical reference |
| `mixing_instructions` | TEXT | 1000 | Yes | Instruksi pencampuran detail | Usage guide |
| `recommended_process_temperature` | VARCHAR | 50 | Yes | Suhu rekomendasi (20-30°C, 50-60°C) | Process control |
| `recommended_ph_range` | VARCHAR | 50 | Yes | pH optimal untuk aplikasi | Process optimization |
| `shelf_life_opened` | INT | - | Yes | Shelf life setelah dibuka (hari) | Product management |
| `handling_instructions` | TEXT | 500 | Yes | Instruksi handling khusus | Operational guide |

**Example Data:**
```
application_method: 'Mix with water, stir thoroughly'
typical_dosage: '1-5% by weight'
dosage_unit: '%'
compatible_materials: 'Stainless steel 316, PTFE, HDPE, glass'
incompatible_materials: 'Mild steel, aluminum, natural rubber, PVC'
application_areas: ['Textile dyeing', 'pH adjustment', 'Wastewater treatment', 'Metal pickling']
recommended_process_temperature: '20-30°C'
recommended_ph_range: '<1'
shelf_life_opened: 90
handling_instructions: 'Keep tightly sealed. Avoid contact with skin and eyes. Use in well-ventilated area.'
```

---

### **KATEGORI 7: Regulatory & Documentation** 📄

**Purpose**: Compliance management, certifications, legal requirements

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `regulatory_status` | VARCHAR | 100 | Yes | Status regulasi (Approved, Restricted, Banned) | Compliance status |
| `registration_number` | VARCHAR | 100 | Yes | No. registrasi pemerintah (BPOM, MUI) | Legal requirement |
| `reach_registered` | BOOLEAN | - | No | REACH registration (EU)? Default: false | EU compliance |
| `rohs_compliant` | BOOLEAN | - | No | RoHS compliant? Default: false | Electronics industry |
| `halal_certified` | BOOLEAN | - | No | Sertifikat Halal? Default: false | Food/pharma/halal market |
| `kosher_certified` | BOOLEAN | - | No | Sertifikat Kosher? Default: false | Food industry |
| `fda_approved` | BOOLEAN | - | No | FDA approval? Default: false | Pharma/food industry |
| `other_certifications` | JSON | - | Yes | Array sertifikat lainnya (ISO, CE, UL) | Quality assurance |
| `tariff_code` | VARCHAR | 20 | Yes | HS/tariff code (2807.00.10) | Import/export |
| `country_of_origin` | VARCHAR | 3 | Yes | Kode negara asal (CHN, IND, DEU) | Trade/origin tracking |
| `import_duty_rate` | DECIMAL(5,2) | - | Yes | Tarif impor (%) | Costing |
| `restricted_in_countries` | JSON | - | Yes | Array kode negara dengan restriksi | Market availability |

**Example Data:**
```
regulatory_status: 'Approved'
registration_number: 'REG-BPOM-2026-123456'
reach_registered: true
rohs_compliant: false
halal_certified: true
tariff_code: '2807.00.10'
country_of_origin: 'CHN'
import_duty_rate: 5.00
other_certifications: ['ISO 9001', 'CE mark']
restricted_in_countries: ['JP', 'AU']
```

---

### **KATEGORI 8: Status & Tracking** 📊

**Purpose**: Product lifecycle, usage analysis, internal notes

| Field | Tipe Data | Max Length | Nullable | Keterangan | Use Case |
|-------|-----------|-----------|----------|-----------|----------|
| `status` | VARCHAR | 20 | No | ENUM: Active/Discontinued/Obsolete/Testing | Product lifecycle |
| `discontinued_date` | DATE | - | Yes | Tanggal discontinue produk | Phaseout planning |
| `replacement_chemical_id` | INT (FK) | - | Yes | Reference ke replacement product | Product substitution |
| `is_critical_material` | BOOLEAN | - | No | Critical untuk produksi? Default: false | Priority material |
| `is_controlled_substance` | BOOLEAN | - | No | Zat terkontrol pemerintah? Default: false | Regulatory control |
| `is_hazardous` | BOOLEAN | - | No | Hazardous material? Default: false | Quick flag |
| `internal_notes` | TEXT | 2000 | Yes | Catatan internal (QC remarks, issues) | Internal communication |
| `last_used_date` | DATE | - | Yes | Terakhir digunakan | Usage tracking |
| `monthly_usage_frequency` | INT | - | Yes | Rata-rata frekuensi penggunaan per bulan | Demand analysis |
| `total_batches_used` | INT | - | Yes | Total batch/lot yang sudah digunakan | Usage history |
| `responsible_person` | VARCHAR | 100 | Yes | PIC untuk material ini | Accountability |
| `review_date` | DATE | - | Yes | Tanggal review terakhir | Maintenance |

**Example Data:**
```
status: 'Active'
is_critical_material: true
is_controlled_substance: true
is_hazardous: true
internal_notes: 'High usage, maintain good stock level. Supplier A is preferred but B can be backup.'
last_used_date: '2026-12-10'
monthly_usage_frequency: 25
total_batches_used: 156
responsible_person: 'John Doe - QC Manager'
review_date: '2026-12-01'
```

---

## 🎯 Prioritas Implementasi (3 Fase)

### **PHASE 1: CRITICAL** ⚠️ (Implementasi Segera)
**Estimasi**: 2-4 minggu  
**Impact**: High / Risk Reduction: High

| Field | Kategori | Alasan |
|-------|----------|--------|
| `hazard_class`, `un_number`, `signal_word`, `msds_file` | Safety | Keselamatan kerja & compliance wajib |
| `hazard_statements`, `precautionary_statements`, `ppe_required` | Safety | OSHA/GHS compliance |
| `risk_level`, `is_hazardous`, `incompatibility_substances` | Safety | Safety alert & handling |
| `supplier` → Normalisasi | Procurement | Better supplier management |
| `reorder_point_qty`, `safety_stock_qty` | Inventory | Auto-reorder logic |
| `inspection_required_on_receipt` | QC | Quality control workflow |
| `status`, `discontinued_date` | Tracking | Product lifecycle |

**Tables to Create:**
- `chemical_safety` (linked to chemicals)
- Normalize `suppliers` table

---

### **PHASE 2: IMPORTANT** ✅ (3-6 bulan)
**Estimasi**: 4-8 minggu  
**Impact**: Medium / User Experience: High

| Field | Kategori | Alasan |
|-------|----------|--------|
| `density_min/max`, `ph_minimum/max` | QC | Quality specifications |
| `boiling_point`, `melting_point`, `molecular_weight` | Product Info | Technical reference |
| `purchase_unit`, `minimum_order_qty`, `lead_time_days` | Procurement | Ordering optimization |
| `default_storage_location`, `bin_location`, `abc_classification` | Inventory | Warehouse optimization |
| `batch_tracking_required`, `lot_control_required` | Inventory | Traceability |
| `application_areas`, `typical_dosage`, `compatible_materials` | Application | User reference |
| `chemical_name`, `cas_number`, `formula` | Product Info | Standardization |

**Tables to Create:**
- `chemical_quality` (specs per chemical)
- `chemical_procurement_config` (purchase settings)

---

### **PHASE 3: ENHANCEMENT** 🚀 (6-12 bulan)
**Estimasi**: 6-12 minggu  
**Impact**: Low / Enhancement: Medium

| Field | Kategori | Alasan |
|-------|----------|--------|
| `reach_registered`, `rohs_compliant`, `halal_certified` | Regulatory | Market-specific compliance |
| `tariff_code`, `country_of_origin`, `import_duty_rate` | Regulatory | Trade management |
| `technical_data_sheet_url`, `mixing_instructions` | Application | Advanced guidance |
| `monthly_usage_frequency`, `total_batches_used` | Analytics | Usage analysis |
| `responsible_person`, `review_date` | Management | Accountability |
| `refractive_index`, `solubility_specification`, `heavy_metals_limit` | QC | Advanced specs |
| `price_per_base_unit`, `economic_order_qty` | Procurement | Cost optimization |

**Tables to Create:**
- `chemical_regulatory` (certifications, compliance)
- `chemical_prices_history` (price tracking)
- `chemical_usage_analytics` (usage trends)

---

## 🗄️ Database Normalization Strategy

### **Current Structure (Denormalized):**
```
chemicals (all fields in one table)
├── 300+ rows × many columns = performance issue
└── Hard to maintain and update
```

### **Recommended Structure (Normalized):**

```sql
-- Core table (lean, fast lookup)
chemicals
├── id, part_no, trade_name, supplier_id
├── status, is_critical, created_at, updated_at
└── Indexes: part_no, trade_name, supplier_id

-- Safety & Hazard Info
chemical_safety
├── chemical_id (FK → chemicals)
├── hazard_class, un_number, signal_word
├── msds_file, risk_level, ppe_required
├── flash_point, auto_ignition_temp
└── incompatibility_substances

-- Quality Control Specs
chemical_quality
├── chemical_id (FK → chemicals)
├── inspection_required, sampling_plan_code
├── density_min, density_max, ph_min, ph_max
├── boiling_point, melting_point
└── heavy_metals_limit

-- Procurement & Pricing
chemical_procurement
├── chemical_id (FK → chemicals)
├── primary_supplier_id (FK → suppliers)
├── purchase_unit, minimum_order_qty, lead_time_days
├── reorder_point_qty, safety_stock_qty
└── price_currency

-- Price History (audit trail)
chemical_prices_history
├── chemical_id (FK → chemicals)
├── date, price, supplier_id, currency
└── Index: (chemical_id, date)

-- Regulatory Compliance
chemical_regulatory
├── chemical_id (FK → chemicals)
├── registration_number, tariff_code
├── reach_registered, rohs_compliant, halal_certified
└── other_certifications (JSON)

-- Application & Usage
chemical_application
├── chemical_id (FK → chemicals)
├── application_method, typical_dosage
├── compatible_materials, incompatible_materials
└── recommended_temperature, recommended_ph

-- Supplier Management (new table)
suppliers
├── id, name, contact, address
├── phone, email, payment_terms
└── is_active, notes

-- Usage Analytics (new table)
chemical_usage_analytics
├── chemical_id (FK → chemicals)
├── month_year, usage_qty, usage_frequency
├── total_batches_used, last_used_date
└── Index: (chemical_id, month_year)
```

**Benefits:**
- ✅ Faster queries (smaller table scan)
- ✅ Flexible updates (change safety info without touching core table)
- ✅ Audit trail (price history)
- ✅ Better performance & indexing
- ✅ Easier to maintain

---

## 📋 Implementation Checklist

### **Pre-Implementation:**
- [ ] Review with QC/Safety team
- [ ] Get stakeholder approval for PHASE 1
- [ ] Plan backup strategy
- [ ] Document existing data mappings
- [ ] Create test environment

### **PHASE 1 Implementation:**
- [ ] Create `chemical_safety` table
- [ ] Create `chemical_procurement` table
- [ ] Add fields to `chemicals` for basic tracking
- [ ] Normalize suppliers reference
- [ ] Create data migration scripts
- [ ] Update ChemicalModel
- [ ] Add validations in forms
- [ ] Update views to display new data
- [ ] Test with sample data
- [ ] Deploy and monitor
- [ ] User training

### **PHASE 2 Implementation:**
- [ ] Create `chemical_quality` table
- [ ] Create `chemical_application` table
- [ ] Add QC specs to forms
- [ ] Update reporting
- [ ] Data migration from PHASE 1

### **PHASE 3 Implementation:**
- [ ] Create `chemical_prices_history` table
- [ ] Create `chemical_regulatory` table
- [ ] Create `chemical_usage_analytics` table
- [ ] Advanced reporting & dashboards
- [ ] Integration with procurement module

---

## 🔗 Related Modules

**Modules yang akan berinteraksi dengan enhanced chemical data:**

| Module | Interaction | Priority |
|--------|-----------|----------|
| **Warehouse** | Stock management, ABC classification | High |
| **Production** | Dosage, compatibility, usage tracking | High |
| **Procurement** | Supplier, MOQ, lead time, pricing | High |
| **Accounting** | Cost tracking, pricing history | Medium |
| **HRM** | Safety training, PPE requirements | Medium |
| **QC/Testing** | Inspection, specifications, testing | High |
| **Reports** | Usage analytics, compliance reports | Medium |

---

## 📝 Notes & Considerations

### **Data Privacy & Security:**
- Supplier information (pricing, lead time) = restricted access
- Safety data = accessible to all staff (required)
- MSDS = accessible to all staff (required)
- Financial data = restricted to finance/procurement

### **Data Quality:**
- CAS number, formula = validate against external database
- Price data = monthly review & audit
- Specifications = review by QC annually
- Status changes = audit log required

### **Migration Strategy:**
- Keep existing data, add new fields gradually
- Use triggers or scripts for auto-population where possible
- Provide data import tools for legacy systems
- Plan for data cleanup (duplicate suppliers, etc)

### **User Training:**
- Safety data mandatory for all users
- QC specs = training for QC/production teams
- Procurement fields = training for buyers
- Application info = training for production teams

---

## 📚 Reference Documents

**When implementing, refer to:**

1. **Safety Regulations:**
   - GHS (Globally Harmonized System) guidelines
   - OSHA Hazard Communication Standard
   - Local regulations (BPOM, Kemenaker)

2. **Quality Standards:**
   - ISO 9001 (Quality Management)
   - ISO 14644 (Cleanroom Classification)
   - Company quality procedures

3. **Procurement Standards:**
   - Company procurement policy
   - Supplier evaluation criteria
   - Purchase order procedures

4. **Industry Standards:**
   - Textile industry standards (if applicable)
   - Chemical safety standards
   - Environmental regulations

---

## 🎯 Success Metrics

### **PHASE 1 Success:**
- ✅ All hazardous chemicals have MSDS link
- ✅ Safety data 100% complete for critical materials
- ✅ Reorder automation working
- ✅ Supplier information normalized

### **PHASE 2 Success:**
- ✅ 90% of chemicals have quality specs defined
- ✅ Application guidance available for top 20% chemicals
- ✅ ABC classification optimized
- ✅ Warehouse location assignments complete

### **PHASE 3 Success:**
- ✅ Regulatory compliance dashboard operational
- ✅ Usage analytics reports available
- ✅ Price history audit trail complete
- ✅ Cost optimization recommendations generated

---

## 📞 Contact & Support

**For questions about this enhancement plan:**
- Document Owner: [TBD]
- Approval Date: [TBD]
- Next Review: [TBD]

---

## 📌 Document History

| Version | Date | Changes | Author |
|---------|------|---------|--------|
| 1.0 | 2026-12-10 | Initial documentation | Copilot Assistant |
| (pending) | (future) | Implementation notes | [TBD] |

---

**Status**: 📝 Documentation Only - Not Yet Implemented  
**Last Updated**: 2026-12-10 12:49 UTC+7
