# NGAPAIN — Sistem Informasi Manajemen Tugas Berbasis Web

**Versi:** 1.1  
**Konsep Desain:** Minimalist Glassmorphism  
**Stack:** PHP Native, MySQL (PDO), HTML5, CSS3, JavaScript

---

## 1. Deskripsi Aplikasi

**Ngapain** adalah aplikasi manajemen tugas (*to-do list*) berbasis web yang dirancang untuk membantu mahasiswa, pelajar, pekerja, maupun pengguna umum dalam mencatat, mengelompokkan, dan memantau progres penyelesaian tugas pribadi secara terstruktur.

Aplikasi ini menerapkan arsitektur **multi-user** sehingga setiap pengguna memiliki data profil, kategori, dan tugas yang terisolasi satu sama lain. Seluruh logika backend dibangun menggunakan **PHP Native** dengan pola modular sederhana dan **MySQL** melalui **PDO prepared statements**, tanpa menggunakan framework backend maupun frontend.

---

## 2. Teknologi yang Digunakan

| Teknologi | Peran dalam Aplikasi |
|---|---|
| PHP Native | Logika backend, autentikasi session, validasi, dan operasi CRUD |
| MySQL / MariaDB | Penyimpanan data relasional (`ngapain_db`) |
| PDO (PHP Data Objects) | Koneksi database aman dengan *prepared statements* |
| HTML5 | Struktur halaman semantik |
| CSS3 | Styling, sistem warna, layout responsif, dan efek *Glassmorphism* |
| JavaScript (Vanilla) | Interaksi UI (modal, konfirmasi hapus, dropdown akun, drawer mobile) |
| Ikon SVG (gaya Lucide) | Ikon antarmuka konsisten secara lokal tanpa ketergantungan eksternal |
| XAMPP | Lingkungan pengembangan lokal (Apache & MySQL) |

---

## 3. Fitur Utama

1. **Autentikasi Multi-User**
   - Registrasi mandiri dengan validasi email unik, kecocokan password, dan hashing `password_hash()`.
   - Login dengan `password_verify()`, PHP Session, dan `session_regenerate_id(true)`.
   - Logout via POST yang menghancurkan session.
   - Isolasi data penuh berbasis `user_id` dari session serta proteksi CSRF token pada seluruh form perubahan data.
2. **Dashboard**
   - Sapaan personal dan tanggal aktif (`Asia/Jakarta`).
   - 5 Kartu Statistik: *Total Active Tasks*, *Pending Tasks*, *In Progress Tasks*, *Completed Tasks*, dan *Overdue Tasks*.
   - **Deadline Reminder** otomatis saat Dashboard dibuka (mengecualikan tugas *Completed* dan tugas tanpa deadline).
   - **Active Tasks Preview** dengan pengurutan SQL (*Newest* dan *Nearest Deadline*, tugas tanpa deadline ditempatkan di bawah).
   - Tombol *Add New Task* untuk penambahan cepat.
3. **My Tasks**
   - Pemisahan jelas antara **Active Tasks** (*Pending*, *In Progress*) dan **Completed Tasks** (*Completed*).
   - CRUD penuh: Create, Read (modal detail), Update, dan Delete dengan konfirmasi.
   - Pencarian judul tugas menggunakan SQL `LIKE` (*case-insensitive*) yang dapat digabungkan dengan sorting.
4. **Categories**
   - CRUD kategori milik masing-masing pengguna.
   - Penanganan relasi aman saat menghapus kategori yang masih dipakai oleh tugas (pengguna memilih memindahkan tugas ke kategori lain atau mengosongkan kategori tugas menjadi *Tanpa Kategori*).
5. **Profile**
   - Pembaruan nama lengkap, email, dan pengubahan password dengan verifikasi password saat ini.

---

## 4. Struktur Folder

```text
Ngapain/
│
├── config/
│   ├── .htaccess
│   └── database.php
│
├── includes/
│   ├── .htaccess
│   ├── auth.php
│   ├── functions.php
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── script.js
│   └── images/
│
├── auth/
│   └── auth.php
│
├── database/
│   ├── ngapain_db.sql
│   └── seeder.sql
│
├── dashboard.php
├── tasks.php
├── categories.php
├── profile.php
├── index.php
└── README.md
```

---

## 5. Persyaratan Instalasi

- **XAMPP** (PHP 8.0+ disarankan, MySQL / MariaDB, Apache)
- Ekstensi PHP aktif: `pdo_mysql`, `mbstring` (aktif secara default di XAMPP)
- Browser modern (Chrome, Edge, Firefox, atau Safari)

---

## 6. Cara Menjalankan dengan XAMPP

1. Salin atau letakkan folder proyek ini ke direktori `htdocs` XAMPP (misalnya `C:\xampp\htdocs\Ngapain` atau `D:\xampp\htdocs\Ngapain`).
2. Buka **XAMPP Control Panel**, lalu jalankan modul **Apache** dan **MySQL**.
3. Pastikan konfigurasi koneksi di `config/database.php` sesuai dengan kredensial MySQL Anda (default XAMPP: host `127.0.0.1`, user `root`, password kosong `""`).
4. Buat database, impor skema, dan jalankan seeder sesuai langkah di bawah.
5. Buka browser dan akses:
   ```text
   http://localhost/Ngapain/
   ```
   *(Atau jalankan langsung dengan PHP built-in server dari root folder proyek: `php -S localhost:8000`, lalu buka `http://localhost:8000/`)*

---

## 7. Cara Membuat Database

Anda dapat membuat database `ngapain_db` melalui **phpMyAdmin** atau **MySQL CLI**:

- **Melalui phpMyAdmin:**
  1. Buka `http://localhost/phpmyadmin`.
  2. Klik **New** / **Baru**, isi nama database `ngapain_db` dengan *collation* `utf8mb4_unicode_ci`, lalu klik **Create**.
  *(Catatan: file `database/ngapain_db.sql` juga sudah menyertakan perintah `CREATE DATABASE IF NOT EXISTS ngapain_db`.)*

---

## 8. Cara Import SQL

### Melalui phpMyAdmin
1. Pilih database `ngapain_db` (atau buka tab **Import** langsung di phpMyAdmin).
2. Klik **Choose File** dan pilih `database/ngapain_db.sql`.
3. Klik **Import** / **Go**.
4. Pastikan 3 tabel utama (`users`, `categories`, `tasks`) berhasil dibuat.

### Melalui Terminal / CMD (XAMPP)
```powershell
Get-Content "database\ngapain_db.sql" -Raw | mysql -u root
```

---

## 9. Cara Menjalankan Seeder

File `database/seeder.sql` bersifat **idempoten** (aman dijalankan ulang tanpa menduplikasi akun, kategori, atau tugas demo).

### Melalui phpMyAdmin
1. Pilih database `ngapain_db`.
2. Buka tab **Import**, pilih file `database/seeder.sql`, lalu klik **Import** / **Go**.

### Melalui Terminal / CMD (XAMPP)
```powershell
Get-Content "database\seeder.sql" -Raw | mysql -u root
```

---

## 10. Akun Demo

Seluruh akun dummy di `database/seeder.sql` menggunakan password yang sama (disimpan menggunakan hash bcrypt):

| Nama | Email | Password |
|---|---|---|
| Budi Santoso | `budi@ngapain.test` | `password123` |
| Siti Rahmawati | `siti@ngapain.test` | `password123` |
| Andi Pratama | `andi@ngapain.test` | `password123` |

---

## 11. Screenshot Aplikasi

Untuk keperluan dokumentasi tugas dan penyusunan jurnal ilmiah, simpan tangkapan layar pada folder `assets/images/` dan tautkan di bagian ini setelah pengambilan gambar pada browser:

- Halaman Login & Register (`assets/images/auth-page.png`)
- Halaman Dashboard Desktop 1440px (`assets/images/dashboard-desktop.png`)
- Halaman My Tasks & Modal CRUD (`assets/images/tasks-page.png`)
- Halaman Categories & Dialog Penanganan Relasi (`assets/images/categories-page.png`)
- Tampilan Responsif Mobile 390px / 360px (`assets/images/mobile-view.png`)

---

## Dokumentasi Pendukung Jurnal

**Judul Jurnal:**  
*"Perancangan dan Implementasi Sistem Informasi Manajemen Tugas Berbasis Web Menggunakan PHP Native dan MySQL."*

### Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ CATEGORIES : "memiliki"
    USERS ||--o{ TASKS : "memiliki"
    CATEGORIES ||--o{ TASKS : "mengelompokkan"

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        timestamp created_at
    }

    CATEGORIES {
        int id PK
        int user_id FK
        varchar category_name
        timestamp created_at
    }

    TASKS {
        int id PK
        int user_id FK
        int category_id FK
        varchar title
        text description
        enum priority
        enum status
        date deadline
        timestamp created_at
        timestamp updated_at
    }
```

### Aturan Relasi Database
- `users` → `categories`: One-to-Many (`ON DELETE CASCADE`)
- `users` → `tasks`: One-to-Many (`ON DELETE CASCADE`)
- `categories` → `tasks`: One-to-Many (`ON DELETE SET NULL`), serta validasi transaksi di backend untuk memindahkan tugas atau mengosongkan `category_id` sebelum kategori dihapus.

### Hasil Pengujian Black Box (Aktual via HTTP & MySQL)

Pengujian otomatis melalui HTTP terhadap server PHP lokal dan database `ngapain_db` menghasilkan status berikut:

| No. | Skenario Pengujian | Hasil Aktual | Status |
|---|---|---|---|
| 1 | Registrasi akun baru | Akun tersimpan dengan `password_hash()` dan diarahkan ke Login | Lulus |
| 2 | Email duplikat | Registrasi ditolak dengan pesan kesalahan | Lulus |
| 3 | Login valid | Berhasil masuk Dashboard dengan `session_regenerate_id(true)` | Lulus |
| 4 | Login invalid | Pesan kesalahan muncul dan akses ditolak | Lulus |
| 5 | Logout | Session dihancurkan; akses ulang Dashboard diarahkan ke Login | Lulus |
| 6 | Create Task | Tugas baru tersimpan di database | Lulus |
| 7 | Read Task | Tugas tampil pada daftar sesuai kepemilikan pengguna | Lulus |
| 8 | Update Task | Perubahan data tersimpan; status *Completed* berpindah ke bagian *Completed Tasks* | Lulus |
| 9 | Delete Task | Tugas terhapus dari database | Lulus |
| 10 | Create Category | Kategori baru tersimpan dan dapat digunakan pada tugas | Lulus |
| 11 | Search | Pencarian `LIKE` *case-insensitive* menyaring judul tugas dengan tepat | Lulus |
| 12 | Sorting | *Nearest Deadline* mengurutkan deadline terdekat dengan nilai `NULL` di posisi terbawah | Lulus |
| 13 | Deadline Reminder | Pesan pengingat sesuai seluruh kondisi tanggal pada zona waktu `Asia/Jakarta` | Lulus |
| 14 | Multi-user | Pengguna lain tidak dapat mengubah atau menghapus tugas milik pengguna berbeda | Lulus |
| 15 | Responsive UI | Aturan media query untuk 1440px, 1366px, 768px, 390px, dan 360px telah diterapkan di CSS; perlu verifikasi visual langsung di browser | Belum diuji di browser |

