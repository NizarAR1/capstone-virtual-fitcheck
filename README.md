# Virtual FitCheck — AI Virtual Try-On Pakaian Marketplace

> **Repository:** https://github.com/NizarAR1/project-capstone-mau-tehko  
> **Status Proyek:** 🚧 **Dalam Tahap Pengembangan (In Progress)**  
> **Fase 1 (MVP Inti):** Selesai & terverifikasi lokal  
> **Fase 2 (Peningkatan UX Studio, CRUD & Kolaborasi Git):** Sedang berjalan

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

## Fitur yang Sudah Tersedia

1. **Studio Kamera & AI Virtual Try-On (`/`, `/sesi-coba`)**
   - Akses kamera langsung di browser (`navigator.mediaDevices.getUserMedia`) dengan kontrol nyalakan/matikan dan mode cermin (*mirror*).
   - Alternatif unggah foto tubuh dari galeri (termasuk *drag & drop* ke layar studio) atau menggunakan foto profil pengguna yang tersimpan.
   - Pratinjau overlay pakaian real-time: bisa digeser langsung di layar maupun diatur lewat slider ukuran, posisi X/Y, serta sakelar **Auto-Blend (`multiply`)**.
   - Integrasi **Replicate IDM-VTON API** (aktif otomatis jika `REPLICATE_API_TOKEN` diisi di `.env`, dengan pemetaan kategori otomatis dan opsi *fallback* Canvas 2D cepat) beserta indikator loading saat proses render berlangsung.
   - Perbandingan visual **Before–After** interaktif di pratinjau studio dan modal lookbook riwayat.
   - Lookbook riwayat sesi try-on lengkap dengan fitur **Unduh Hasil** (`GET /sesi-coba/{id}/download`), **Edit Catatan** (`PATCH /sesi-coba/{id}`), dan **Hapus Riwayat** (`DELETE /sesi-coba/{id}`) beserta pembersihan otomatis file gambar di storage publik.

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

## Roadmap & Progres Pengembangan (Fase 2)

- [x] **UX Studio, Before–After & Unduh Hasil:** Overlay loading render AI, geser baju langsung di viewport, slider *Before–After*, dan unduh hasil try-on.
- [x] **Update & Delete Riwayat Sesi Coba:** Edit catatan kecocokan dan hapus riwayat beserta pembersihan file lama di storage.
- [x] **Penyempurnaan UI/UX & Responsif Mobile:** Tampilan studio bersih, strip pilih baju visual, dan lookbook card responsif.
- [ ] **CRUD Lengkap Modul Lain (Update & Delete):** Fitur ubah dan hapus pada data pakaian, kategori, dan pengguna.
- [ ] **Autentikasi & Otorisasi:** Sistem Login & Register agar tiap pengguna hanya dapat mengelola katalog dan riwayat miliknya sendiri.
- [ ] **Pengujian Live Token AI:** Pengujian end-to-end dengan `REPLICATE_API_TOKEN` aktif pada environment demo.
- [ ] **Kolaborasi GitHub:** Sinkronisasi Pull Request antar branch (`latihan-nizar`, `latihan-rafli`, `latihan-gazash`) ke `main`.

---

## Daftar Endpoint Utama (`routes/web.php`)

| Method | Endpoint | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/` , `/sesi-coba` | Studio Virtual Try-On & Lookbook Riwayat |
| `POST` | `/sesi-coba` | Proses render AI / Canvas 2D fallback & simpan sesi |
| `GET` | `/sesi-coba/{sesiCoba}/download` | Unduh gambar hasil try-on |
| `PATCH` | `/sesi-coba/{sesiCoba}` | Perbarui catatan kecocokan sesi |
| `DELETE` | `/sesi-coba/{sesiCoba}` | Hapus sesi try-on & file gambar di storage |
| `GET` / `POST` | `/pakaian` | Katalog baju marketplace, filter & unggah baju |
| `GET` / `POST` | `/kategori` | Daftar master kategori & tambah kategori |
| `GET` / `POST` | `/pengguna`, `/pengguna/{id}` | Daftar pengguna, detail riwayat relasi & tambah pengguna |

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
# 1. Clone repository & install dependensi
git clone https://github.com/NizarAR1/project-capstone-mau-tehko.git
cd project-capstone-mau-tehko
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
