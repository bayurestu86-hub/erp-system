# ERP System - Folder Index

**Project**: CodeIgniter 4 ERP System  
**Location**: `C:\Users\Bayu\Videos\ERP WEB\erp-system`  
**Type**: Full-stack Web Application (PHP Backend + Database)  
**Last Updated**: 2026-12-10

---

## 📋 Quick Overview

This is a modular ERP (Enterprise Resource Planning) system built with CodeIgniter 4 framework. It includes:
- **Core Modules**: User, Accounting, HRM, Inventory, Production, Warehouse, ChemicalMaster
- **Features**: Authentication, User Management, Dashboard, Modular Architecture
- **Database**: MySQL/MariaDB
- **Frontend**: Bootstrap 5, DataTables

---

## 📁 Project Structure

```
erp-system/
├── app/                          # Core application files
├── Modules/                      # Modular features (8 modules)
├── public/                       # Public web root
├── vendor/                       # Composer dependencies
├── writable/                     # Writable directory (logs, cache, uploads)
├── tests/                        # Unit/feature tests
├── build/                        # Build artifacts
├── builds/                       # Additional build files
├── composer.json                 # PHP dependencies
├── package.json                  # Node.js dependencies
├── .env                          # Environment configuration
└── README.md                     # Documentation
```

---

## 🚀 Core Application (`app/` Directory)

### Controllers
- **Auth.php** - Authentication (login, register, logout)
- **Dashboard.php** - Dashboard overview
- **Home.php** - Home page
- **Configuration.php** - System configuration
- **BaseController.php** - Base controller class

### Models
- **UserModel.php** - User data model

### Views
```
Views/
├── layouts/
│   └── main.php                 # Main layout template
├── auth/
│   ├── login.php                # Login page
│   └── register.php             # Register page
├── dashboard/
│   └── index.php                # Dashboard page
├── user/
│   ├── index.php                # User list
│   ├── create.php               # Create user form
│   └── edit.php                 # Edit user form
├── errors/                      # Error pages
│   ├── cli/                     # CLI error templates
│   └── html/                    # HTML error templates
```

### Configuration & Helpers
- **Config/** - Application configuration files
  - `Boot/` - Bootstrap configuration
  - `Database.php` - Database configuration
  - `Routes.php` - Route definitions
- **Commands/** - CLI commands
- **Filters/** - Request filters
- **Helpers/** - Helper functions
- **Libraries/** - Custom libraries
- **Language/** - Localization files
  - `en/` - English translations
  - `id/` - Indonesian translations

### Database
```
Database/
├── Migrations/
│   ├── 2026-12-05-045203_CreateUsersTable.php
│   ├── 2026-12-09-021500_CreateAccountingPeriodsTable.php
│   └── 2026-12-09-024000_RenameChemicalCodeToPartNo.php
└── Seeds/
    └── AdminSeeder.php          # Default admin user seeder
```

---

## 🧩 Modules

The system is built with a modular architecture. Each module contains:
- `Config/` - Module configuration & routes
- `Controllers/` - Module controllers
- `Models/` - Data models
- `Views/` - UI templates
- `Database/Migrations/` - Database migrations (if applicable)

### 1. **User Module** (`Modules/User/`)
**Purpose**: User management  
**Controllers**: 
- `User.php` - User CRUD operations

**Files**: Config, Controllers, Views

---

### 2. **Warehouse Module** (`Modules/Warehouse/`)
**Purpose**: Warehouse & chemical inventory management  
**Controllers**:
- `Home.php` - Warehouse dashboard
- `Chemicals.php` - Chemical management
- `ChemicalWarehouses.php` - Warehouse stock management

**Models**:
- `ChemicalModel.php` - Chemical master data
- `ChemicalWarehouseModel.php` - Warehouse stock tracking

**Migrations** (5 migrations):
- `2026-12-09-140400_CreateChemicalWarehouseTables.php`
- `2026-12-09-142500_CreateChemicalWarehousePeriodBalances.php`
- `2026-12-09-143500_AddPeriodForeignKeyToChemicalStockMovements.php`
- `2026-12-09-144500_AddChemicalStockAllocationAndTransferFields.php`
- `2026-12-09-150000_CreateChemicalWarehouseFormulationAllocations.php`
- `2026-12-10-110500_ExpandChemicalMovementPurpose.php`

---

### 3. **ChemicalMaster Module** (`Modules/ChemicalMaster/`)
**Purpose**: Chemical product master data management  
**Features**:
- Chemical product catalog
- Unit conversions (KG conversion factors)
- Global unit conversion mappings

**Models**: (Integrated with Warehouse)

**Migrations** (4 migrations):
- `2026-12-09-023000_CreateChemicalsTable.php`
- `2026-12-10-091000_AddChemicalKgConversionFactor.php`
- `2026-12-10-092000_CreateChemicalUnitConversions.php`
- `2026-12-10-093000_MakeChemicalUnitConversionsGlobal.php`

---

### 4. **Accounting Module** (`Modules/Accounting/`)
**Purpose**: Accounting periods management  
**Controllers**:
- `AccountingPeriods.php` - Manage accounting periods

**Models**:
- `AccountingPeriodModel.php` - Accounting period data

**Migrations**: Via `app/Database/Migrations/`

---

### 5. **AccountingPeriods Module** (`Modules/AccountingPeriods/`)
**Purpose**: Accounting period operations  
**Controllers**: Dashboard/home view  
**Status**: Minimal implementation

---

### 6. **HRM Module** (`Modules/HRM/`)
**Purpose**: Human Resource Management  
**Controllers**:
- `Home.php` - HRM dashboard

**Migrations**: Available  
**Status**: Foundational structure in place

---

### 7. **Inventory Module** (`Modules/Inventory/`)
**Purpose**: Inventory management  
**Controllers**:
- `Home.php` - Inventory dashboard

**Migrations**: Available  
**Status**: Foundational structure in place

---

### 8. **Production Module** (`Modules/Production/`)
**Purpose**: Production & manufacturing  
**Controllers**:
- `Home.php` - Production dashboard

**Migrations**: Available  
**Status**: Foundational structure in place

---

## 📊 Database

### Core Tables (from migrations)

#### Users Table
```sql
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) UNIQUE NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(255),
  phone VARCHAR(20),
  role ENUM('admin','manager','user') DEFAULT 'user',
  status ENUM('active','inactive','suspended') DEFAULT 'active',
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_username (username),
  INDEX idx_email (email),
  INDEX idx_role (role),
  INDEX idx_status (status)
);
```

#### Accounting Periods Table
- Defined in migration: `2026-12-09-021500_CreateAccountingPeriodsTable.php`

#### Chemicals Table
- Core product master data
- Fields: ID, name, code/part number, units, conversion factors
- Defined in: `Modules/ChemicalMaster/Database/Migrations/`

#### Warehouse Tables
- `chemical_warehouses` - Warehouse stock levels
- `chemical_warehouse_period_balances` - Period-based balances
- `chemical_stock_movements` - Stock movement history
- `chemical_warehouse_formulation_allocations` - Allocations for formulations

#### Unit Conversions Table
- `chemical_unit_conversions` - Global unit conversion mappings

### SQL Setup Files
- `database_setup.sql` - Initial database setup
- `erp_system.sql` - Complete database dump/schema

---

## 🔐 Configuration

### Environment File (`.env`)
```
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

# Database
database.default.hostname = localhost
database.default.database = erp_system
database.default.username = root
database.default.password = [encrypted]
database.default.DBDriver = MySQLi
database.default.port = 3306

# ERP Custom Settings
erp.appName = "ERP System"
erp.appTagline = "Kelola seluruh proses bisnis perusahaan Anda"
erp.logo = "assets/img/logo-regency.png"
erp.partialNavigation = true
erp.allowRegistration = false
erp.lockTimeout = 900
erp.lockWarning = 30
erp.lockGrace = 90
erp.unlockMaxAttempts = 5
```

### Key Configuration
- **Framework**: CodeIgniter 4
- **PHP Version**: ^8.2
- **Database**: MySQL/MariaDB
- **Frontend**: Bootstrap 5, DataTables
- **Session Handler**: File-based (writable directory)

---

## 📦 Dependencies

### Composer (PHP)
- `codeigniter4/framework: ^4.7`
- `phpoffice/phpspreadsheet: ^5.12.0`

### Development Dependencies
- `fakerphp/faker: ^1.9`
- `phpunit/phpunit: ^10.5.16`
- `mikey179/vfsstream: ^1.6`

### NPM (Node.js)
- `datatables.net-fixedheader: 4.0.6`
- `datatables.net-fixedheader-bs5: 4.0.6`

---

## 🛠️ Common Commands

```bash
# Server
php spark serve                          # Start development server

# Database
php spark migrate                        # Run migrations
php spark migrate:status                 # Check migration status
php spark migrate:refresh                # Refresh database (WARNING: loses data)
php spark db:seed AdminSeeder            # Seed default admin user

# Generate (CodeIgniter)
php spark make:model ModelName           # Create new model
php spark make:controller ControllerName # Create new controller
php spark make:migration MigrationName   # Create new migration

# Testing
php phpunit                              # Run unit tests
php spark test                           # Run tests
```

---

## 🔑 Default Credentials (After Seeding)

| Username | Password  | Role    |
|----------|-----------|---------|
| admin    | admin123  | Admin   |
| manager  | manager123| Manager |

---

## 🗂️ File Structure Summary

| Directory | Purpose |
|-----------|---------|
| `app/` | Core application logic |
| `Modules/` | Modular feature set (8 modules) |
| `public/` | Web-accessible public files |
| `vendor/` | Composer packages |
| `writable/` | Logs, cache, sessions (requires write permissions) |
| `tests/` | Unit & feature tests |
| `build/` | Build output |

---

## 🔗 Key Entry Points

| Path | Purpose |
|------|---------|
| `public/index.php` | Application entry point |
| `app/Config/Routes.php` | Route definitions |
| `.env` | Environment configuration |
| `spark` | CodeIgniter CLI tool |

---

## 📝 Routes Overview

### Authentication
- `GET /auth/login` - Login page
- `POST /auth/processLogin` - Process login
- `GET /auth/register` - Register page
- `POST /auth/processRegister` - Process registration
- `GET /auth/logout` - Logout

### Dashboard & Core
- `GET /dashboard` - Dashboard
- `GET /` - Home page

### User Management
- `GET /user` - User list
- `GET /user/create` - Create user form
- `POST /user/store` - Store new user
- `GET /user/edit/{id}` - Edit form
- `POST /user/update/{id}` - Update user
- `GET /user/delete/{id}` - Delete user

### Modular Routes
- Module routes defined in respective `Config/Routes.php` files

---

## 🚀 Setup & Installation

1. **Database Setup**
   ```bash
   mysql -u root -p
   CREATE DATABASE erp_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. **Configure Environment**
   - Update `.env` with database credentials

3. **Install Dependencies**
   ```bash
   composer install
   npm install
   ```

4. **Run Migrations**
   ```bash
   php spark migrate
   ```

5. **Seed Data (Optional)**
   ```bash
   php spark db:seed AdminSeeder
   ```

6. **Start Server**
   ```bash
   php spark serve
   ```

---

## 📈 Development Status

| Module | Status | Completeness |
|--------|--------|--------------|
| User | ✅ Core Complete | 90% |
| Warehouse | ✅ Moderate | 70% |
| ChemicalMaster | ✅ Moderate | 70% |
| Accounting | ✅ Basic | 40% |
| HRM | 🟡 Foundation | 20% |
| Inventory | 🟡 Foundation | 20% |
| Production | 🟡 Foundation | 20% |
| AccountingPeriods | 🟡 Foundation | 15% |

---

## 🔐 Security Features

- ✅ CSRF Protection (enabled by default)
- ✅ Password Hashing (Bcrypt)
- ✅ Session Management
- ✅ Role-based Access Control (Admin, Manager, User)
- ✅ User Status Tracking (Active, Inactive, Suspended)
- ✅ Login Activity Tracking

---

## 📋 Notes & Next Steps

### Production Readiness
- [ ] Update `.env` to `CI_ENVIRONMENT = production`
- [ ] Configure encryption key
- [ ] Use strong database passwords
- [ ] Restrict database user permissions
- [ ] Enable HTTPS
- [ ] Set up proper file permissions (writable directory)

### Planned Features
- [ ] Product Management
- [ ] Sales & Orders
- [ ] Purchase Orders
- [ ] Financial Reports
- [ ] API REST
- [ ] Email Notifications
- [ ] File Upload & Export
- [ ] Permission Management
- [ ] Audit Log

---

## 🆘 Support & Troubleshooting

### Database Connection Error
- Verify MySQL service is running
- Confirm database `erp_system` exists
- Check `.env` credentials

### Migration Error
```bash
php spark migrate:status        # Check migration status
php spark migrate:refresh       # Reset migrations (careful!)
```

### Session/Writable Directory
```bash
chmod -R 755 writable/          # Unix/Linux
# Windows: Right-click → Properties → Security → Advanced → Edit permissions
```

---

## 📄 License

MIT License - See LICENSE file

---

**Generated**: 2026-12-10  
**Index Version**: 1.0
