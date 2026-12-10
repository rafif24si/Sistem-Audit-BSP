# Product Requirements Document (PRD) - Sistem Integrasi Komisaris PT Bumi Siak Pusako

## 1. Ringkasan Proyek
- **Nama Aplikasi:** Sistem Integrasi Komisaris PT Bumi Siak Pusako.
- **Bentuk Aplikasi:** Aplikasi Web Internal berbentuk Dashboard Admin (Bukan Landing Page publik) khusus untuk tata kelola administrasi Sekretariat / Komisaris dan Komite Audit.
- **Masalah Utama:** Pengelolaan dokumen pedoman (SOP), pencatatan surat masuk/keluar/tembusan, pemantauan disposisi pimpinan, pendataan jadwal dan notulen rapat Komisaris/Direksi (termasuk arsip notulen lampau), serta pemantauan capaian KPI masih terpisah-pisah dan belum terstandarisasi secara digital.
- **Solusi:** Membangun platform terpusat berbasis web untuk mengintegrasikan Kontrol Dokumen (Persuratan, Disposisi Multi-Tujuan, Arsip SOP), Manajemen Rapat (Jadwal & RSVP Kehadiran), Repositori E-Notulen & Risalah (Hybrid Upload File & Ketik Manual), serta Pemantauan Target Kinerja (KPI) dalam satu ekosistem yang aman dan terlacak.

## 2. Peran Pengguna (User Roles & Hak Akses)
1. **Super Admin (Super Administrator Komisaris / Sekretariat & IT):** Memiliki akses penuh dan mutlak ke seluruh modul dan data. Satu-satunya peran yang berhak membuat/mendaftarkan akun pengguna baru, mengelola semua 10 data master (Peran, Departemen, Pegawai, Tipe Dokumen, Jenis Rapat, Ruangan Rapat, Platform Rapat, Kategori KPI, Periode KPI, Instruksi Disposisi), mengatur Matriks CRUD & PJS, dan memantau Log Aktivitas.
2. **Pimpinan / Komisaris & Komite Audit (Level Manajerial):** Melihat statistik dashboard, membuat jadwal rapat, menerbitkan instruksi disposisi multi-tujuan pada surat masuk/tembusan, mencatat/mengunggah arsip E-Notulen, dan memberikan persetujuan (*approval*) pada surat keluar atau laporan.
3. **Staf Sekretariat Komisaris / Pelaksana:** Menginput konsep surat keluar, mencatat surat masuk & tembusan, mencatat/mengunggah E-Notulen hasil rapat (termasuk arsip rapat lampau), menindaklanjuti instruksi disposisi, dan mengakses dokumen terkendali.
4. **Unit Kerja / Departemen Terkait (PIC Departemen, termasuk SPI, Finance, OPS, dll.):** Hanya dapat melihat surat/undangan yang ditujukan ke departemennya, melihat notulen rapat terkait secara *read-only* jika diundang, dan mengunggah dokumen tindak lanjut (*follow-up*).

### Matriks Otorisasi & Manajemen Hak Akses Dinamis:
- **Kelola Pengguna (`/users`):** Berfungsi murni untuk manajemen kredensial login (Tambah/Edit/Hapus Akun, Reset Password, dan menghubungkan akun dengan profil dari Master Pegawai). Atribut Departemen dan Jabatan tidak lagi disimpan langsung di tabel pengguna, melainkan melekat pada tabel Master Pegawai (`employees`) dan dipanggil secara otomatis melalui relasi/join saat pengguna login.
- **Kelola Hak Akses & PJS (`/permissions`):** Halaman khusus bagi Super Admin untuk mengatur otoritas *Role-Based Access Control* (RBAC) secara spesifik.
  - **Matriks CRUD:** Menggunakan tampilan matriks tabel (Modul vs Create/Read/Update/Delete) untuk memetakan hak akses spesifik per pengguna.
  - **Proteksi Data Master:** Akses terhadap "Pengaturan Data Master" adalah wewenang mutlak Super Admin. Opsi Data Master **tidak dimunculkan** dalam Matriks CRUD untuk peran lain demi mencegah modifikasi ilegal.
  - **PJS (Penanggung Jawab Sementara):** Fitur untuk mendelegasikan wewenang manajerial (misal: Approval Surat, Disposisi) kepada staf dalam rentang waktu tertentu (Start Date - End Date) tanpa mengubah role permanennya.
- **Dokumen Master SOP (`/documents`):** Secara *default*, CRUD dimiliki `super_admin` dan dapat didelegasikan secara granular per aksi (`read_sop`, `create_sop`, `update_sop`, `delete_sop`) melalui Matriks CRUD di `/permissions`. Dokumen berklasifikasi `Rahasia`/`Sangat Rahasia` diproteksi ketat pada endpoint unduhan privat.
- **Surat Internal & Eksternal (`/letters`):**
  - **Definisi Lingkup Surat:**
    - **Surat Internal:** Seluruh surat masuk, keluar, maupun **surat tembusan** di dalam lingkungan perusahaan (antar-divisi/departemen/direksi) yang ditujukan, ditembuskan, atau berasal dari Komisaris.
    - **Surat Eksternal:** Surat yang berhubungan dengan pihak luar perusahaan (seperti BPK, Inspektorat, SKK Migas, Bupati/Pemda), termasuk surat eksternal yang ditembuskan ke Komisaris.
  - `super_admin` & Staf Sekretariat: Dapat mencatat/membuat konsep surat dan mengelola persuratan. **Wajib melampirkan file dokumen/pdf**.
  - Level Manajerial (Komisaris, Komite Audit, dan Manager): Melihat seluruh surat dan memiliki tombol khusus untuk **Menyetujui (`approved`) / Menolak (`rejected`)** konsep surat keluar.
  - Unit Kerja / PIC Departemen: DILARANG membuat, mengubah, atau menghapus surat (sembunyikan tombol Catat Surat, Ubah, Hapus, dan blokir di backend). Query daftar surat wajib difilter agar **hanya menampilkan surat yang ditujukan ke departemennya**. Hanya diizinkan mengisi form **Follow-Up** pada surat eksternal yang ditujukan ke departemennya.
- **Lembar Disposisi (`/dispositions`):** Hanya Level Manajerial (Komisaris, Komite Audit, dan Manager) dan `super_admin` yang dapat menerbitkan disposisi baru (proteksi UI dan Backend `DispositionController@store`). Mendukung **multi-penerima (5–7 tujuan sekaligus)**, opsi **Sifat Surat** (`Biasa`, `Segera`, `Rahasia`), dan cetak PDF resmi. Penerima disposisi hanya memperbarui status tindak lanjut disposisi yang ditugaskan kepadanya.
- **Manajemen Rapat (`/meetings`) & E-Notulen & Risalah (`/minutes`):**
  - Hanya Level Manajerial dan `super_admin` yang dapat menjadwalkan, mengubah, dan menghapus jadwal rapat baru di `/meetings`.
  - `super_admin`, Level Manajerial, dan Staf Sekretariat (`auditor`) dapat mengisi/mengedit E-Notulen (baik ketik manual 6 poin maupun unggah file notulen) HANYA JIKA status rapat sudah `Selesai`, serta dapat mencatat/mengunggah **Arsip Notulen Rapat Lalu** pada menu `/minutes`.
  - Peserta/PIC Departemen (`auditee`) hanya dapat melihat jadwal, membaca E-Notulen, dan mengunduh file/PDF notulen secara *read-only* HANYA JIKA emailnya terdaftar sebagai peserta undangan rapat tersebut.

## 3. Spesifikasi Modul & Fitur Utama (MVP)

### Modul 1: Autentikasi, Kelola Pengguna, Dashboard, & Navigasi (UI/UX)
- **Identitas Sistem & Sapaan Dashboard:** Seluruh judul, sidebar, topbar, dan sapaan dashboard menggunakan identitas **Komisaris PT Bumi Siak Pusako** (contoh sapaan: *"Selamat Datang, Super Administrator Komisaris"*).
- **Login & Validasi Akun:**
  - Form Login diamankan dengan verifikasi **Cloudflare Turnstile**.
  - **Validasi Akun Nonaktif:** Sistem akan memblokir proses login jika akun pengguna berstatus dinonaktifkan (*soft deleted*), dan mengembalikan pesan error yang sesuai.
- **Manajemen Pengguna, Visualisasi & Relasi Pegawai:** Super Admin dapat mengelola akun (`/users`). Tabel akun pengguna (`users`) difokuskan murni untuk kredensial login (username/email dan password) serta terhubung (relasi/join) ke tabel Master Pegawai (`employees`). Ketika pengguna login, sistem melakukan query join ke tabel pegawai untuk memanggil profil nama, departemen, dan jabatannya secara otomatis. Pengguna yang dinonaktifkan tetap tampil di tabel demi menjaga riwayat data, namun diberikan penanda visual yang jelas (baris/teks berwarna merah atau redup).
- **Antarmuka & Navigasi Cerdas:**
  - **Search Menu:** Sidebar dilengkapi fitur pencarian menu agar pengguna dapat menemukan halaman dengan cepat.
  - **Badge & Dropdown Notifikasi Interaktif:** Terdapat indikator angka (badge) notifikasi belum dibaca di Topbar.
    - **Itemized & Actionable:** Dropdown dirinci per item dokumen/rapat/disposisi/RSVP secara spesifik.
    - **Clickable:** Setiap item notifikasi dapat diklik dan mengarahkan pengguna langsung ke tautan (URL) terkait.
    - **Visual Unread/Read & Timestamp:** Perbedaan visual antara belum/sudah dibaca, tombol "Tandai Semua Dibaca", dan format waktu *human-readable*.
  - **Format Tanggal UI & Logika Tanggal Aktual:** Seluruh daftar/tabel merender *timestamp* menjadi format lokal (`dd/mm/yyyy`). Sistem wajib mengambil nilai tanggal dari tanggal dokumen/pelaksanaan aktual (`letter_date`, `due_date`, `meeting_date_start`), BUKAN dari `created_at`.
- **Manajemen Data Master (Khusus Super Admin):** Mengelola referensi statis untuk mencegah kesalahan ketik (*typo*), meliputi:
  - **Master Peran (Role)**
  - **Master Pegawai** (Nama, Email, Departemen, Jabatan)
  - **Master Departemen** (termasuk SPI sebagai salah satu unit kerja tujuan)
  - **Master Ruang Rapat** & **Master Platform Rapat**
  - **Master Jenis Rapat** & **Master Kategori KPI**
  - **Master Periode KPI**
  - **Master Tipe Dokumen**
  - **Master Instruksi Disposisi**
- **Dashboard Utama (Visualisasi Statistik & Grafik):**
  - Halaman dashboard utama difokuskan pada **8 kartu ringkasan statistik** (Total Persuratan, Surat Masuk, Surat Keluar, Surat Tembusan, Disposisi Aktif, Dokumen Master, Jadwal Rapat, dan E-Notulen) serta visualisasi grafik pergerakan dan distribusi surat per departemen (SVG/CSS interaktif), sedangkan pengelolaan Target KPI dipisahkan menjadi menu mandiri di Sidebar (`/kpis`).
  - Menampilkan statistik pergerakan surat masuk, keluar, dan tembusan berdasarkan tanggal aktual surat (`letter_date`).
  - Menampilkan distribusi surat per departemen/divisi lengkap dengan *tooltip* jumlah dan persentase.
  - Dilengkapi filter interaktif berdasarkan bulan, tahun, atau departemen (terkunci pada departemen sendiri bagi peran `department_only`).
- **E-Book Panduan Sistem Interaktif (`/panduan` & `/panduan/pdf`):** Panduan *in-app* 10 Bab yang dapat diakses dari ikon buku di Topbar oleh seluruh pengguna terautentikasi (Bab Pengaturan Sistem khusus `super_admin`) beserta ekspor PDF resmi via DomPDF.
- **Log Aktivitas & Audit Trail Canggih:** Merekam setiap mutasi data (Siapa, Apa, Kapan) dengan modal komparasi *Old vs New*, *Null Handling*, humanisasi nama aksi, dan dapat diberikan ke pengguna tertentu melalui izin `read_activity_log` pada Matriks CRUD 9 Modul.

### Modul 2: Dokumen Kontrol & Persuratan
1. **Penomoran Surat Otomatis (Auto-Numbering):**
   - Surat Keluar di-*generate* baku HANYA setelah disetujui (*Approved*).
   - Nomor Surat Masuk dan Surat Tembusan di-input secara MANUAL dari dokumen aslinya.
2. **Manajemen Surat, Pencatatan Tembusan & Filter Tahun:**
   - **Arah Surat Lengkap:** Mendukung 3 arah surat: `Surat Masuk` (`incoming`), `Surat Keluar` (`outgoing`), dan **`Surat Tembusan` (`cc`)** untuk mencatat surat antar-manajer/direksi/pihak luar yang menembuskan salinannya ke Komisaris.
   - **Filter Histori Dinamis Tanpa Batas Rentang:** Tahun ditarik secara dinamis menggunakan `DISTINCT YEAR(letter_date)` dari seluruh data di database (bukan `created_at` dan tanpa limit tahun statis).
   - **Kewajiban Lampiran:** Pengguna **wajib** mengunggah file lampiran untuk menyimpan data Surat baru.
   - **Tingkat Kerahasiaan:** Opsi `Biasa`, `Terbatas`, `Rahasia`, dan `Sangat Rahasia`.
   - **Alur Approval Surat Keluar:** Konsep surat `pending_approval` menunggu persetujuan (`approved`) atau revisi (`rejected`).
3. **Lembar Disposisi Digital (Multi-Tujuan & Siap Cetak):**
   - **Multi-Recipient (`Diteruskan Kepada`):** Pimpinan dapat memilih lebih dari satu tujuan sekaligus (misal 5–7 penerima: Komite Audit, SPI, Finance, dll.) dalam satu lembar disposisi.
   - **Sifat Surat Resmi:** Opsi sifat surat terdiri dari **`Biasa`**, **`Segera`**, dan **`Rahasia`** (opsi `Kilat` ditiadakan).
   - **Instruksi Pimpinan:** Mencakup *Untuk Ditindaklanjuti*, *Untuk Diketahui*, *Untuk Dibalas*, *Untuk Dikoordinasikan*, *Dipelajari*, dan *Diarsipkan*.
   - **Notifikasi Akurat & Cetak PDF Resmi:** Notifikasi terkirim ke akun/dashboard seluruh penerima disposisi yang dipilih. Tersedia fitur **Unduh PDF Lembar Disposisi Resmi** ber-kop Komisaris yang rapi dan siap cetak.
   - **Filter Tahun Dinamis:** Mengacu pada tanggal aktual (`due_date` atau `letter_date`).
4. **Manajemen Dokumen Master (SOP & Kebijakan):**
   - Perpustakaan digital pedoman perusahaan dengan penomoran versi otomatis (`01`, `02`, dst.) dan pengarsipan otomatis versi lama menjadi `KADALUARSA`.

### Modul 3: Manajemen Rapat & Repositori E-Notulen (2 Menu Sidebar Terintegrasi 1 Database)
Secara antarmuka (UI), modul ini dipisahkan menjadi **2 menu di Sidebar** agar aktivitas penjadwalan rapat tidak bercampur dengan repositori arsip notulen, namun **tetap terintegrasi pada 1 tabel database (`meetings`)**:

1. **Menu `Manajemen Rapat` (`/meetings`) — Penjadwalan, Undangan Fisik & RSVP:**
   - **Filter Tahun Dinamis:** Berdasarkan `meeting_date_start` tanpa batasan rentang tahun.
   - Mendukung rapat multi-hari, mode `Offline` (Master Ruangan) dan `Online` (Master Platform).
   - **Input Peserta Terintegrasi Master Pegawai & Tamu Eksternal:** Memilih dari dropdown Master Pegawai atau mengetik email bebas (*Dynamic Tag Email*).
   - **Lampiran Dokumen Undangan Fisik di Email:** File dokumen fisik undangan resmi/materi (`attachment_path`) otomatis ikut terlampir (*email attachment*) saat email undangan/revisi dikirim ke peserta.
   - **Fitur Konfirmasi Kehadiran (RSVP):** Di dalam email undangan, peserta dapat langsung mengklik tombol **Hadir** atau **Tidak Hadir** (+ alasan) tanpa login (status awal: **Menunggu Konfirmasi / Pending**). Status langsung tercatat di database dan mengirim notifikasi ke pembuat rapat jika peserta berhalangan hadir.
   - **Siklus Status Rapat:** `Terjadwal` -> `Selesai` / `Dibatalkan`. Begitu status diubah menjadi `Selesai`, rapat otomatis tampil juga pada menu **E-Notulen & Risalah**.

2. **Menu `E-Notulen & Risalah` (`/minutes`) — Repositori Arsip Notulen & Pencatatan Rapat Lalu:**
   - **Repositori Terpadu:** Menampilkan seluruh daftar risalah rapat yang telah `Selesai` (baik yang berasal dari penjadwalan di `Manajemen Rapat` maupun yang diinput sebagai **Arsip Rapat Lampau**), dilengkapi `FilterBar` (*Pencarian, Tahun Dinamis, Jenis Rapat, Sumber/Tipe Arsip, dan tombol Reset Filter*).
   - **Tombol `+ Catat / Unggah Notulen Rapat Lalu` (Mode Arsip Lampau `is_past_archive = true`):**
     - Menyediakan form ringkas khusus pengarsipan rapat historis: cukup mengisi **Judul/Agenda Rapat**, **Tanggal Pelaksanaan** (mendukung tanggal tahun lalu/back-date), **Jenis Rapat**, dan **Klasifikasi Kerahasiaan** (tanpa mewajibkan jam, ruangan/link, maupun email peserta).
     - Status otomatis tersimpan sebagai **`Selesai`** dan **TIDAK mengirim email undangan maupun RSVP**.
     - **Mendukung Metode Input Hybrid (Fleksibel):** Pengguna bebas memilih:
       1. **Unggah File Notulen Fisik (`minutes_attachment_path`):** Unggah langsung file PDF/DOC/DOCX hasil scan notulen bertanda tangan (maks. 10MB) tanpa wajib mengetik ulang 6 poin.
       2. **Ketik Manual 6 Poin E-Notulen:** Apabila file PDF tidak tersedia, pengguna dapat memilih opsi ketik manual untuk langsung diarahkan mengisi 6 kolom terstruktur E-Notulen.
       3. **Keduanya Sekaligus:** Dapat mengunggah file fisik sekaligus melengkapi ketikan manual 6 poin.
   - **Halaman E-Notulen Hybrid (`Pages/Meetings/Show.jsx`):**
     - Mendukung dua metode pencatatan secara terpisah maupun berdampingan setelah status rapat `Selesai`:
       - **Panel File Notulen Fisik:** Unggah, ganti, atau unduh file scan notulen (`GET /meetings/{meeting}/minutes-attachment`) dari *private storage* terproteksi.
       - **Panel Ketik Manual 6 Poin Terstruktur + Kustomisasi Judul & Poin Tambahan (VII dst.):** (1) Peserta Rapat, (2) Dasar Pelaksanaan Rapat, (3) Pembukaan, (4) Arahan Direktur, GM dan Paparan Manajer, (5) Tanggapan dan Arahan Komisaris, (6) Keputusan Rapat / Tindak Lanjut — judul Poin I–VI dapat disesuaikan (`minutes_point_titles`) dan dapat ditambah poin dinamis VII, VIII, dst. (`additional_minutes_points`).
     - **Unduh PDF Resmi Ber-Kop Surat Komisaris:** Tersedia untuk notulen yang diketik manual (Kop "KOMISARIS PT BUMI SIAK PUSAKO", Logo SKK Migas kiri, Logo PT BSP kanan berulang tiap halaman, font Trebuchet MS, penomoran Romawi, dan blok tanda tangan ganda dinamis Komisaris & Direktur).

### Modul 4: Target & Capaian Kinerja (KPI Komisaris)
- **Menu Mandiri:** Ditempatkan sebagai menu tersendiri di *Sidebar* agar pengelolaan Key Performance Indicator (KPI) Komisaris dan Komite Audit lebih terfokus.
- **Fleksibilitas Jumlah Indikator:** Tampilan kartu indikator bersifat **100% dinamis** (tidak dibatasi hanya 4 kotak), mampu menampung 10 atau lebih indikator beserta sub-indikator/catatan sesuai dokumen KPI Komisaris.
- **Struktur Data Master & Update Progres:** Kategori dan Periode/Tahun ditarik dari Data Master, mendukung pembaruan realisasi berkala, polaritas (*Positive/Negative*), serta unggah bukti (*evidence*).
- **Report Summary & Ekspor PDF Siap Cetak:** Rekapitulasi capaian KPI dapat diekspor menjadi file PDF resmi ber-Kop Komisaris untuk diserahkan kepada pihak/audiens rapat.

## 4. Alur Kerja Sistem (End-to-End Workflow)
1. **Input & Approval:** Staf Sekretariat menginput konsep surat, surat masuk/tembusan, atau menjadwalkan rapat (dengan lampiran undangan fisik) -> Pimpinan menyetujui surat keluar -> Sistem mengunci nomor otomatis dan mengatur hak akses.
2. **Proses & Disposisi Multi-Tujuan:** Surat masuk/tembusan didisposisikan oleh Pimpinan ke satu atau banyak penerima sekaligus -> Notifikasi langsung masuk ke akun masing-masing penerima -> Lembar disposisi dapat dicetak sebagai PDF resmi.
3. **Konfirmasi Rapat, E-Notulen Hybrid & Tindak Lanjut:** Peserta rapat mengonfirmasi kehadiran (Hadir/Tidak Hadir) langsung dari email undangan -> Setelah rapat selesai, notulen diketik 6 poin atau diunggah sebagai file PDF/Word di menu **E-Notulen & Risalah** (termasuk pengarsipan notulen rapat lampau tanpa mengirim email) -> Penerima disposisi dan PIC Departemen melaporkan tindak lanjut (*follow-up*).
4. **Pengarsipan & Cetak:** Dokumen, Lembar Disposisi, E-Notulen (file fisik maupun PDF generator), dan Report Summary KPI tersimpan permanen di arsip elektronik dan dapat diunduh sebagai PDF resmi ber-kop Komisaris.