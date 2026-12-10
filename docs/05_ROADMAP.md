# Implementation Roadmap (TODO List) - Sistem Integrasi Komisaris PT BSP

Kerjakan daftar di bawah ini secara berurutan (1 kotak per siklus Plan -> Execute -> Verify -> Commit):

## Fase 1: Fondasi Database, Model & Seeder
- [x] Buat seluruh file Migration untuk 7 tabel sesuai spesifikasi di `docs/03_DATABASE.md` (`departments`, `users`, `master_documents`, `letters`, `dispositions`, `meetings`, `activity_logs`).
- [x] Buat seluruh Model Eloquent lengkap dengan `SoftDeletes`, `$fillable`, dan fungsi relasinya (`belongsTo`, `hasMany`).
- [x] Buat `DatabaseSeeder` untuk mengisi data awal Departemen PT BSP (`SPI`, `QHSE`, `FIN&ICT`, dll.) dan 4 akun contoh untuk masing-masing Role (`super_admin`, `manager_spi`, `auditor`, `auditee`), lalu jalankan `php artisan migrate:fresh --seed`.

## Fase 2: Autentikasi (Login + Captcha), Role Middleware & Layout Admin
- [x] Modifikasi halaman Login bawaan Breeze agar sesuai desain, nonaktifkan registrasi publik (`/register` -> 404), serta tambahkan verifikasi **Cloudflare Turnstile** pada proses Login.
- [x] Buat Middleware otorisasi Role (`RoleMiddleware`) dan Helper Service `ActivityLogger` untuk mencatat jejak audit otomatis.
- [x] Rancang `AuthenticatedLayout.jsx` menjadi Dashboard Admin utuh dengan Sidebar berwarna `#194f2b`, daftar navigasi menu lengkap, dan Topbar profil pengguna.

## Fase 3: Modul Dokumen Kontrol (SOP Master & Persuratan)
- [x] Buat `DocumentNumberService.php` untuk menangani rumus penomoran otomatis surat keluar (`[No]/KOM-BSP/[Kode]/[BulanRomawi]/[Tahun]` dan `[No]/LHA-KOM/[BulanRomawi]/[Tahun]`) dan penomoran SOP.
- [x] Buat `MasterDocumentController` dan halaman React `Pages/Documents/Index.jsx` untuk CRUD Dokumen Master (SOP/WI/Manual) dengan fitur perubahan status otomatis (`TERKENDALI` vs `KADALUARSA`) dan unduhan file aman.
- [x] Buat `LetterController` dan halaman React `Pages/Letters/Internal.jsx` untuk mengelola Surat Internal (Nomor, Perihal, Tujuan, Asal Surat, Sifat Kerahasiaan, Upload File).
- [x] Buat halaman React `Pages/Letters/External.jsx` untuk mengelola Surat Eksternal lengkap dengan fitur pembaruan status **Follow-Up** (`pending`, `in_progress`, `completed`) dan catatannya.

## Fase 4: Modul Disposisi Digital
- [x] Buat `DispositionController` dan komponen Modal/Halaman Disposisi agar pimpinan dapat memberikan instruksi pada surat masuk kepada pelaksana beserta tenggat waktunya.
- [x] Buat fitur bagi penerima disposisi untuk memperbarui status tindak lanjut disposisi menjadi `Selesai` beserta catatan laporannya.

## Fase 5: Modul Manajemen Rapat & E-Notulen
- [x] Buat `MeetingController` dan halaman React `Pages/Meetings/Index.jsx` untuk mencatat jadwal rapat (Tanggal, Waktu, Lokasi, Perihal, dan Daftar Undangan).
- [x] Buat halaman detail/form `Pages/Meetings/Show.jsx` untuk pengisian **E-Notulen** (poin diskusi & hasil keputusan rapat) serta penguncian akses.

## Fase 6: Dashboard Terintegrasi & Finalisasi
- [x] Buat `DashboardController` dan perbarui `Pages/Dashboard.jsx` untuk menampilkan grafik/kartu statistik terintegrasi.
- [x] Uji coba seluruh fitur filter, pencarian, proteksi unduhan file rahasia, dan jalankan `npm run build`.

## Fase 7: Penguatan Hak Akses (RBAC), Kelola Pengguna & Approval Surat
- [x] Buat Modul Kelola Pengguna (`/users`) khusus Super Admin (`UserController`, `UserRequest`, `Pages/Users/Index.jsx`, `UserModal.jsx`).
- [x] Buat migration penambahan kolom `recipient_department_id`, `approval_status`, `approved_by`, dan `approval_notes` pada tabel `letters`.
- [x] Implementasikan fitur Approval Surat Keluar (`LetterApprovalRequest`, `LetterController@approve`, `ApprovalModal.jsx`).
- [x] Terapkan isolasi filter surat khusus departemen PIC dan proteksi backend menggunakan `abort(403)`.
- [x] Jalankan migrasi database dan verifikasi kompilasi frontend (`npm run build`).

## Fase 8: Tambahan Mode Rapat (Offline vs Online) & Unduh PDF E-Notulen Ber-Kop Resmi
- [x] Buat migration penambahan kolom `meeting_mode` dan penyesuaian kolom `platform` pada tabel `meetings`.
- [x] Perbarui form modal Jadwal Rapat secara kondisional (Offline vs Online).
- [x] Pasang `barryvdh/laravel-dompdf` dan tambahkan method `exportPdf` (`GET /meetings/{meeting}/pdf`).
- [x] Buat template cetak `resources/views/pdf/notulen.blade.php` dengan Kop Surat Resmi PT Bumi Siak Pusako.

## Fase 9: Pencatatan Indikator Kinerja Kunci (KPI) Fleksibel
- [x] Buat migration tabel `kpis` dan Model Eloquent `Kpi`.
- [x] Buat `KpiRequest` dan `KpiController` beserta pencatatan `activity_logs`.
- [x] Buat komponen `KpiModal.jsx` dan `KpiSection.jsx`.
- [x] Perbarui `DashboardController` dan seeder data awal KPI.

## Fase 10: Integrasi Notifikasi Email Undangan Rapat (Bebas/Eksternal)
- [x] Ubah form input peserta menjadi *Dynamic Email Tag Input*.
- [x] Buat `MeetingInvitationMail.php` dan template `meeting_invitation.blade.php`.
- [x] Modifikasi `MeetingController@store` untuk mengirim email undangan otomatis dengan perlindungan `try-catch`.

## Fase 11: Fitur Pembaruan Jadwal & Kirim Ulang Email (Resend Notification)
- [x] Tambahkan checkbox `is_resend_email` pada `MeetingModal.jsx`.
- [x] Buat `MeetingUpdatedMail.php` dan template `meeting_updated.blade.php`.
- [x] Modifikasi `MeetingController@update` untuk mengirim ulang email revisi jadwal.

## Fase 12: Penyempurnaan Hak Akses, Data Master, Log Aktivitas, dan UI
- [x] Implementasikan Manajemen Data Master (Departemen, Jenis Rapat, Kategori KPI, Ruang Rapat).
- [x] Hubungkan form modal dengan Data Master dinamis dan hapus input versi SOP manual (auto-versioning).
- [x] Wajibkan lampiran file pada surat baru, pindahkan kolom aksi ke paling kiri, dan kelompokkan menu Pengaturan Sistem di Sidebar.

## Fase 13: Audit Trail Lanjutan, Refactoring Fitur Rapat & Modul KPI
- [x] Tambahkan `old_values` & `new_values` (JSON) di `activity_logs`.
- [x] Refactor tanggal rapat (`meeting_date_start`, `meeting_date_end`) dan kunci E-Notulen hingga status `Selesai`.
- [x] Tambahkan `polarity` dan `evidence_path` pada `kpis` beserta fitur Update Progress.

## Fase 14: Pemisahan Modul Hak Akses Dinamis & PJS (Role Management)
- [x] Buat tabel `permissions`, `user_permissions`, dan kolom PJS di `users`.
- [x] Buat `PermissionController` dan `Pages/Permissions/Index.jsx` (Matriks CRUD + PJS dengan kedaluwarsa otomatis).
- [x] Implementasikan Master Platform Rapat Online (`meeting_platforms`).

## Fase 15: Penyempurnaan UX, Audit Trail, Filter & Master Data Baru
- [x] Buat Master Pegawai (`employees`), Periode KPI (`kpi_periods`), dan Tipe Dokumen (`document_types`).
- [x] Implementasikan Filter Tahun dinamis, blokir login akun *soft deleted*, Modal Komparasi Audit Trail, Search Menu Sidebar, dan Notifikasi Interaktif Topbar.

## Fase 16: Refactor Struktur E-Notulen dan Template PDF Komisaris
- [x] Tambahkan 6 kolom terstruktur E-Notulen di tabel `meetings`.
- [x] Rombak form E-Notulen menjadi 6 *textarea* terpisah dan perbarui `notulen.blade.php` dengan Kop Surat Komisaris (Logo SKK Migas & PT BSP, Trebuchet MS, repeating header, tanda tangan ganda Komisaris & Direktur).

## Fase 17: Perbaikan Bug Logika Tanggal, Ekspor PDF Report Summary KPI, Visualisasi Grafik Dashboard & Relasi Pegawai-Pengguna
- [x] Perbaiki logika tanggal agar mengacu pada tanggal aktual (`letter_date`, `due_date`, `meeting_date_start`) dan hapus limit tahun hardcode.
- [x] Tambahkan ekspor PDF Report Summary KPI (`resources/views/pdf/kpi_summary.blade.php`).
- [x] Pisahkan menu Target KPI ke Sidebar (`/kpis`) dan fokuskan Dashboard pada visualisasi grafik interaktif.
- [x] Tata relasi `users` (`employee_id`) ke `employees` (`department_id`, `position`).
- [x] Buat Data Master Instruksi Disposisi (`disposition_instructions`) dan Data Master Peran (`master_roles`).

## Fase 18: Standarisasi Reusable Components & Fitur Reset Filter (Revisi IT)
- [x] Buat `Common/FilterBar.jsx` (dengan tombol **Reset Filter**), `Common/ActionButtons.jsx`, dan `Common/DataTable.jsx`.
- [x] Refactor seluruh halaman modul utama menggunakan komponen reusable tersebut dan verifikasi `npm run build`.

## Fase 19: Transformasi Identitas Komisaris, Surat Tembusan, Disposisi Multi-Tujuan, RSVP Rapat & Penyesuaian KPI (Hasil Demo Komite Audit & Mentor)
- [x] **Rebranding Identitas Sistem (SPI -> Komisaris):**
  - Ubah seluruh teks identitas aplikasi dari "Sistem Integrasi SPI" / "Super Admin SPI" menjadi **"Sistem Integrasi Komisaris PT Bumi Siak Pusako"** / **"Super Administrator Komisaris"** (termasuk sapaan di `Dashboard.jsx`, `Sidebar.jsx`, `Topbar.jsx`, `Login.jsx`, `<Head title>`, dan kop PDF/email). Pertahankan SPI sebagai salah satu unit di Master Departemen.
- [x] **Modul Persuratan - Penambahan Opsi Surat Tembusan (`cc`):**
  - Buat migration untuk memperbarui kolom `direction` pada tabel `letters` agar mendukung 3 opsi: `incoming` (Masuk), `outgoing` (Keluar), dan `cc` (Tembusan).
  - Perbarui `LetterRequest`, `LetterController`, `LetterMainFields.jsx`, `Letters/Internal.jsx`, `Letters/External.jsx`, dan `StatusBadge.jsx` agar surat tembusan ke Komisaris dapat dicatat dan difilter.
- [x] **Modul Lembar Disposisi (Multi-Tujuan, Sifat Surat, Notifikasi & Cetak PDF):**
  - Buat migration tabel pivot `disposition_recipients` (`disposition_id`, `user_id`, `status`, `completion_notes`, `completed_at`) agar input `Diteruskan Kepada` mendukung pemilihan banyak penerima sekaligus (5–7 tujuan).
  - Buat migration untuk mengubah opsi `urgency` pada tabel `dispositions` dari `Kilat` menjadi **`Biasa`**, **`Segera`**, dan **`Rahasia`**, lalu perbarui form, filter, dan badge warna.
  - Perbaiki pengiriman notifikasi lonceng (`NotificationService`) agar seluruh penerima disposisi menerima notifikasi secara akurat tanpa bug.
  - Buat route `GET /dispositions/{disposition}/pdf`, method `exportPdf`, dan template `resources/views/pdf/disposition.blade.php` ber-kop Komisaris siap cetak, serta tombol **Unduh PDF** di UI Disposisi.
- [x] **Modul Manajemen Rapat (Konfirmasi Kehadiran RSVP & Lampiran Undangan Fisik):**
  - Buat migration tabel `meeting_attendances` (`meeting_id`, `email`, `name`, `status` enum `pending`/`attending`/`declined`, `token`, `responded_at`).
  - Perbarui `MeetingInvitationMail` dan `MeetingUpdatedMail` agar **melampirkan file fisik undangan (`attachment_path`)** ke email serta menampilkan tombol interaktif **Hadir** dan **Tidak Hadir** berbasis token (`GET /meetings/rsvp/{token}/{status}`).
  - Tampilkan daftar status kehadiran RSVP peserta (`Hadir`, `Tidak Hadir`, `Menunggu Konfirmasi`) pada `Pages/Meetings/Show.jsx` dan `MeetingDetailModal.jsx`, serta kirim notifikasi ke pembuat rapat jika peserta memilih *Tidak Hadir*.
- [x] **Modul Target & Capaian Kinerja (KPI Komisaris):**
  - Sesuaikan label halaman `Pages/Kpis/Index.jsx` ke konteks **Target & Capaian Kinerja (KPI Komisaris & Komite Audit)** dan pastikan tampilan grid kartu indikator 100% dinamis (mampu menampilkan 10+ indikator tanpa batasan 4 kotak).
- [x] **Verifikasi Akhir:** Jalankan `php artisan migrate`, pastikan seluruh notifikasi dan cetak PDF berfungsi normal, lalu jalankan `npm run build` tanpa error.

## Fase 20: Pemisahan Menu Sidebar E-Notulen & Risalah + Arsip Rapat Lampau Hybrid (Upload File & Ketik Manual 6 Poin)
- [x] **Migrasi Database (`meetings`):** Buat migration baru untuk menambahkan kolom `is_past_archive` (boolean, default `false`) dan `minutes_attachment_path` (varchar(255), nullable) pada tabel `meetings`, serta mengubah kolom `start_time`, `location`, dan `invitees` menjadi `nullable` agar form ringkas arsip rapat lampau dapat disimpan dengan aman tanpa merusak data lama. Perbarui `$fillable` dan `$casts` di `app/Models/Meeting.php`.
- [x] **Backend Repositori E-Notulen, Arsip Lampau & Unduh File Terproteksi:**
  - Buat FormRequest `PastMeetingArchiveRequest.php` dan perbarui `MeetingMinutesRequest.php` agar mendukung metode **Hybrid** (upload file PDF/DOC/DOCX maks. 10MB saja, ketik manual 6 poin saja, atau keduanya sekaligus).
  - Tambahkan rute dan method di `MeetingController.php`:
    - `GET /minutes` (`minutesIndex`): Menampilkan seluruh rapat berstatus `Selesai` (rapat terjadwal yang sudah selesai + arsip rapat lampau), lengkap dengan Filter Tahun Dinamis (`DISTINCT YEAR(meeting_date_start)`), filter jenis rapat, filter sumber/metode, dan isolasi data `auditee`.
    - `POST /minutes/archive` (`storePastArchive`): Menyimpan arsip rapat lampau dengan `is_past_archive = true`, `status = 'Selesai'`, **tanpa memanggil `MeetingMailService`** (0 email terkirim). Jika pengguna memilih opsi *Ketik Manual 6 Poin* (tanpa unggah file), langsung redirect ke `meetings.show` agar bisa langsung mengetik 6 poin.
    - Perbarui `updateMinutes`: Mendukung unggah/ganti/hapus `minutes_attachment_path` ke *private storage* (`meetings/minutes`) sekaligus penyimpanan 6 kolom teks manual dan pencatatan `activity_logs`.
    - `GET /meetings/{meeting}/minutes-attachment` (`downloadMinutesAttachment`): Melayani unduhan file notulen dari *private storage* dengan proteksi RBAC & IDOR ketat (auditee yang tidak diundang wajib ditolak 403).
- [x] **Frontend 2 Menu Sidebar, Halaman E-Notulen & Form Hybrid:**
  - Perbarui `Sidebar.jsx`: Ubah menu menjadi 2 entri terpisah yang jelas — **`Manajemen Rapat`** (`/meetings`) dan **`E-Notulen & Risalah`** (`/minutes`).
  - Buat halaman `Pages/Meetings/MinutesIndex.jsx` menggunakan komponen standar `Common/FilterBar.jsx`, `Common/DataTable.jsx`, dan `Common/ActionButtons.jsx`, dilengkapi tombol **`+ Catat / Unggah Notulen Rapat Lalu`**.
  - Buat komponen `Components/Meetings/PastMeetingArchiveModal.jsx`: Form ringkas (Judul/Agenda, Tanggal Pelaksanaan back-date, Jenis Rapat, Kerahasiaan) + pilihan **Metode Pengisian**: *Unggah File Notulen (PDF/DOCX)* atau *Ketik Manual 6 Poin E-Notulen* (beserta keterangan bahwa tidak ada email undangan yang dikirim).
  - Perbarui `Pages/Meetings/Show.jsx`, `ExecutiveNotulenForm.jsx`, `ExecutiveNotulenView.jsx`, `MeetingDetailModal.jsx`, dan `StatusBadge.jsx` agar mendukung panel Hybrid (Unduh File Notulen fisik & Unduh PDF Generator 6 Poin dapat tampil sendiri-sendiri maupun berdampingan) serta badge `Arsip Lampau`.
- [x] **Automated Test & Verifikasi Akhir:** Buat pengujian E2E `tests/Feature/E2E/PastMeetingArchiveAndMinutesTest.php` yang memverifikasi `GET /minutes`, pembuatan arsip rapat lampau via upload file & via ketik manual (`Mail::assertNothingSent()`, status langsung `Selesai`), unduhan `minutes-attachment` + proteksi IDOR 403 bagi non-undangan, serta pastikan seluruh test suite Fase 1–20 lulus (`php artisan test` 100% PASS) dan `npm run build` bebas error.

## Fase 21: Fitur E-Book Panduan Sistem Interaktif (In-App Guide) & Hardening Pra-Rilis
- [x] **Backend Route & Controller Ringan (Zero-Risk Read-Only):** Buat `app/Http/Controllers/GuideController.php` (`index` & `downloadPdf`) dan daftarkan `GET /panduan` (`guide.index`) serta `GET /panduan/pdf` (`guide.pdf`) di dalam grup middleware `auth` pada `routes/web.php` tanpa migrasi tabel baru.
- [x] **Integrasi Topbar & Unduh PDF Resmi:** Tambahkan ikon buku **`Panduan Sistem`** di sebelah kiri ikon lonceng notifikasi pada `Topbar.jsx` beserta template cetak PDF `resources/views/pdf/guide.blade.php` via DomPDF.
- [x] **Konten E-Book Terstruktur & Antarmuka Modular:** Susun 10 Bab komprehensif di `resources/js/Data/ebookGuideData.json` (dibungkus `ebookGuideData.js`) dengan 4 blok seragam (*Fungsi, Alur Kerja, Kamus Istilah Form, Output*), visibilitas *role-aware* (`superAdminOnly` pada Bab Pengaturan Sistem & Data Master), *Search Bar* instan, Daftar Isi *sticky* (`GuideSidebarToc.jsx`), kartu modular (`GuideContainerCard.jsx`), tombol **Buka Semua / Tutup Semua**, serta tombol **Simpan / Unduh PDF**.
- [x] **Dokumentasi, Automated Test & Verifikasi Akhir (Gelombang 1–8):** Perbarui dokumentasi `docs/`, selesaikan seluruh paket *hardening* (Matriks CRUD 9 Modul termasuk `read_activity_log`, serialisasi tanggal `'date:Y-m-d'` di `Asia/Jakarta`, isolasi departemen ketat, sinkronisasi 2 arah `employees` $\leftrightarrow$ `users`, pembersihan *dead code* & aset usang), dan pastikan seluruh test suite lulus 100% (`php artisan test`) serta `npm run build` bebas error.