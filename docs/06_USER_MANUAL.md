# Panduan Pengguna (User Manual)
## Sistem Integrasi Komisaris — PT Bumi Siak Pusako

**Versi Dokumen:** 3.2 (Sinkron Hingga Fase 21 & Final Pre-Freeze — Siap Operasional)  
**Unit Pemilik:** Sekretariat Komisaris & Komite Audit PT Bumi Siak Pusako  
**Lingkup:** Panduan Operasional Lengkap untuk Super Administrator Komisaris, Pimpinan (Komisaris, Komite Audit, dan Manager), Staf Sekretariat, dan Unit Kerja / PIC Departemen

---

## Daftar Isi

1. [Pendahuluan & Gambaran Umum Sistem](#1-pendahuluan--gambaran-umum-sistem)
2. [Panduan Akses & Navigasi Dasar](#2-panduan-akses--navigasi-dasar)
3. [Modul Dashboard Analitik (`/dashboard`)](#3-modul-dashboard-analitik-dashboard)
4. [Modul Target & Capaian Kinerja KPI (`/kpis`)](#4-modul-target--capaian-kinerja-kpi-kpis)
5. [Modul Dokumen Master SOP (`/documents`)](#5-modul-dokumen-master-sop-documents)
6. [Modul Persuratan Internal, Eksternal & Tembusan (`/letters/internal` & `/letters/external`)](#6-modul-persuratan-internal-eksternal--tembusan-lettersinternal--lettersexternal)
7. [Modul Lembar Disposisi Digital Multi-Tujuan (`/dispositions`)](#7-modul-lembar-disposisi-digital-multi-tujuan-dispositions)
8. [Modul Manajemen Rapat (`/meetings`) & E-Notulen & Risalah (`/minutes`)](#8-modul-manajemen-rapat-meetings--e-notulen--risalah-minutes)
9. [Modul Pengaturan Sistem & Data Master (Khusus Super Admin)](#9-modul-pengaturan-sistem--data-master-khusus-super-admin)
10. [Troubleshooting & FAQ Singkat (Untuk Kebutuhan Demo)](#10-troubleshooting--faq-singkat-untuk-kebutuhan-demo)

---

## 1. Pendahuluan & Gambaran Umum Sistem

### 1.1 Tujuan & Manfaat Utama
**Sistem Integrasi Komisaris PT Bumi Siak Pusako** adalah aplikasi web internal berbasis dashboard yang dirancang khusus untuk mendigitalisasi, menstandarisasi, dan mengintegrasikan seluruh aktivitas tata kelola administrasi **Sekretariat Komisaris dan Komite Audit** dalam satu platform terpusat.

Manfaat utama sistem bagi jajaran Komisaris, Komite Audit, dan manajemen PT Bumi Siak Pusako:
- **Kontrol Dokumen Terpusat:** Menghindari penggunaan pedoman/SOP kadaluarsa melalui mekanisme penomoran versi otomatis dan penyimpanan dokumen rahasia di *private storage*.
- **Tertib Administrasi Persuratan, Tembusan & Disposisi Multi-Tujuan:** Penomoran surat keluar otomatis (*Auto-Numbering*), pencatatan **surat tembusan** ke Komisaris, persetujuan berjenjang (*Approval*), pelacakan tindak lanjut (*Follow-Up*) surat eksternal, dan disposisi digital ke banyak penerima sekaligus lengkap dengan cetak PDF resmi.
- **Manajemen Rapat Cerdas & Repositori E-Notulen Hybrid:** Penjadwalan rapat dengan pengiriman email undangan + lampiran dokumen fisik + konfirmasi kehadiran **RSVP (Hadir/Tidak Hadir)** satu klik dari email, serta menu **E-Notulen & Risalah** tersendiri untuk mengelola risalah 6 poin ber-Kop Komisaris maupun mengunggah/mencatat arsip notulen rapat lampau secara fleksibel.
- **Monitoring KPI Dinamis & Audit Trail Penuh:** Pemantauan capaian indikator kinerja Komisaris tanpa batasan jumlah kartu indikator, dilengkapi ekspor PDF siap cetak, *Soft Deletes*, dan rekaman jejak audit komparasi nilai lama vs baru.

### 1.2 Ruang Lingkup Modul
1. **Dashboard Analitik** (`/dashboard`)
2. **Target & Capaian KPI** (`/kpis`)
3. **Dokumen Master SOP** (`/documents`)
4. **Surat Internal** (`/letters/internal`) & **Surat Eksternal** (`/letters/external`)
5. **Lembar Disposisi Digital** (`/dispositions`)
6. **Manajemen Rapat** (`/meetings`)
7. **E-Notulen & Risalah** (`/minutes`)
8. **E-Book Panduan Sistem Interaktif** (`/panduan` & `/panduan/pdf`, dapat diakses dari ikon buku di Topbar oleh seluruh peran)
9. **Pengaturan Sistem & Data Master** *(Khusus Super Admin)*: Kelola Pengguna, Hak Akses & PJS (Matriks CRUD 9 Modul), 10 Data Master Terpusat, dan Log Aktivitas *(dapat diberikan akses baca ke peran lain lewat izin `read_activity_log`)*.

### 1.3 Matriks Peran & Hak Akses (*Role-Based Access Control*)

| Modul / Fitur Utama | Super Administrator Komisaris | Pimpinan *(Komisaris, Komite Audit, Manager)* | Staf Sekretariat | PIC Departemen *(SPI, OPS, dll.)* |
| :--- | :---: | :---: | :---: | :---: |
| **Dashboard Analitik** | Penuh | Penuh | Penuh | Terbatas Departemen |
| **Target & Capaian KPI** | CRUD & Update Progres | CRUD & Update Progres | Baca & Unduh PDF | Baca & Unduh PDF |
| **Dokumen Master SOP** | **CRUD Penuh** | Baca & Unduh Saja | Baca & Unduh Saja | Baca & Unduh Saja |
| **Surat Internal, Eksternal & Tembusan** | CRUD & Approval | Lihat Semua, Approval, Follow-Up | Catat/Edit Konsep & Follow-Up | **Hanya Baca Surat Dept Sendiri** (Approved) & Isi Follow-Up Eksternal |
| **Lembar Disposisi Multi-Tujuan** | Terbitkan, Ubah, Hapus, Cetak PDF | Terbitkan, Ubah, Hapus, Cetak PDF | Lihat, Cetak PDF & Tindak Lanjut | Lihat & Laporkan Tindak Lanjut Jika Dituju |
| **Manajemen Rapat & RSVP** | Jadwalkan, Ubah, Hapus, Pantau RSVP | Jadwalkan, Ubah, Hapus, Pantau RSVP | Lihat Jadwal & Pantau RSVP | Hanya Lihat Jika Diundang |
| **E-Notulen & Risalah (+ Arsip Lalu)** | Isi 6 Poin, Unggah File, Catat Arsip Lalu, Unduh PDF | Isi 6 Poin, Unggah File, Catat Arsip Lalu, Unduh PDF | Isi 6 Poin, Unggah File, Catat Arsip Lalu, Unduh PDF | Baca *(Read-Only)* & Unduh Jika Diundang |
| **Kelola Pengguna, Hak Akses & PJS, 10 Data Master** | **Wewenang Mutlak** | Tidak Diizinkan | Tidak Diizinkan | Tidak Diizinkan |
| **Log Aktivitas (Audit Trail)** | **Penuh** | Opsional *(via `read_activity_log`)* | Opsional *(via `read_activity_log`)* | Opsional *(via `read_activity_log`)* |
| **E-Book Panduan Sistem (`/panduan`)** | **10 Bab Penuh + Unduh PDF** | 9 Bab Operasional + Unduh PDF | 9 Bab Operasional + Unduh PDF | 9 Bab Operasional + Unduh PDF |

> **Catatan Fitur PJS (Penanggung Jawab Sementara):**  
> Apabila Pimpinan sedang cuti atau dinas luar, Super Admin dapat mendelegasikan wewenang manajerial (*Approval Surat Keluar*, *Penerbitan Disposisi*, *Penjadwalan Rapat*, dan *Pengelolaan KPI*) kepada staf dalam rentang tanggal tertentu melalui menu **Hak Akses & PJS**. Hak PJS **gugur secara otomatis** begitu melewati tanggal selesai penugasan tanpa mengubah peran permanen staf tersebut.

---

## 2. Panduan Akses & Navigasi Dasar

### 2.1 Cara Login & Keamanan Akun
1. Buka alamat aplikasi melalui peramban web (*Google Chrome / Microsoft Edge*). Pengguna yang belum masuk otomatis diarahkan ke halaman **Masuk** (`/login`).
2. Masukkan **Alamat Email** resmi perusahaan dan **Kata Sandi** Anda.
3. *(Opsional)* Centang **Ingat saya di perangkat ini** jika menggunakan perangkat kerja pribadi.
4. Selesaikan verifikasi keamanan **Captcha** di bawah kolom kata sandi hingga muncul tanda centang verifikasi.
5. Klik tombol hijau **Masuk**.

> **Proteksi Akun Nonaktif (*Soft Deleted*):**  
> Jika akun pengguna telah dinonaktifkan oleh Super Admin, sistem otomatis **memblokir proses login** meskipun email dan kata sandi yang dimasukkan benar.

### 2.2 Profil Terintegrasi (Relasi Master Pegawai)
- Pada **Topbar** (bilah atas layar), sistem menampilkan **Nama Pengguna**, **Badge Peran (Role)**, serta **Unit Kerja / Departemen** Anda yang **ditarik otomatis melalui relasi (*join*) ke Data Master Pegawai (`employees`)**.
- Apabila pegawai mengalami mutasi departemen atau promosi jabatan, Super Admin cukup memperbarui data di **Data Master Pegawai**, maka tampilan profil akun di seluruh sistem otomatis tersinkronisasi (*Single Source of Truth*).

### 2.3 Navigasi Cerdas & Komponen Standar Antarmuka
1. **Search Menu di Sidebar:** Gunakan kolom **Cari navigasi menu...** di bagian atas Sidebar hijau (`#194f2b`) untuk menyaring halaman secara instan (misal ketik *"Notulen"* atau *"Disposisi"*).
2. **Notifikasi Interaktif di Topbar:** Ikon **Lonceng** di kanan atas menampilkan rincian notifikasi per item (*Persetujuan Surat*, *Disposisi Masuk*, *Tindak Lanjut Eksternal*, *Konfirmasi Ketidak-hadiran Rapat*). Klik item untuk langsung menuju halaman terkait, atau klik **Tandai Semua Dibaca**.
3. **Standar Posisi Tombol Aksi (`ActionButtons`):** Seluruh tabel menempatkan kolom **Aksi** di **kolom paling kiri** dengan ikon seragam (Mata untuk Detail, Pensil untuk Ubah, Tempat Sampah untuk Hapus, Panah Putar untuk Restore).
4. **FilterBar & Tombol Reset Filter:** Di atas setiap tabel tersedia bilah **FilterBar**. Begitu minimal **1 filter atau kata kunci pencarian** diisi, tombol **Reset** muncul otomatis untuk mengembalikan tabel ke kondisi awal dalam sekali klik.

---

## 3. Modul Dashboard Analitik (`/dashboard`)

Halaman utama **Dashboard Komisaris** menampilkan sapaan **"Selamat Datang, Super Administrator Komisaris"** (sesuai peran akun) dan difokuskan penuh pada ringkasan eksekutif dan visualisasi data interaktif:
1. **8 Kartu Ringkasan Statistik (*Summary Cards*):** Menampilkan angka agregat secara *real-time* untuk Total Persuratan, Surat Masuk, Surat Keluar, Surat Tembusan, Disposisi Aktif, Dokumen Master, Jadwal Rapat, dan **E-Notulen**.
2. **Grafik Pergerakan Surat (*Bar Chart*):** Tren bulanan volume surat masuk, keluar, dan tembusan sepanjang tahun yang dipilih.
3. **Grafik Distribusi Surat per Departemen (*Donut / Pie Chart*):** Sebaran persuratan antar unit kerja PT BSP lengkap dengan *hover tooltip* jumlah dan persentase.
4. **Filter Interaktif:** Saring seluruh grafik berdasarkan **Tahun**, **Bulan**, atau **Departemen**, lalu klik **Reset** untuk kembali ke tampilan *default*.

---

## 4. Modul Target & Capaian Kinerja KPI (`/kpis`)

Modul ini terpisah sebagai menu mandiri di Sidebar untuk memantau pencapaian **Key Performance Indicator (KPI) Komisaris dan Komite Audit**.
1. **Fleksibilitas Indikator Dinamis:** Tampilan grid kartu indikator bersifat dinamis tanpa batas jumlah (dapat menampung 10 atau lebih indikator beserta catatan/sub-indikator).
2. **Menambah Target KPI Baru *(Super Admin, Pimpinan, atau PJS)*:** Klik **Tambah Target KPI**, pilih Kategori & Periode Tahun dari Data Master, isi Target, Realisasi, Satuan Ukur, serta **Polaritas Target** (*Positif: Makin Tinggi Baik* atau *Negatif: Makin Rendah Baik*), lalu klik **Simpan KPI**.
3. **Update Progres & Bukti Kinerja (*Evidence*):** Klik **Update Progres** pada kartu KPI untuk memperbarui angka realisasi, catatan progres, dan mengunggah berkas bukti pendukung (maks. 10MB).
4. **Filter, Report Summary & Cetak PDF:** Gunakan **FilterBar** untuk menyaring periode/kategori/status. Klik **Report Summary** lalu klik **Unduh PDF** untuk mengunduh laporan resmi ber-Kop Komisaris.

---

## 5. Modul Dokumen Master SOP (`/documents`)

1. **Mengunggah Dokumen Baru & Auto-Versioning *(Khusus Super Admin)*:** Klik **Tambah Dokumen**, pilih Departemen Pemilik & Tipe Dokumen dari Data Master, isi metadata, dan unggah file (maks. 10MB). Versi baru dimulai dari `v01` (`TERKENDALI`). Revisi dengan nomor sama otomatis naik menjadi `v02`, `v03`, dst., dan **otomatis mengarsipkan versi lama menjadi `KADALUARSA`**.
2. **Melihat & Mengunduh *(Semua Peran)*:** Gunakan tab **Dokumen Terkendali (Aktif)**, **Arsip Kadaluarsa**, atau **Seluruh Dokumen**, saring lewat **FilterBar**, lalu klik ikon **Mata** dan tombol **Unduh Dokumen** (*Private Storage*).

---

## 6. Modul Persuratan Internal, Eksternal & Tembusan (`/letters/internal` & `/letters/external`)

- **Surat Internal:** Korespondensi di dalam lingkungan perusahaan (antar-divisi/departemen/direksi) yang ditujukan, ditembuskan, atau berasal dari Komisaris.
- **Surat Eksternal:** Korespondensi dengan pihak luar perusahaan (BPK, Inspektorat, SKK Migas, Bupati/Pemda), termasuk surat eksternal yang ditembuskan ke Komisaris.

### 6.1 Mencatat Surat Masuk, Keluar & Tembusan *(Super Admin & Staf Sekretariat)*
1. Klik **Catat Surat Internal** atau **Catat Surat Eksternal**.
2. Pilih **Arah Surat**:
   - **Surat Masuk (`incoming`)** — nomor surat diisi manual.
   - **Surat Keluar (`outgoing`)** — nomor surat resmi terbit otomatis (*Auto-Numbering*).
   - **Surat Tembusan (`cc`)** — untuk mencatat surat antar-manajer/direksi/pihak luar yang salinannya ditembuskan ke Komisaris (nomor surat diisi manual).
3. Isi perihal, pengirim, departemen tujuan, penerima (pilihan cepat dari Master Pegawai), **Tanggal Aktual Surat (`letter_date`)**, kerahasiaan, dan **wajib unggah file lampiran**, lalu klik **Simpan Surat**.

### 6.2 Alur Approval, Revisi & Follow-Up
1. Konsep Surat Keluar dari Staf Sekretariat berstatus `Menunggu Approval` dan tersembunyi dari PIC Departemen (`auditee`) hingga disetujui Pimpinan.
2. Jika ditolak (`Ditolak`), Staf cukup mengklik ikon **Pensil (Ubah Surat)** untuk memperbaiki isi/lampiran; saat disimpan, status otomatis kembali ke `Menunggu Approval`.
3. Pada **Surat Eksternal**, klik tombol **Tindak Lanjut** untuk memperbarui status *Follow-Up* (`Belum Tindak Lanjut` $\rightarrow$ `Dalam Proses` $\rightarrow$ `Selesai`) beserta catatan hasilnya.
4. **Filter Tahun Dinamis:** Dropdown tahun ditarik otomatis dari tanggal aktual surat (`letter_date`) tanpa batas tahun statis.

---

## 7. Modul Lembar Disposisi Digital Multi-Tujuan (`/dispositions`)

### 7.1 Menerbitkan Disposisi ke Banyak Tujuan *(Pimpinan, PJS, atau Super Admin)*
1. Buka menu **Lembar Disposisi**, lalu klik **Terbitkan Disposisi**.
2. Pilih **Surat Terkait** (surat masuk atau surat tembusan).
3. Pada kolom **Diteruskan Kepada**, pilih **satu atau banyak penerima sekaligus** (misal 5–7 tujuan: Komite Audit, SPI, Finance, dll.).
4. Pilih **Sifat Surat Resmi**: **`Biasa`**, **`Segera`**, atau **`Rahasia`**.
5. Pilih **Instruksi Pimpinan** dari Data Master (*Untuk Ditindaklanjuti*, *Untuk Diketahui*, *Untuk Dibalas*, *Untuk Dikoordinasikan*, *Dipelajari*, atau *Diarsipkan*), tentukan batas waktu dan catatan tambahan, lalu klik **Kirim Disposisi**.
6. Sistem otomatis mengirimkan **notifikasi lonceng** secara akurat ke akun masing-masing penerima yang dipilih.

### 7.2 Cetak PDF Resmi & Laporan Tindak Lanjut
1. Klik tombol **Unduh PDF** pada tabel atau detail disposisi untuk mencetak **Lembar Disposisi Resmi** ber-Kop Komisaris PT Bumi Siak Pusako.
2. Penerima disposisi mengklik **Tindak Lanjut** untuk memperbarui progres (`Belum Diproses` $\rightarrow$ `Dalam Proses` $\rightarrow$ `Selesai`) beserta catatan penyelesaiannya.

---

## 8. Modul Manajemen Rapat (`/meetings`) & E-Notulen & Risalah (`/minutes`)

Sistem memisahkan aktivitas **penjadwalan rapat** dan **repositori arsip notulen** menjadi **2 menu di Sidebar** agar rapi, namun keduanya **terintegrasi penuh pada 1 basis data**.

### 8.1 Menu `Manajemen Rapat` (`/meetings`) — Penjadwalan, Undangan Fisik & RSVP
1. Buka menu **Manajemen Rapat**, lalu klik **Jadwalkan Rapat**.
2. Isi agenda, jenis rapat, mode pelaksanaan (**Offline** dari Master Ruangan / **Online** dari Master Platform), tanggal mulai/selesai, jam, dan tingkat kerahasiaan.
3. Tambahkan peserta undangan dari dropdown **Master Pegawai** dan/atau ketik email tamu eksternal secara manual.
4. Unggah **File Dokumen Fisik Undangan Resmi / Materi** pada kolom lampiran.
5. Klik **Jadwalkan Rapat**. Sistem menetapkan status `Terjadwal` dan mengirimkan **Email Undangan Resmi** ke seluruh peserta lengkap dengan:
   - **File fisik undangan** yang otomatis terlampir (*email attachment*).
   - **Tombol Konfirmasi Kehadiran (RSVP):** Peserta dapat langsung mengklik **Hadir** atau **Tidak Hadir** (+ mengisi alasan/perwakilan) dari dalam email **tanpa harus login**.
6. Status kehadiran (`Hadir`, `Tidak Hadir`, `Menunggu Konfirmasi`) langsung tampil pada halaman detail rapat, dan pembuat rapat otomatis menerima notifikasi jika ada peserta yang berhalangan hadir.
7. Setelah rapat usai dilaksanakan, Pimpinan atau Super Admin mengklik **Tandai Rapat Selesai & Buka E-Notulen** agar statusnya berubah menjadi **`Selesai`** dan rapat otomatis masuk ke repositori **E-Notulen & Risalah**.

### 8.2 Menu `E-Notulen & Risalah` (`/minutes`) — Repositori Terpadu & Arsip Rapat Lalu
Menu ini mengumpulkan seluruh notulen rapat yang telah **`Selesai`** (baik hasil penjadwalan baru maupun arsip rapat lampau) dalam satu tempat lengkap dengan **Filter Tahun Dinamis** dan tombol **Reset Filter**.

#### A. Mencatat / Mengunggah Notulen Rapat Lalu (Arsip Historis)
1. Buka menu **E-Notulen & Risalah** di Sidebar, lalu klik tombol **`+ Catat / Unggah Notulen Rapat Lalu`**.
2. Isi data pokok arsip yang ringkas: **Judul / Agenda Rapat**, **Tanggal Pelaksanaan** *(mendukung tanggal tahun-tahun sebelumnya, misal 2023/2024/2025)*, **Jenis Rapat**, dan **Klasifikasi Kerahasiaan**. *(Tidak perlu mengisi jam, ruangan, atau email peserta).*
3. Pilih **Metode Pengisian (Hybrid)**:
   - **Opsi 1 — Unggah File Notulen Fisik (PDF/DOC/DOCX):** Jika notulen lama sudah tersedia dalam bentuk file scan bertanda tangan, langsung unggah file tersebut (maks. 10MB) lalu klik **Simpan Arsip**.
   - **Opsi 2 — Ketik Manual 6 Poin E-Notulen:** Jika file PDF tidak tersedia, pilih metode ketik manual lalu klik **Simpan & Lanjut Ketik E-Notulen** untuk langsung diarahkan ke formulir 6 poin.
4. Data langsung tersimpan dengan status **`Selesai`** (bertanda badge `Arsip Lampau`) dan **tidak mengirimkan email undangan maupun RSVP** ke siapa pun.

#### B. Mengisi & Mengunduh E-Notulen Hybrid (`Pages/Meetings/Show.jsx`)
Pada halaman detail E-Notulen rapat berstatus `Selesai`, pengguna bebas menggunakan salah satu metode atau **keduanya sekaligus**:
1. **Panel Dokumen File Notulen Fisik:** Unggah, ganti, atau klik **Unduh File Notulen** untuk mengunduh dokumen asli/scan dari *private storage* yang aman.
2. **Panel Input Manual E-Notulen (6 Poin Terstruktur + Kustomisasi Judul & Poin Tambahan VII dst.):** Isi Sub Agenda dan 6 poin formal (judul Poin I–VI dapat disesuaikan dan dapat menambah poin dinamis VII, VIII, dst.):
   - **I. Peserta Rapat**
   - **II. Dasar Pelaksanaan Rapat**
   - **III. Pembukaan**
   - **IV. Arahan Direktur, General Manager dan Paparan Manajer**
   - **V. Tanggapan dan Arahan Komisaris**
   - **VI. Keputusan Rapat / Tindak Lanjut**
3. Klik **Simpan E-Notulen**, lalu klik **Unduh PDF E-Notulen** untuk mencetak risalah resmi ber-Kop **KOMISARIS PT BUMI SIAK PUSAKO** (Logo SKK Migas kiri, Logo PT BSP kanan berulang tiap halaman, font Trebuchet MS, penomoran Romawi, dan blok tanda tangan dinamis Komisaris & Direktur).

---

## 9. Modul Pengaturan Sistem & Data Master *(Khusus Super Admin)*

Seluruh menu di dalam grup **Pengaturan Sistem** pada Sidebar **terkunci eksklusif hanya untuk Super Admin**:
1. **Kelola Pengguna (`/users`):** Mendaftarkan akun login dengan menautkannya ke **Data Master Pegawai**. Akun yang dinonaktifkan ditandai baris merah muda dan badge `Nonaktif`, serta dapat diaktifkan kembali (*Restore*).
2. **Kelola Hak Akses & PJS (`/permissions`):** Mengatur Matriks CRUD per pengguna (izin mengubah Data Master selalu terkunci untuk non-Super Admin) dan menetapkan penugasan **PJS** berbasis tanggal mulai & selesai yang otomatis gugur saat kedaluwarsa.
3. **Log Aktivitas / Audit Trail (`/activity-logs`):** Memantau riwayat mutasi sistem lengkap dengan modal **Komparasi Data (Old Value vs New Value)** secara berdampingan.
4. **10 Data Master Terpusat:** Master Peran (Role), Departemen (termasuk SPI sebagai unit tujuan), Pegawai (Nama, Email, Jabatan, Departemen), Tipe Dokumen, Jenis Rapat, Ruang Rapat, Platform Rapat, Kategori KPI, Periode KPI, dan Instruksi Disposisi.

---

## 10. Troubleshooting & FAQ Singkat (Untuk Kebutuhan Demo)

### Q1: Bagaimana cara memasukkan arsip notulen rapat tahun 2023/2024 yang sudah dalam bentuk file PDF scan, tanpa mengirim email ke peserta?
**Jawab:** Buka menu **E-Notulen & Risalah** di Sidebar, lalu klik **`+ Catat / Unggah Notulen Rapat Lalu`**. Isi judul, tanggal tahun lalu, jenis rapat, kerahasiaan, lalu unggah file PDF/Word-nya. Sistem otomatis menyimpan sebagai `Selesai` dengan label `Arsip Lampau` dan **tidak mengirim email apa pun**.

### Q2: Bagaimana jika rapat lama tersebut belum punya file PDF, apakah masih bisa diketik manual di sistem?
**Jawab:** **Bisa.** Pada modal **`+ Catat / Unggah Notulen Rapat Lalu`**, cukup pilih opsi **Ketik Manual 6 Poin E-Notulen** (tanpa wajib unggah file). Anda akan langsung diarahkan ke halaman formulir 6 poin E-Notulen dan bisa langsung mencetak PDF resmi ber-Kop Komisaris. Bahkan keduanya (ketik manual + unggah file scan bertanda tangan) bisa disimpan bersamaan dalam satu rapat.

### Q3: Mengapa formulir E-Notulen pada rapat baru yang baru saja dijadwalkan masih terkunci?
**Jawab:** Untuk rapat baru dari menu **Manajemen Rapat**, pengisian notulen dikunci selama status rapat masih `Terjadwal`. Setelah rapat selesai dilaksanakan, klik tombol **Tandai Rapat Selesai & Buka E-Notulen** agar formulir terbuka dan rapat muncul di menu **E-Notulen & Risalah**.

### Q4: Bagaimana cara mencatat surat dari pihak luar/Direksi yang hanya ditembuskan ke Komisaris?
**Jawab:** Pada form Catat Surat (Internal atau Eksternal), pilih arah surat **`Surat Tembusan` (`cc`)**. Surat tersebut akan tersimpan rapi di arsip Sekretariat Komisaris, terhitung pada grafik Dashboard, dan tetap dapat didisposisikan.

### Q5: Bisakah satu lembar disposisi diteruskan ke Komite Audit dan SPI sekaligus?
**Jawab:** **Bisa.** Kolom *Diteruskan Kepada* mendukung *multi-select* (bisa memilih banyak tujuan sekaligus), mengirimkan notifikasi lonceng ke masing-masing akun penerima, dan dapat dicetak menjadi PDF Lembar Disposisi Resmi.

### Q6: Apakah peserta rapat harus login ke sistem untuk mengonfirmasi kehadiran (RSVP)?
**Jawab:** **Tidak perlu.** Peserta cukup mengklik tombol **Hadir** atau **Tidak Hadir** langsung di dalam email undangan (beserta mengisi alasan jika berhalangan hadir), dan statusnya otomatis tercatat di halaman detail rapat.

### Q7: Mengapa tahun tertentu belum muncul di dropdown Filter Tahun pada Persuratan, Rapat, atau E-Notulen?
**Jawab:** Dropdown Filter Tahun bekerja secara **dinamis** dengan membaca langsung tahun dari tanggal aktual dokumen (`letter_date` / `meeting_date_start`) yang ada di database. Begitu Anda mencatat satu dokumen atau arsip rapat bertanggal tahun tersebut, pilihannya akan langsung muncul otomatis.