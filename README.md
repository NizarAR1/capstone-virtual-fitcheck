
# Virtual FitCheck — Web Aplikasi AI Virtual Try-On

Proyek Capstone Mata Kuliah Pemrograman Berbasis Platform. Aplikasi memungkinkan pengguna mengunggah gambar baju dari marketplace, mengelompokkannya ke berbagai kategori, dan mencobanya secara virtual melalui kamera perangkat.

## Pembagian Tim & Modul Capstone
| Anggota | Username GitHub | Branch Git | Entitas & Controller | Tanggung Jawab Utama |
| :--- | :--- | :--- | :--- | :--- |
| Nizar (Admin Repo) | `NizarAR1` / `NizarA12` | `latihan-nizar` | `Pengguna` (`PenggunaController`) | Setup Laravel, Master Layout Blade, manajemen pengguna & riwayat detail relasi |
| Rafli | `rafli-rohman` | `latihan-rafli` | `Pakaian`, `Kategori` (`PakaianController`, `KategoriController`) | Unggah katalog baju marketplace, relasi Many-to-Many kategori, filter & agregasi |
| Gazash | `Gazash19` | `latihan-gazash` | `SesiCoba` (`SesiCobaController`) | Studio kamera Virtual Try-On, integrasi API AI IDM-VTON, penyimpanan sesi |

## Struktur Folder
- `docs/` — Dokumen analisis kebutuhan dan diagram ERD (`analisis-kebutuhan.md`).
- `capstone/` — Proyek utama Laravel 12 + MySQL.

## Cara Menjalankan Proyek
1. Clone repository: `git clone https://github.com/NizarAR1/capstone-virtual-fitcheck.git`
2. Masuk ke folder aplikasi: `cd capstone-virtual-fitcheck/capstone`
3. Instal dependensi: `composer install`
4. Salin `.env.example` menjadi `.env`, buat database kosong `virtual_fit` di phpMyAdmin XAMPP, atur `DB_CONNECTION=mysql` dan `DB_DATABASE=virtual_fit`, lalu jalankan:
   ```bash
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
=======

