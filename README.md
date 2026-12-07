# Afdhol Bekam & Therapy - Aplikasi Resepsionis

## Langkah Menjalankan

1. **Prasyarat**:
   - PHP 8.2+ dengan ekstensi `pdo_pgsql` dan `pgsql` aktif di `php.ini`.
   - PostgreSQL 15+.

2. **Konfigurasi Lingkungan (`.env`)**:
   Salin `.env.example` menjadi `.env` dan sesuaikan `DATABASE_URL` (user, password, host, port `5432`, nama database), `INITIAL_PASSWORD`.

3. **Siapkan Database PostgreSQL**:
   **Inisialisasi database kosong dengan migrasi & seed**:
     ```bat
     php scripts/migrate.php
     php scripts/seed_passwords.php
     ```

4. **Jalankan Server PHP**:
   ```bat
   php -S localhost:8000 -t public
   ```
   
5. **Akun Login**:
   - **Admin**: `081111111111`
   - **Resepsionis**: `082222222222`
