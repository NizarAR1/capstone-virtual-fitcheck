# Virtual FitCheck https://colab.research.google.com/drive/1qC_LfyEQHNoFv07kAYZ-85MjP4HdaxOn?usp=sharing

https://7316184e940640eced.gradio.live

Virtual FitCheck adalah aplikasi web untuk mengelola katalog pakaian dan mencoba pakaian secara virtual melalui kamera browser. Proyek ini dibuat sebagai Capstone Mata Kuliah Pemrograman Berbasis Platform.

## Fitur

- Mengelola data pengguna dan melihat riwayat sesi coba setiap pengguna.
- Menambahkan kategori pakaian dan menghubungkannya dengan pakaian.
- Mengunggah katalog pakaian, menyimpan sumber marketplace, tautan produk, dan harga, serta memfilter katalog berdasarkan marketplace.
- Membuka kamera browser, mengatur posisi dan ukuran gambar pakaian sebagai overlay, lalu menyimpan foto dan hasil pratinjau ke riwayat.

> **Catatan:** Fitur try-on saat ini menggunakan overlay gambar pada canvas browser. Integrasi layanan AI eksternal seperti IDM-VTON belum tersedia.

## Teknologi

- PHP 8.2+
- Laravel 12
- MySQL
- Node.js dan npm untuk aset frontend

## Persiapan

Pastikan PHP, Composer, Node.js/npm, dan MySQL sudah terpasang. Buat database kosong bernama `virtual_fit`, lalu jalankan dari root repository:

```bash
git clone https://github.com/NizarAR1/capstone-virtual-fitcheck.git
cd capstone-virtual-fitcheck
git switch latihan-nizar
cd capstone
composer install
```

Salin file konfigurasi contoh:

```bash
cp .env.example .env
```

Di Windows PowerShell, gunakan:

```powershell
Copy-Item .env.example .env
```

Atur koneksi database di `.env` sesuai konfigurasi MySQL lokal:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=virtual_fit
DB_USERNAME=root
DB_PASSWORD=
```

Kemudian siapkan aplikasi dan aset frontend:

```bash
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Izinkan akses kamera di browser saat menggunakan fitur try-on. Kamera biasanya hanya dapat diakses melalui `localhost` atau koneksi HTTPS.

## Halaman aplikasi

| URL | Kegunaan |
| :--- | :--- |
| `/` | Studio dan riwayat sesi coba |
| `/pengguna` | Daftar dan penambahan pengguna |
| `/kategori` | Daftar dan penambahan kategori |
| `/pakaian` | Katalog pakaian dan filter marketplace |
| `/sesi-coba` | Studio try-on dan riwayat sesi |

## Struktur proyek

- `capstone/` — aplikasi Laravel, termasuk controller, model, migration, route, dan tampilan Blade.
- `resources/` — resource tampilan pendukung yang ada di root repository.

## Menjalankan pengujian

Dari folder `capstone/`, jalankan:

```bash
php artisan test
```

## Tim

| Anggota | GitHub | Branch | Fokus |
| :--- | :--- | :--- | :--- |
| Nizar (Admin Repo) | [NizarAR1](https://github.com/NizarAR1) | `latihan-nizar` | Setup Laravel, layout, pengguna, dan riwayat |
| Rafli | [rafli-rohman](https://github.com/rafli-rohman) | `latihan-rafli` | Katalog pakaian dan kategori |
| Gazash | [Gazash19](https://github.com/Gazash19) | `latihan-gazash` | Studio kamera dan sesi coba |
