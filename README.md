# Afdhol Bekam & Therapy - Aplikasi Resepsionis (PHP Native)

Versi **PHP Native** (tanpa framework & tanpa Composer) dari aplikasi resepsionis klinik, menggunakan skema dan database PostgreSQL yang sama dengan `receptweb-main`.

## Langkah Menjalankan

1. **Prasyarat**:
   - PHP 8.2+ dengan ekstensi `pdo_pgsql` dan `pgsql` aktif di `php.ini` (bisa dipasang via `winget install PHP.PHP.8.4` di Windows).
   - PostgreSQL 15+ (beserta `pg_restore` jika memakai opsi restore dump).

2. **Konfigurasi Lingkungan (`.env`)**:
   Salin `.env.example` menjadi `.env` (jika belum ada) dan sesuaikan `DATABASE_URL` (user, password, host, port `5432`, nama database), `INITIAL_PASSWORD`, serta `COMMISSION_PERCENT` bila diperlukan.

3. **Siapkan Database PostgreSQL**:
   - **Opsi A — Pulihkan dari backup (`database/database_backup.dump`)**:
     ```bat
     php scripts/restore_dump.php
     ```
     *(Membuat database secara otomatis jika belum ada, lalu memulihkan skema & data awal menggunakan `pg_restore`.)*
   - **Opsi B — Inisialisasi database kosong dengan migrasi & seed**:
     ```bat
     php scripts/migrate.php
     php scripts/seed_passwords.php
     ```

4. **Jalankan Server PHP**:
   ```bat
   php -S localhost:8000 -t public
   ```
   Buka `http://localhost:8000` di browser (otomatis diarahkan ke `/login`).

5. **Akun Login**:
   - **Admin**: `081111111111`
   - **Resepsionis**: `082222222222`
