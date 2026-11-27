# Technical Architecture (Laravel + Laragon + Inertia React)

## 1. Tech Stack Resmi (Terkunci)
- **Local Environment:** Laragon (PHP 8.2+, MySQL 8.0, Apache/Nginx, Node.js).
- **Backend Framework:** Laravel 11 / 12.
- **Frontend Bridge:** Inertia.js (`@inertiajs/react`).
- **UI Library:** React.js + Tailwind CSS + Lucide React (Ikon) + Library Visualisasi Grafik/Chart (Recharts / Chart.js).
- **PDF Generator:** `barryvdh/laravel-dompdf` (Untuk cetak E-Notulen, Lembar Disposisi Resmi, dan Report Summary RKA/KPI).
- **Autentikasi:** Laravel Breeze (Inertia React stack) + Kustomisasi Captcha Login + Relasi Join `users` ke `employees`.

## 2. Struktur Direktori Utama
- `app/Models/`: Model Eloquent dengan trait `SoftDeletes` dan relasi antar tabel (termasuk `User` belongsTo `Employee`, `Employee` belongsTo `Department`, `Disposition` hasMany `DispositionRecipient`, dan `Meeting` hasMany `MeetingAttendance`).
- `app/Http/Controllers/`: Pengatur logika bisnis, penomoran otomatis, agregasi statistik grafik, ekspor PDF, konfirmasi RSVP publik (`MeetingController@respondRsvp`), dan pemanggil `Inertia::render()`.
- `app/Http/Requests/`: Kelas FormRequest untuk memvalidasi input form (termasuk array `recipient_ids` pada disposisi dan opsi `cc` pada surat) serta ukuran/tipe file sebelum masuk ke Controller.
- `app/Mail/`: Mailable class (`MeetingInvitationMail.php`, `MeetingUpdatedMail.php`) yang mendukung **attachment file undangan fisik** dari storage dan tautan token RSVP per peserta.
- `app/Services/`: Kelas bantuan khusus, seperti `DocumentNumberService.php`, `ActivityLogger.php`, dan `NotificationService.php` (pengiriman notifikasi multi-penerima disposisi dan notifikasi status RSVP rapat).
- `database/migrations/`: Skema pembuatan dan pembaruan tabel MySQL.
- `resources/js/Layouts/`: `AuthenticatedLayout.jsx` (Layout Dashboard Admin Dewan Komisaris dengan Sidebar Hijau `#194f2b` dan Topbar) serta `GuestLayout.jsx` (Halaman Login + Captcha).
- `resources/js/Pages/`:
  - `Dashboard.jsx` (Visualisasi Grafik Statistik: Pie Chart, Donut Chart, & Bar Chart Pergerakan/Distribusi Surat dengan Filter Interaktif)
  - `Kpis/` (Halaman Mandiri Manajemen Target & Capaian RKA/KPI Dinamis, serta Report Summary + Ekspor PDF)
  - `Documents/` (Manajemen Dokumen Master SOP/WI & Arsip Kadaluarsa)
  - `Letters/` (Surat Internal, Surat Eksternal, Surat Tembusan & Follow-Up, Auto-Numbering)
  - `Dispositions/` (Lembar Disposisi Digital Multi-Tujuan, Cetak PDF, & Tindak Lanjut)
  - `Meetings/` (Jadwal Rapat, Daftar Undangan, Tracking RSVP Kehadiran, dan E-Notulen)
  - `MasterData/` (Pengelolaan 10 Data Master: Peran, Departemen, Pegawai, Tipe Dokumen, Instruksi Disposisi, Jenis/Ruang/Platform Rapat, Kategori/Periode KPI)
- `resources/js/Components/`: Komponen UI modular (`StatusBadge`, `Modal`, `Pagination`, `FileUploader`, `ChartWidgets`), serta sub-direktori `Common/` sebagai pusat **Reusable Components**:
  - `Common/FilterBar.jsx`: Bilah pencarian dan filter terstandarisasi yang dilengkapi tombol **Reset Filter** instan dalam sekali klik.
  - `Common/ActionButtons.jsx`: Komponen seragam untuk tombol aksi tabel (Detail/View, Edit, Hapus, Unduh).
  - `Common/DataTable.jsx`: Pembungkus tabel standar (header, empty state, dan integrasi pagination).
- `resources/views/pdf/`: Template Blade khusus cetak PDF:
  - `notulen.blade.php` (E-Notulen Rapat Ber-Kop Komisaris)
  - `disposition.blade.php` (Lembar Disposisi Resmi Ber-Kop Komisaris)
  - `kpi_summary.blade.php` (Report Summary RKA/KPI Ber-Kop Komisaris)
- `resources/views/meetings/`: Halaman respons publik konfirmasi kehadiran (`rsvp_confirmation.blade.php`).

## 3. Pola Alur Data, RSVP Email & Keamanan File
1. **Menampilkan Data (Read) & Relasi Profil:** Route di `web.php` -> Saat autentikasi berjalan, sistem melakukan eager loading/join dari `users` ke `employees` dan `departments` -> Controller mengambil data via Eloquent (difilter sesuai Role pengguna dan tanggal aktual dokumen) -> Dikirim ke React via `Inertia::render()`.
2. **Menyimpan Data (Create/Update):** Form React mengirim data via `useForm` (`post`/`put`) -> Divalidasi oleh FormRequest -> Disimpan ke MySQL -> Mencatat log ke `activity_logs` -> Mengirim notifikasi terkait -> Return `redirect()->back()->with('success', 'Pesan sukses')`.
3. **Alur RSVP Kehadiran Rapat via Email:**
   - Saat rapat disimpan, setiap email peserta dibuatkan record pada `meeting_attendances` dengan `token` acak unik (`Str::random(40)`).
   - Email undangan dikirimkan beserta file fisik (`attachment_path`) dan tombol tautan `GET /meetings/rsvp/{token}/{status}`.
   - Saat peserta mengklik tombol di email, sistem memvalidasi token, memperbarui status (`attending`/`declined`) beserta `responded_at`, mengirimkan notifikasi ke pembuat rapat jika peserta berhalangan hadir, dan merender halaman konfirmasi rapi tanpa mewajibkan peserta login.
4. **Penyimpanan Dokumen (Storage):**
   - File disimpan di `storage/app/private/documents/` dengan format nama baku.
   - Unduhan atau pratinjau PDF dilayani melalui Controller khusus yang memeriksa hak akses tingkat kerahasiaan pengguna.

## 4. Standarisasi Arsitektur Frontend (Reusable Components)
- **Prinsip DRY (Don't Repeat Yourself):** Elemen antarmuka yang muncul berulang kali di berbagai halaman (bilah filter, tombol aksi, dan struktur tabel) wajib menggunakan komponen terpusat dari `resources/js/Components/Common/`.
- **Kemudahan Maintenance:** Perubahan gaya visual atau penambahan fitur global cukup dilakukan di satu file komponen induk demi menjaga konsistensi kode dan performa aplikasi.