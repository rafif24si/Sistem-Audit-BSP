# Sistem Integrasi Komisaris — PT Bumi Siak Pusako

Platform web internal berbasis dashboard untuk mendigitalisasi dan memusatkan tata kelola administrasi **Sekretariat Komisaris dan Komite Audit PT Bumi Siak Pusako**.

## Fitur Utama
- **Dashboard Analitik Interaktif:** Visualisasi grafik pergerakan surat (Masuk, Keluar, Tembusan) dan distribusi surat per departemen dengan filter interaktif.
- **Kontrol Dokumen Master (SOP):** Perpustakaan digital pedoman perusahaan dengan penomoran versi otomatis (*Auto-Versioning*) dan penyimpanan aman (*Private Storage*).
- **Manajemen Persuratan Internal, Eksternal & Tembusan:** Penomoran surat keluar otomatis (*Auto-Numbering*), alur persetujuan (*Approval*), pencatatan surat tembusan ke Komisaris, dan pelacakan tindak lanjut (*Follow-Up*).
- **Lembar Disposisi Digital Multi-Tujuan:** Pendelegasian instruksi pimpinan ke banyak penerima sekaligus (*multi-recipient*), sifat surat resmi (`Biasa`, `Segera`, `Rahasia`), notifikasi real-time, serta cetak **PDF Lembar Disposisi Resmi**.
- **Manajemen Rapat, RSVP Kehadiran & E-Notulen:** Penjadwalan rapat Offline/Online, pengiriman email undangan otomatis beserta **lampiran dokumen fisik**, konfirmasi kehadiran **RSVP (Hadir/Tidak Hadir)** satu klik dari email, serta pencatatan E-Notulen 6 poin dengan ekspor **PDF Resmi Ber-Kop Komisaris**.
- **Target & Capaian Kinerja (KPI):** Pengelolaan indikator kinerja KPI Komisaris yang dinamis beserta pembaruan progres, unggah bukti (*evidence*), dan cetak **PDF Report Summary**.
- **Keamanan & Tata Kelola Korporat:** Autentikasi berbasis **Cloudflare Turnstile**, relasi *Single Source of Truth* 2 arah antara `users` dan `employees`, Matriks Hak Akses (RBAC 9 Modul termasuk `read_activity_log`), delegasi PJS berbasis tanggal, 10 Data Master terpusat, E-Book Panduan Sistem (`/panduan` & PDF), serta Audit Trail komparasi nilai lama vs baru.

## Tech Stack
- **Backend:** Laravel 13 (PHP 8.3+), MySQL 8.0, `barryvdh/laravel-dompdf`
- **Frontend:** Inertia.js, React.js, Tailwind CSS v3, Lucide React
- **Environment:** Laragon / Vite

## Dokumentasi Proyek
Seluruh spesifikasi teknis dan panduan tersimpan di direktori `docs/`:
- `docs/01_PRD.md` — Product Requirements Document
- `docs/02_ARCHITECTURE.md` — Arsitektur Teknis & Standar Reusable Components
- `docs/03_DATABASE.md` — Skema Database & Relasi Tabel
- `docs/04_UI_DESIGN.md` — Pedoman Desain UI/UX & Badge Status
- `docs/05_ROADMAP.md` — Implementation Roadmap (Fase 1–21)
- `docs/06_USER_MANUAL.md` — Panduan Pengguna Lengkap

## Instalasi Lokal (Laragon)
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```