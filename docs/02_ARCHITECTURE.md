# Technical Architecture (Laravel + Laragon + Inertia React)

## 1. Tech Stack Resmi (Terkunci)
- **Local Environment:** Laragon (PHP 8.3+, MySQL 8.0, Apache/Nginx, Node.js).
- **Backend Framework:** Laravel 13 (`^13.17`).
- **Frontend Bridge:** Inertia.js (`@inertiajs/react`).
- **UI Library:** React.js + Tailwind CSS v3 + Lucide React (Ikon) + Komponen Grafik SVG/CSS Kustom.
- **PDF Generator:** `barryvdh/laravel-dompdf` (`^3.1`, untuk cetak E-Notulen, Lembar Disposisi Resmi, Report Summary KPI, dan E-Book Panduan Sistem).
- **Autentikasi:** Stack Inertia React + Verifikasi **Cloudflare Turnstile** (`@marsidev/react-turnstile`) + Relasi Join 2 Arah `users` $\leftrightarrow$ `employees`.

## 2. Struktur Direktori Utama
- `app/Models/`: Model Eloquent dengan trait `SoftDeletes` dan relasi antar tabel (termasuk `User` belongsTo `Employee`, `Employee` belongsTo `Department`, `Disposition` hasMany `DispositionRecipient`, dan `Meeting` hasMany `MeetingAttendance`).
- `app/Http/Controllers/`: Pengatur logika bisnis, penomoran otomatis, agregasi statistik grafik, ekspor PDF, konfirmasi RSVP publik (`MeetingController@respondRsvp`), repositori E-Notulen & arsip rapat lampau (`MeetingController@minutesIndex`, `storePastArchive`, `downloadMinutesAttachment`), E-Book Panduan Sistem (`GuideController`), dan pemanggil `Inertia::render()`.
- `app/Http/Requests/`: Kelas FormRequest untuk memvalidasi input form (termasuk array `recipient_ids` pada disposisi, opsi `cc` pada surat, serta `PastMeetingArchiveRequest` & `MeetingMinutesRequest` untuk Hybrid E-Notulen) serta ukuran/tipe file sebelum masuk ke Controller.
- `app/Mail/`: Mailable class (`MeetingInvitationMail.php`, `MeetingUpdatedMail.php`) yang mendukung **attachment file undangan fisik** dari storage dan tautan token RSVP per peserta.
- `app/Services/`: Kelas bantuan khusus, seperti `DocumentNumberService.php`, `ActivityLogger.php`, `MeetingMailService.php`, dan `NotificationService.php` (pengiriman notifikasi multi-penerima disposisi dan notifikasi status RSVP rapat).
- `database/migrations/`: Skema pembuatan dan pembaruan tabel MySQL.
- `resources/js/Layouts/`: `AuthenticatedLayout.jsx` (Layout Dashboard Admin Komisaris dengan Sidebar Hijau `#194f2b` dan Topbar) serta `GuestLayout.jsx` (Halaman Login + Captcha).
- `resources/js/Pages/`:
  - `Dashboard.jsx` (Visualisasi Grafik Statistik: Pie Chart, Donut Chart, & Bar Chart Pergerakan/Distribusi Surat dengan Filter Interaktif)
  - `Kpis/` (Halaman Mandiri Manajemen Target & Capaian KPI Dinamis, serta Report Summary + Ekspor PDF)
  - `Documents/` (Manajemen Dokumen Master SOP/WI & Arsip Kadaluarsa)
  - `Letters/` (Surat Internal, Surat Eksternal, Surat Tembusan & Follow-Up, Auto-Numbering)
  - `Dispositions/` (Lembar Disposisi Digital Multi-Tujuan, Cetak PDF, & Tindak Lanjut)
  - `Meetings/` (`Index.jsx` untuk menu **Manajemen Rapat** & penjadwalan/RSVP, `MinutesIndex.jsx` untuk menu **E-Notulen & Risalah** + Arsip Rapat Lampau, dan `Show.jsx` untuk halaman detail Hybrid E-Notulen)
  - `Guide/` (`Index.jsx`: halaman E-Book Panduan Sistem Interaktif berbasis data JSON `resources/js/Data/ebookGuideData.json` & wrapper `ebookGuideData.js` + komponen modular `Components/Guide/`, lengkap dengan ekspor PDF `GET /panduan/pdf` via `GuideController@downloadPdf`)
  - `MasterData/` (Pengelolaan 10 Data Master: Peran, Departemen, Pegawai, Tipe Dokumen, Instruksi Disposisi, Jenis/Ruang/Platform Rapat, Kategori/Periode KPI)
- `resources/js/Components/`: Komponen UI modular (`StatusBadge`, `Pagination`, `PasswordInput`, `Toast`, `Topbar`, `Sidebar`), komponen grafik Dashboard (`Dashboard/LetterMovementChart.jsx`, `Dashboard/DepartmentDistributionChart.jsx`, `Dashboard/DashboardSummaryCards.jsx`), komponen rapat/notulen (`PastMeetingArchiveModal.jsx`, `ExecutiveNotulenForm.jsx`, `ExecutiveNotulenView.jsx`), serta sub-direktori `Common/` sebagai pusat **Reusable Components**:
  - `Common/FilterBar.jsx`: Bilah pencarian dan filter terstandarisasi yang dilengkapi tombol **Reset Filter** instan dalam sekali klik.
  - `Common/ActionButtons.jsx`: Komponen seragam untuk tombol aksi tabel (Detail/View, Edit, Hapus, Unduh).
  - `Common/DataTable.jsx`: Pembungkus tabel standar (header, empty state, dan integrasi pagination).
- `resources/views/pdf/`: Template Blade khusus cetak PDF (4 template):
  - `notulen.blade.php` (E-Notulen Rapat Ber-Kop Komisaris)
  - `disposition.blade.php` (Lembar Disposisi Resmi Ber-Kop Komisaris)
  - `kpi_summary.blade.php` (Report Summary KPI Ber-Kop Komisaris)
  - `guide.blade.php` (E-Book Panduan Penggunaan Sistem Ber-Kop Komisaris)
- `resources/views/meetings/`: Halaman respons publik konfirmasi kehadiran (`rsvp_confirmation.blade.php`).

## 3. Pola Alur Data, RSVP Email, Hybrid E-Notulen & Keamanan File
1. **Menampilkan Data (Read) & Relasi Profil:** Route di `web.php` -> Saat autentikasi berjalan, sistem melakukan eager loading/join dari `users` ke `employees` dan `departments` -> Controller mengambil data via Eloquent (difilter sesuai Role pengguna dan tanggal aktual dokumen) -> Dikirim ke React via `Inertia::render()`.
2. **Menyimpan Data (Create/Update):** Form React mengirim data via `useForm` (`post`/`put`) -> Divalidasi oleh FormRequest -> Disimpan ke MySQL -> Mencatat log ke `activity_logs` -> Mengirim notifikasi terkait -> Return `redirect()->back()->with('success', 'Pesan sukses')`.
3. **Alur RSVP Kehadiran Rapat via Email:**
   - Saat rapat terjadwal disimpan di `/meetings`, setiap email peserta dibuatkan record pada `meeting_attendances` dengan `token` acak unik (`Str::random(40)`).
   - Email undangan dikirimkan beserta file fisik (`attachment_path`) dan tombol tautan `GET /meetings/rsvp/{token}/{status}`.
   - Saat peserta mengklik tombol di email, sistem memvalidasi token, memperbarui status (`attending`/`declined`) beserta alasan & `responded_at`, mengirimkan notifikasi ke pembuat rapat jika peserta berhalangan hadir, dan merender halaman konfirmasi rapi tanpa mewajibkan peserta login.
4. **Arsitektur 2 Menu Terintegrasi & Hybrid E-Notulen (`meetings`):**
   - Menu **Manajemen Rapat** (`/meetings`) dan menu **E-Notulen & Risalah** (`/minutes`) membaca 1 tabel database terpadu (`meetings`).
   - `/minutes` menampilkan seluruh data rapat berstatus `Selesai` (baik rapat terjadwal yang telah selesai maupun arsip rapat lampau dengan `is_past_archive = true`).
   - Kolom `attachment_path` khusus menyimpan file **Undangan Fisik / Materi Rapat**, sedangkan kolom `minutes_attachment_path` khusus menyimpan **File Dokumen/Scan Notulen Resmi** di *private storage* (`storage/app/private/meetings/minutes/`).
   - Saat pencatatan arsip rapat lampau (`POST /minutes/archive`), `MeetingController@storePastArchive` menyimpan data dengan `is_past_archive = true`, `status = 'Selesai'`, dan **melewati pemanggilan `MeetingMailService`** (tidak mengirim email undangan/RSVP). Jika pengguna memilih metode ketik manual tanpa file PDF, controller mengarahkan langsung ke halaman `meetings.show` untuk mengetik 6 poin E-Notulen.
   - Unduhan file notulen fisik dilayani melalui route terproteksi `GET /meetings/{meeting}/minutes-attachment` (`MeetingController@downloadMinutesAttachment`) dengan validasi RBAC, isolasi peserta (`auditee`), dan tingkat kerahasiaan yang sama ketatnya dengan `exportPdf`.
5. **Penyimpanan Dokumen (Storage):**
   - File dokumen, surat, bukti KPI, dan file notulen disimpan di `storage/app/private/`.
   - Unduhan atau pratinjau PDF dilayani melalui Controller khusus yang memeriksa hak akses tingkat kerahasiaan dan otorisasi pengguna.

## 4. Standarisasi Arsitektur Frontend (Reusable Components)
- **Prinsip DRY (Don't Repeat Yourself):** Elemen antarmuka yang muncul berulang kali di berbagai halaman (bilah filter, tombol aksi, dan struktur tabel) wajib menggunakan komponen terpusat dari `resources/js/Components/Common/`.
- **Kemudahan Maintenance:** Perubahan gaya visual atau penambahan fitur global cukup dilakukan di satu file komponen induk demi menjaga konsistensi kode dan performa aplikasi.