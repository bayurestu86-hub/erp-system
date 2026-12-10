# ERP System - CodeIgniter 4

Aplikasi ERP System yang dibangun dengan framework CodeIgniter 4, dilengkapi dengan Authentication, User Management, dan Dashboard.

## Fitur Utama

✅ **Authentication System**
- Login dengan username dan password
- Registrasi user baru
- Password hashing dengan Bcrypt
- Session management

✅ **User Management**
- CRUD user (Create, Read, Update, Delete)
- Role management (Admin, Manager, User)
- User status (Active, Inactive, Suspended)
- Last login tracking

✅ **Dashboard**
- Summary statistik user
- Responsive design
- Bootstrap 5 UI

## Prerequisites

- PHP 8.0 atau lebih tinggi
- Composer
- MySQL 5.7 atau MariaDB 10.2+
- Git (opsional)

## Installation

### 1. Setup Database

Buat database baru di MySQL:

```bash
mysql -u root -p

CREATE DATABASE erp_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### 2. Konfigurasi Environment

File `.env` sudah dikonfigurasi dengan:
```
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = erp_system
database.default.username = root
database.default.password = 
database.default.DBDriver = MySQLi
database.default.port = 3306
```

**Sesuaikan password MySQL jika diperlukan di file `.env`**

### 3. Run Migration

Jalankan migration untuk membuat tabel:

```bash
php spark migrate
```

Output:
```
Running all new migrations...
  [Database\Migrations\2026-12-05-045203_CreateUsersTable] Batch ...
  [Database\Migrations\2026-12-09-021500_CreateAccountingPeriodsTable] Batch ...
```

Migration accounting periods membuat tabel `accounting_periods` untuk menu
**Akuntansi → Periode Akuntansi**. Data master kimia tersimpan di tabel
`chemicals` untuk submenu **Gudang → Master Kimia**.

### 4. Run Seeder (Opsional)

Tambahkan data user default:

```bash
php spark db:seed AdminSeeder
```

**Default Credentials:**
- Username: `admin` / Password: `admin123`
- Username: `manager` / Password: `manager123`

### 5. Jalankan Development Server

```bash
php spark serve
```

Server akan berjalan di: `http://localhost:8080`

## Project Structure

```
erp-system/
├── app/
│   ├── Controllers/
│   │   ├── Auth.php           # Authentication controller
│   │   ├── Dashboard.php      # Dashboard controller
│   │   ├── User.php           # User management controller
│   │   └── BaseController.php
│   ├── Models/
│   │   └── UserModel.php      # User model
│   ├── Views/
│   │   ├── layouts/
│   │   │   └── main.php       # Main layout template
│   │   ├── auth/
│   │   │   ├── login.php      # Login page
│   │   │   └── register.php   # Register page
│   │   ├── dashboard/
│   │   │   └── index.php      # Dashboard page
│   │   └── user/
│   │       ├── index.php      # User list
│   │       ├── create.php     # Create user form
│   │       └── edit.php       # Edit user form
│   ├── Database/
│   │   ├── Migrations/
│   │   │   └── CreateUsersTable.php
│   │   └── Seeds/
│   │       └── AdminSeeder.php
│   └── Config/
│       ├── Database.php
│       └── Routes.php
├── public/
├── vendor/
├── .env                        # Environment configuration
└── composer.json
```

## Routes

### Authentication Routes
- `GET  /auth/login` - Show login page
- `POST /auth/processLogin` - Process login
- `GET  /auth/register` - Show register page
- `POST /auth/processRegister` - Process registration
- `GET  /auth/logout` - Logout

### Dashboard Routes
- `GET /dashboard` - Dashboard page

### User Management Routes
- `GET  /user` - List all users
- `GET  /user/create` - Create user form
- `POST /user/store` - Store new user
- `GET  /user/edit/{id}` - Edit user form
- `POST /user/update/{id}` - Update user
- `GET  /user/delete/{id}` - Delete user

## User Roles

1. **Admin** - Akses penuh ke semua fitur
2. **Manager** - Akses ke beberapa fitur
3. **User** - Akses terbatas

## Database Schema

### Users Table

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

## Troubleshooting

### Database Connection Error
Pastikan:
1. MySQL service berjalan
2. Database `erp_system` sudah dibuat
3. Konfigurasi di `.env` sesuai

### Migration Error
```bash
# Reset migration (hati-hati, akan menghapus data)
php spark migrate:refresh

# Lihat status migration
php spark migrate:status
```

### Session Not Working
Pastikan folder `writable/` memiliki write permission:
```bash
chmod -R 777 writable/
```

## Development Commands

```bash
# Lihat semua command
php spark

# Generate model
php spark make:model ModelName

# Generate controller
php spark make:controller ControllerName

# Generate migration
php spark make:migration MigrationName

# Run tests
php phpunit
```

## Security Notes

⚠️ **Important for Production:**

1. Update file `.env`:
   - Set `CI_ENVIRONMENT = production`
   - Tambahkan strong `encryption.key`

2. Database:
   - Gunakan password yang kuat untuk user database
   - Restrict database user permissions

3. CSRF Protection:
   - Sudah enabled by default
   - Selalu gunakan `csrf_field()` di form

4. Password Hashing:
   - Menggunakan bcrypt
   - Jangan simpan password dalam plain text

## Next Steps (Fase Berikutnya)

Fitur yang dapat ditambahkan:
- [ ] Product Management
- [ ] Inventory Management
- [ ] Sales & Orders
- [ ] Purchase Orders
- [ ] Financial Reports
- [ ] API REST
- [ ] Email Notification
- [ ] File Upload & Export
- [ ] Permission Management
- [ ] Audit Log

## Support

Untuk pertanyaan atau issue, silahkan buat issue di repository.

## License

This project is open source.
