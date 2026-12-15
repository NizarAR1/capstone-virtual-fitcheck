# Virtual FitCheck — AI Virtual Try-On Studio

**Virtual FitCheck** adalah aplikasi web Virtual Try-On berbasis **Laravel 12**, **MySQL (XAMPP)**, dan **Server AI CatVTON (Google Colab T4 GPU)** untuk mencoba dan memadukan **Atasan & Bawahan** dari berbagai marketplace (*Shopee, Tokopedia, TikTok Shop, Lazada*) langsung pada foto tubuh pengguna sebelum membeli.

---

## Fitur Utama

- **Autentikasi & Foto Badan Profil (`/register`, `/login`, `/profil`):** Pengguna cukup mengunggah atau menjepret 1 foto badan utama sekali saat mendaftar, lalu otomatis dipakai di Studio AI.
- **Studio Outfit AI (`/sesi-coba`):**
  - Mendukung 3 sumber foto badan: **Foto Profil**, **Kamera Live** (dengan panduan siluet & timer 3 detik), atau **Upload Foto**.
  - Menggabungkan **Atasan** dan **Bawahan** (drag & drop foto langsung atau pilih cepat dari katalog) menggunakan model AI **CatVTON**.
  - Perbandingan **Before–After** interaktif (slider geser kiri–kanan), galeri **Lookbook Riwayat**, pencarian instan, dan tombol unduh hasil AI.
- **Katalog Item Fashion (`/pakaian`):** Unggah item marketplace lengkap dengan harga, link produk, kategori gaya, filter slot/olshop, pencarian cepat, dan statistik otomatis.
- **Kategori & Manajemen Pengguna (`/kategori`, `/pengguna`, `/pengguna/{id}`):** Pengelolaan kategori gaya dan daftar pengguna beserta riwayat Lookbook Try-On.
- **UI Modern Responsif Desktop & Mobile:** Tampilan bersih dengan dukungan **Mode Terang / Gelap (Light/Dark)** dan **Bottom Navigation Dock** di layar HP.

---

## Teknologi

- PHP 8.2+ & Laravel 12
- MySQL (XAMPP)
- Bootstrap 5 + Custom Modern CSS/JS (`public/css/fitcheck-modern.css`, `public/js/fitcheck-ui.js`)
- Google Colab T4 GPU + CatVTON + Gradio (`colab_vton_server.ipynb`)

---

## Panduan Instalasi & Menjalankan di Lokal (Setelah Clone)

Pastikan **PHP 8.2+**, **Composer**, dan **MySQL (XAMPP)** sudah terpasang dan berjalan.

### 1. Clone Repository & Install Dependensi
```bash
git clone https://github.com/NizarAR1/capstone-virtual-fitcheck.git
cd capstone-virtual-fitcheck
composer install
```

### 2. Buat File `.env`
Di Windows PowerShell:
```powershell
Copy-Item .env.example .env
```
*(Di macOS/Linux / Git Bash: `cp .env.example .env`)*

### 3. Konfigurasi Database MySQL (`virtual_fit`)
Buat database kosong bernama `virtual_fit` di phpMyAdmin / MySQL, lalu atur bagian database di file `.env`:
```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=virtual_fit
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Hubungkan Server AI Colab (`VTON_GRADIO_URL`)
Agar fitur **Render Outfit AI** berfungsi, isi `VTON_GRADIO_URL` di file `.env`:

**Opsi A — Pakai Server AI Colab yang Sedang Aktif (Paling Cepat):**
```dotenv
VTON_GRADIO_URL=https://7316184e940640eced.gradio.live
VTON_GRADIO_API_NAME=tryon
VTON_GRADIO_STEPS=45
VTON_GRADIO_GUIDANCE_SCALE=3.0
```
> **Catatan:** Link `*.gradio.live` bersifat sementara selama sesi Google Colab masih menyala (±72 jam). Jika link di atas sudah tidak aktif (*expired*), jalankan **Opsi B** di bawah untuk membuat link baru.

**Opsi B — Jalankan Sendiri di Google Colab (Gratis GPU T4):**
1. Buka [Google Colab](https://colab.research.google.com/) → **File → Upload notebook** → pilih file `colab_vton_server.ipynb` dari folder proyek ini.
2. Ubah runtime ke GPU: **Runtime → Change runtime type → T4 GPU → Save**.
3. Klik **Runtime → Run all** dan tunggu selesai (±5–10 menit saat pertama kali).
4. Salin URL publik `https://xxxx.gradio.live` dari output **Sel 5**, lalu tempel ke `VTON_GRADIO_URL=` pada file `.env`.
5. Jangan tutup tab Google Colab selama aplikasi digunakan untuk merender AI.

### 5. Siapkan Aplikasi & Jalankan Server Laravel
```powershell
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan config:clear
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser:
1. Klik **Daftar** untuk membuat akun sekaligus mengunggah foto badan utama.
2. Masuk ke **Studio AI (`/sesi-coba`)**, pilih **Atasan** dan/atau **Bawahan**, lalu klik **Render Gabungan Outfit AI**.

*(Setiap kali mengganti `VTON_GRADIO_URL` di `.env`, selalu jalankan `php artisan config:clear` agar Laravel membaca link terbaru).*

---

## Halaman Aplikasi

| URL | Kegunaan |
| :--- | :--- |
| `/login`, `/register` | Masuk & daftar akun sekaligus upload foto badan utama |
| `/`, `/sesi-coba` | Studio Outfit AI (Atasan & Bawahan), Before–After, & Lookbook |
| `/pakaian` | Katalog item fashion marketplace & filter |
| `/kategori` | Manajemen kategori gaya pakaian |
| `/pengguna`, `/pengguna/{id}` | Daftar pengguna & detail Lookbook riwayat Try-On |
| `/profil` | Edit profil & ganti foto badan utama |

---

## Tim Pengembang

| Anggota | GitHub | Fokus |
| :--- | :--- | :--- |
| **Nizar** *(Admin Repo)* | [NizarAR1](https://github.com/NizarAR1) | Setup Laravel, autentikasi, server AI Colab (`CatVTON`), pengguna |
| **Rafli** | [rafli-rohman](https://github.com/rafli-rohman) | Katalog pakaian marketplace dan master kategori |
| **Gaza Al Aqsho** | [Gazash19](https://github.com/Gazash19) | Studio Try-On, penyederhanaan slot outfit, & redesign UI modern Desktop/Mobile |
