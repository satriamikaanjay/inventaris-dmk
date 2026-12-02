# Inventaris DMK – Web (Laravel)

Aplikasi web manajemen inventaris aset dan stok untuk DMK (role Master Admin, Admin cabang, dan User). Web ini juga menyediakan REST API yang dipakai aplikasi mobile Android.

## Kebutuhan

- Git
- [Laragon](https://laragon.org/) (Apache + MySQL), atau XAMPP
- PHP **8.3** atau lebih baru
- Composer
- Node.js + npm

## Langkah Mengambil dan Menjalankan Project

1. **Clone**

   Dari branch web (`Satria-(masteradmin)` atau `Naila-(Admin)`):

   ```bash
   git clone -b "Satria-(masteradmin)" --single-branch https://github.com/satriamikaanjay/inventaris-dmk.git INVENTARIS-DMK
   cd INVENTARIS-DMK
   ```

   Dari branch `main` (web ada di folder `website/`):

   ```bash
   git clone https://github.com/satriamikaanjay/inventaris-dmk.git
   cd inventaris-dmk/website
   ```

   Disarankan taruh di `C:\laragon\www\INVENTARIS-DMK`.

2. **Install dependensi**

   ```bash
   composer install
   npm install
   ```

3. **Siapkan `.env`**

   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

   Lalu cek bagian database di `.env`:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inventaris_dmk
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Buat database** bernama `inventaris_dmk` di MySQL (lewat HeidiSQL/phpMyAdmin di Laragon).

5. **Migrasi dan seed data awal**

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

   Akun awal dibuat oleh seeder di `database/seeders/` (misalnya `MasterAdminSeeder.php` dan `UserSeeder.php`). **Segera ganti password default setelah login pertama.**

6. **Build aset frontend**

   ```bash
   npm run build
   ```

   Saat mengembangkan tampilan, pakai `npm run dev`.

7. **Jalankan aplikasi**

   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Buka http://127.0.0.1:8000. Opsi `--host=0.0.0.0` diperlukan supaya HP (aplikasi mobile) bisa mengakses server di jaringan Wi-Fi yang sama. Alternatifnya, pakai Apache Laragon dan buka `http://localhost/INVENTARIS-DMK/public`.

## Menjalankan Test

```bash
php artisan test --compact
```

## Masalah Umum

| Masalah | Solusi |
| --- | --- |
| `Unable to locate file in Vite manifest` | Jalankan `npm run build` atau `npm run dev`. |
| Error `APP_KEY` / `No application encryption key` | Jalankan `php artisan key:generate`. |
| Gambar/foto tidak muncul | Jalankan `php artisan storage:link`. |
| Tidak bisa konek database | Pastikan MySQL Laragon aktif dan nama database di `.env` sesuai. |
| HP tidak bisa akses server | Jalankan `artisan serve` dengan `--host=0.0.0.0`, dan pastikan HP satu Wi-Fi dengan laptop. |

## Struktur Branch

| Branch | Isi |
| --- | --- |
| `main` | Gabungan: folder `website/` (web) dan `mobile/` (Android) |
| `Satria-(masteradmin)` | Web (Laravel), versi terbaru |
| `Naila-(Admin)` | Web (Laravel), disamakan dengan branch Satria |
| `Dewi-(user-mobile)` | Aplikasi mobile Android |
