# Technical Architecture (Laravel + Laragon + Inertia React)

## 1. Tech Stack Resmi (Terkunci)
- **Local Environment:** Laragon (PHP 8.2+, MySQL 8.0, Apache/Nginx, Node.js).
- **Backend Framework:** Laravel 11 / 12.
- **Frontend Bridge:** Inertia.js (`@inertiajs/react`).
- **UI Library:** React.js + Tailwind CSS + Lucide React (Ikon) + Library Visualisasi Grafik/Chart (Recharts / Chart.js).
- **PDF Generator:** `barryvdh/laravel-dompdf` (Untuk cetak E-Notulen dan Report Summary KPI).
- **Autentikasi:** Laravel Breeze (Inertia React stack) + Kustomisasi Captcha Login + Relasi Join `users` ke `employees`.

## 2. Struktur Direktori Utama
- `app/Models/`: Model Eloquent dengan trait `SoftDeletes` dan relasi antar tabel (termasuk relasi `User` belongsTo `Employee` dan `Employee` belongsTo `Department`).
- `app/Http/Controllers/`: Pengatur logika bisnis, penomoran otomatis, agregasi statistik grafik, ekspor PDF, dan pemanggil `Inertia::render()`.
- `app/Http/Requests/`: Kelas FormRequest untuk memvalidasi input form dan ukuran/tipe file sebelum masuk ke Controller.
- `app/Services/`: Kelas bantuan khusus, seperti `DocumentNumberService.php` (untuk logika penomoran romawi/urut otomatis) dan `ActivityLogger.php` (untuk mencatat audit trail).
- `database/migrations/`: Skema pembuatan tabel MySQL.
- `resources/js/Layouts/`: `AuthenticatedLayout.jsx` (Layout Dashboard Admin dengan Sidebar Hijau `#194f2b` dan Topbar) serta `GuestLayout.jsx` (Halaman Login + Captcha).
- `resources/js/Pages/`:
  - `Dashboard.jsx` (Visualisasi Grafik Statistik: Pie Chart, Donut Chart, & Bar Chart Pergerakan/Distribusi Surat dengan Filter Interaktif)
  - `Kpis/` (Halaman Mandiri Manajemen Target & Progres KPI, serta Report Summary + Ekspor PDF)
  - `Documents/` (Manajemen Dokumen Master SOP/WI & Arsip Kadaluarsa)
  - `Letters/` (Surat Internal, Surat Eksternal & Follow-Up, Auto-Numbering)
  - `Dispositions/` (Lembar Disposisi Digital & Tindak Lanjut)
  - `Meetings/` (Jadwal Rapat, Daftar Undangan, dan E-Notulen)
  - `MasterData/` (Pengelolaan Data Master: Departemen, Pegawai, Tipe Dokumen, Instruksi Disposisi, Jenis/Ruang/Platform Rapat, Kategori/Periode KPI)
- `resources/js/Components/`: Komponen UI modular (`StatusBadge`, `Modal`, `Pagination`, `FileUploader`, `ChartWidgets`), serta sub-direktori `Common/` sebagai pusat **Reusable Components**:
  - `Common/FilterBar.jsx`: Bilah pencarian dan filter terstandarisasi yang dilengkapi tombol **Reset Filter** instan dalam sekali klik.
  - `Common/ActionButtons.jsx`: Komponen seragam untuk tombol aksi tabel (Detail/View, Edit, Hapus, Unduh).
  - `Common/DataTable.jsx`: Pembungkus tabel standar (header, empty state, dan integrasi pagination).
- `resources/views/pdf/`: Template Blade khusus cetak PDF (`notulen.blade.php` dan `kpi_summary.blade.php`).

## 3. Pola Alur Data & Keamanan File
1. **Menampilkan Data (Read) & Relasi Profil:** Route di `web.php` -> Saat autentikasi berjalan, sistem melakukan eager loading/join dari `users` ke `employees` dan `departments` untuk mengambil nama, jabatan, dan unit kerja pengguna -> Controller mengambil data via Eloquent (difilter sesuai Role pengguna dan tanggal aktual dokumen) -> Dikirim ke React via `Inertia::render('NamaHalaman', ['data' => $data])`.
2. **Menyimpan Data (Create/Update):** Form React mengirim data via `useForm` (`post`/`put`) -> Divalidasi oleh FormRequest -> Disimpan ke MySQL -> Mencatat log ke `activity_logs` -> Return `redirect()->back()->with('success', 'Pesan sukses')`.
3. **Penyimpanan Dokumen (Storage):**
   - File disimpan di `storage/app/private/documents/` dengan format nama baku: `[kode_atau_nomor]_[jenis]_[versi].[ext]`.
   - Unduhan atau pratinjau PDF dilayani melalui Controller khusus (`DocumentDownloadController`) yang memeriksa apakah pengguna yang login berhak mengakses tingkat kerahasiaan dokumen tersebut.

## 4. Standarisasi Arsitektur Frontend (Reusable Components)
- **Prinsip DRY (Don't Repeat Yourself):** Elemen antarmuka yang muncul berulang kali di berbagai halaman (bilah filter, tombol aksi, dan struktur tabel) wajib menggunakan komponen terpusat dari `resources/js/Components/Common/`.
- **Kemudahan Maintenance:** Perubahan gaya visual atau penambahan fitur global (seperti tombol Reset Filter atau perubahan warna tombol aksi) cukup dilakukan di satu file komponen induk, bukan mengubah puluhan halaman secara manual satu per satu, demi menjaga konsistensi kode dan performa aplikasi.