# Virtual FitCheck — AI Virtual Try-On Pakaian Marketplace

> **Status Proyek:** 🚧 **In Progress (Dalam Pengembangan)**  
> **Fase 1 (MVP Inti):** Selesai & terverifikasi lokal  
> **Fase 2 (Peningkatan Produk & Kolaborasi Git):** Sedang berjalan

**Virtual FitCheck** adalah aplikasi web Virtual Try-On berbasis **Laravel 12**, **MySQL (XAMPP)**, **Blade + Bootstrap 5**, **HTML5 Camera API**, dan **Replicate IDM-VTON API** (dilengkapi mode *fallback* Canvas 2D lokal) untuk membantu pembeli mencocokkan pakaian dari berbagai marketplace (*Shopee, Tokopedia, TikTok Shop, Lazada*) sebelum membeli.

---

## Tim Pengembang & Pembagian Branch

| Anggota | GitHub | Branch Kerja | Lingkup Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| **Nizar** *(Admin Repo)* | `NizarAR1` / `NizarA12` | `latihan-nizar` | Manajemen repo & kolaborator, setup Laravel, Master Layout & Partials Blade, Modul Pengguna (`PenggunaController`), `README.md` & `docs/` |
| **Rafli** | `rafli-rohman` | `latihan-rafli` | Modul Pakaian & Kategori (`PakaianController`, `KategoriController`), unggah gambar marketplace, relasi `N:M`, filter & statistik |
| **Gaza Al Aqsho** | `Gazash19` | `latihan-gazash` | Modul SesiCoba (`SesiCobaController`), studio kamera & Canvas 2D, integrasi Replicate IDM-VTON API, serta UX studio |

> **Aturan Kolaborasi Git:** Dilarang push langsung ke `main`. Kerjakan di branch masing-masing (`latihan-*`), lalu buka **Pull Request** menuju `main` untuk direview minimal 1 rekan tim.

---

## Fitur yang Sudah Tersedia (Fase 1 MVP)

1. **Studio Kamera & AI Virtual Try-On (`/`, `/sesi-coba`)**
   - Akses kamera langsung di browser (`navigator.mediaDevices.getUserMedia`) dengan kontrol nyalakan/matikan dan mode cermin (*mirror*).
   - Alternatif unggah foto tubuh sementara apabila perangkat demo tidak memiliki webcam.
   - Pratinjau overlay pakaian real-time dengan kontrol ukuran, posisi horizontal/vertikal, serta sakelar **Auto-Blend (`multiply`)**.
   - Integrasi **Replicate IDM-VTON API** (aktif otomatis jika `REPLICATE_API_TOKEN` diisi di `.env`), dengan *fallback* otomatis ke komposisi **Canvas 2D lokal**.
   - Tabel riwayat sesi try-on lengkap dengan tautan profil, badge kategori, thumbnail foto kamera asli, hasil try-on, status mode, dan catatan kecocokan.

2. **Katalog Baju Marketplace (`/pakaian`)**
   - Unggah foto baju (`png`, `jpg`, `jpeg`, `webp`, maks 4 MB) ke `storage/app/public/baju`.
   - Pelabelan multi-kategori (`Many-to-Many` melalui tabel pivot `pakaian_kategori` dengan `sync()`).
   - Filter berdasarkan sumber marketplace (`Shopee`, `Tokopedia`, `TikTok Shop`, `Lazada`) dan ringkasan statistik katalog (total baju & rata-rata harga).

3. **Master Kategori (`/kategori`)**
   - Daftar master kategori gaya pakaian (`Kemeja`, `Jaket`, `Hoodie`, `Casual`, `Formal`, dll.) beserta agregasi jumlah pakaian terkait (`withCount('pakaian')`).
   - Formulir penambahan kategori baru.

4. **Manajemen Pengguna (`/pengguna`, `/pengguna/{id}`)**
   - Daftar pengguna terurut abjad (`orderBy`) dengan statistik jumlah pakaian dan sesi coba (`withCount(['pakaian', 'sesiCoba'])`).
   - Halaman detail profil dengan *eager loading* bersarang (`Pengguna::with('sesiCoba.pakaian.kategori')`).

---

## Roadmap Lanjutan (Fase 2 — Masih Progress)

- [ ] **CRUD Lengkap (Update & Delete):** Fitur ubah dan hapus pada data pakaian, kategori, pengguna, dan riwayat sesi coba beserta pembersihan file lama di storage.
- [ ] **Autentikasi & Otorisasi:** Sistem Login & Register agar tiap pengguna hanya dapat mengelola katalog dan riwayat miliknya sendiri.
- [ ] **Pengalaman AI Try-On Penuh:** Aktivasi token live `REPLICATE_API_TOKEN`, tombol unduh hasil try-on, dan perbandingan visual *Before–After*.
- [ ] **Optimasi UI/UX Mobile:** Penyempurnaan tata letak responsif pada perangkat smartphone.
- [ ] **Kolaborasi GitHub:** Sinkronisasi PR antar branch (`latihan-nizar`, `latihan-rafli`, `latihan-gazash`) ke `main`.

---

## Arsitektur Database (`virtual_fit`)

Aplikasi menggunakan 5 tabel utama (skema DBML tersedia di [docs/erd.dbml](docs/erd.dbml)):
- `pengguna` — data master pengguna & peran (`user` / `admin`)
- `kategori` — master kategori gaya pakaian
- `pakaian` — katalog baju marketplace (`1:N` dari `pengguna`)
- `pakaian_kategori` — tabel pivot `N:M` antara `pakaian` dan `kategori`
- `sesi_coba` — riwayat hasil virtual try-on (`1:N` dari `pengguna` dan `pakaian`)

---

## Panduan Menjalankan di Lokal (XAMPP)

```bash
# 1. Install dependensi
composer install

# 2. Siapkan environment
cp .env.example .env
php artisan key:generate

# 3. Pastikan Apache/MySQL XAMPP aktif dan buat database `virtual_fit`
#    (opsional) isi REPLICATE_API_TOKEN= di file .env untuk mode AI live

# 4. Jalankan migrasi dan data awal
php artisan migrate --seed
php artisan storage:link

# 5. Jalankan server pengembangan
php artisan serve
```

Akses aplikasi melalui **`http://127.0.0.1:8000`** *(origin aman yang mendukung HTML5 Camera API)*.

### Menjalankan Pengujian Otomatis
```bash
php artisan test
```
