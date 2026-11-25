# Panduan Pengguna (User Manual)
## Sistem Integrasi SPI — PT Bumi Siak Pusako

**Versi Dokumen:** 2.0 (Sinkron Hingga Fase 18 — Siap Demo & Operasional)  
**Unit Pemilik:** Satuan Pengawasan Intern (SPI) PT Bumi Siak Pusako  
**Lingkup:** Panduan Operasional Lengkap untuk Super Admin, Manager SPI, Auditor / Staf SPI, dan Auditee (PIC Departemen)

---

## Daftar Isi

1. [Pendahuluan & Gambaran Umum Sistem](#1-pendahuluan--gambaran-umum-sistem)
2. [Panduan Akses & Navigasi Dasar](#2-panduan-akses--navigasi-dasar)
3. [Modul Dashboard Analitik (`/dashboard`)](#3-modul-dashboard-analitik-dashboard)
4. [Modul Target & Capaian KPI (`/kpis`)](#4-modul-target--capaian-kpi-kpis)
5. [Modul Dokumen Master SOP (`/documents`)](#5-modul-dokumen-master-sop-documents)
6. [Modul Persuratan Internal & Eksternal (`/letters/internal` & `/letters/external`)](#6-modul-persuratan-internal--eksternal-lettersinternal--lettersexternal)
7. [Modul Lembar Disposisi Digital (`/dispositions`)](#7-modul-lembar-disposisi-digital-dispositions)
8. [Modul Manajemen Rapat & E-Notulen (`/meetings`)](#8-modul-manajemen-rapat--e-notulen-meetings)
9. [Modul Pengaturan Sistem & Data Master (Khusus Super Admin)](#9-modul-pengaturan-sistem--data-master-khusus-super-admin)
10. [Troubleshooting & FAQ Singkat (Untuk Kebutuhan Demo)](#10-troubleshooting--faq-singkat-untuk-kebutuhan-demo)

---

## 1. Pendahuluan & Gambaran Umum Sistem

### 1.1 Tujuan & Manfaat Utama
**Sistem Integrasi SPI PT Bumi Siak Pusako** adalah aplikasi web internal berbasis dashboard yang dirancang untuk mendigitalisasi, menstandarisasi, dan mengintegrasikan seluruh aktivitas tata kelola pengawasan internal dalam satu platform terpusat.

Manfaat utama sistem bagi jajaran SPI dan manajemen PT Bumi Siak Pusako:
- **Kontrol Dokumen Terpusat:** Menghindari penggunaan pedoman/SOP kadaluarsa melalui mekanisme penomoran versi otomatis dan penyimpanan dokumen rahasia di *private storage*.
- **Tertib Administrasi Persuratan & Disposisi:** Penomoran surat keluar otomatis (*Auto-Numbering*), persetujuan berjenjang (*Approval*), pelacakan tindak lanjut (*Follow-Up*) audit eksternal, dan disposisi digital terukur.
- **Standarisasi E-Notulen & Kinerja (KPI):** Pencatatan risalah rapat 6 poin eksekutif yang dapat diekspor langsung ke PDF ber-Kop Surat Komisaris PT BSP, serta monitoring capaian KPI tahunan dengan ekspor PDF siap cetak.
- **Keamanan & Jejak Audit Penuh (*Audit Trail*):** Seluruh data utama menerapkan *Soft Deletes* (tidak pernah terhapus permanen dari database) dan setiap perubahan data terekam otomatis beserta perbandingan nilai lama dan baru.

### 1.2 Ruang Lingkup Modul
1. **Dashboard Analitik** (`/dashboard`)
2. **Target & Capaian KPI** (`/kpis`)
3. **Dokumen Master SOP** (`/documents`)
4. **Surat Internal** (`/letters/internal`) & **Surat Eksternal** (`/letters/external`)
5. **Lembar Disposisi Digital** (`/dispositions`)
6. **Manajemen Rapat & E-Notulen** (`/meetings`)
7. **Pengaturan Sistem & Data Master** *(Khusus Super Admin)*: Kelola Pengguna, Hak Akses & PJS, 10 Data Master Terpusat, dan Log Aktivitas.

### 1.3 Matriks Peran & Hak Akses (*Role-Based Access Control*)

Sistem menerapkan 4 peran inti yang dilindungi secara sistem:

| Modul / Fitur Utama | Super Admin *(IT / Admin SPI)* | Manager SPI *(Kepala Audit)* | Auditor / Staf SPI *(Pelaksana)* | Auditee *(PIC Departemen)* |
| :--- | :---: | :---: | :---: | :---: |
| **Dashboard Analitik** | Penuh | Penuh | Penuh | Terbatas Departemen |
| **Target & Capaian KPI** | CRUD & Update Progres | CRUD & Update Progres | Baca & Unduh PDF | Baca & Unduh PDF |
| **Dokumen Master SOP** | **CRUD Penuh** | Baca & Unduh Saja | Baca & Unduh Saja | Baca & Unduh Saja |
| **Surat Internal & Eksternal** | CRUD & Approval | Lihat Semua, Approval, Follow-Up | Catat/Edit Konsep & Follow-Up | **Hanya Baca Surat Dept Sendiri** (yang sudah Approved) & Isi Follow-Up Eksternal |
| **Lembar Disposisi Digital** | Terbitkan, Ubah, Hapus, Tindak Lanjut | Terbitkan, Ubah, Hapus, Tindak Lanjut | Lihat & Laporkan Tindak Lanjut | Tidak Berwenang |
| **Jadwal Rapat** | Jadwalkan, Ubah, Hapus | Jadwalkan, Ubah, Hapus | Lihat Jadwal | Hanya Lihat Jika Diundang |
| **E-Notulen & Cetak PDF** | Isi/Edit *(Saat Selesai)* & Unduh PDF | Isi/Edit *(Saat Selesai)* & Unduh PDF | Isi/Edit *(Saat Selesai)* & Unduh PDF | Baca *(Read-Only)* & Unduh PDF Jika Diundang |
| **Kelola Pengguna, Hak Akses & PJS, Data Master, Log Aktivitas** | **Wewenang Mutlak** | Tidak Diizinkan | Tidak Diizinkan | Tidak Diizinkan |

> **Catatan Fitur PJS (Penanggung Jawab Sementara):**  
> Apabila **Manager SPI** sedang cuti atau dinas luar, Super Admin dapat mendelegasikan wewenang manajerial (*Approval Surat Keluar*, *Penerbitan Disposisi*, *Penjadwalan Rapat*, dan *Pengelolaan KPI*) kepada seorang **Auditor** dalam rentang tanggal tertentu melalui menu **Hak Akses & PJS**. Hak PJS tersebut **gugur secara otomatis** begitu melewati tanggal selesai penugasan tanpa mengubah peran permanen staf tersebut.

---

## 2. Panduan Akses & Navigasi Dasar

### 2.1 Cara Login & Keamanan Akun
1. Buka alamat aplikasi melalui peramban web (*Google Chrome / Microsoft Edge*). Pengguna yang belum masuk akan otomatis diarahkan ke halaman **Masuk** (`/login`).
2. Masukkan **Alamat Email** resmi perusahaan dan **Kata Sandi** Anda.
3. *(Opsional)* Centang **Ingat saya di perangkat ini** jika menggunakan perangkat kerja pribadi.
4. Selesaikan verifikasi keamanan **Captcha (Cloudflare Turnstile)** di bawah kolom kata sandi hingga muncul tanda centang verifikasi.
5. Klik tombol hijau **Masuk**.

> **Proteksi Akun Nonaktif (*Soft Deleted*):**  
> Jika akun pengguna telah dinonaktifkan oleh Super Admin, sistem secara otomatis **memblokir proses login** dan menampilkan pesan penolakan, meskipun email dan kata sandi yang dimasukkan benar.

### 2.2 Profil Terintegrasi (Relasi Master Pegawai)
- Pada **Topbar** (bilah atas layar), sistem menampilkan **Nama Pengguna**, **Badge Peran (Role)**, serta **Unit Kerja / Departemen** Anda.
- Data identitas tersebut tidak diketik terpisah pada akun login, melainkan **ditarik otomatis melalui relasi (*join*) ke Data Master Pegawai (`employees`)**.
- Apabila pegawai mengalami mutasi departemen atau promosi jabatan, Super Admin cukup memperbarui data di **Data Master Pegawai**, maka tampilan profil akun dan unit kerja di seluruh sistem akan tersinkronisasi seketika (*Single Source of Truth*).

### 2.3 Navigasi Cerdas & Komponen Standar Antarmuka
1. **Search Menu di Sidebar:**
   - Gunakan kolom **Cari navigasi menu...** di bagian atas Sidebar hijau (`#194f2b`) untuk mencari halaman secara instan (misal ketik *"KPI"* atau *"Disposisi"*). Menu akan tersaring otomatis tanpa harus menggulir daftar.
2. **Notifikasi Interaktif di Topbar:**
   - Ikon **Lonceng** di kanan atas menampilkan angka *badge* merah sejumlah pemberitahuan yang belum dibaca.
   - Klik ikon lonceng untuk membuka daftar notifikasi rinci per item (*Persetujuan Surat Keluar*, *Revisi Surat Diajukan Kembali*, *Disposisi Surat Masuk*, *Tindak Lanjut Audit Eksternal*, *Jadwal Rapat*).
   - Notifikasi yang belum dibaca tampil dengan latar berbeda dan teks tebal. Klik item notifikasi untuk langsung diarahkan ke halaman dokumen/rapat terkait.
   - Klik tombol **Tandai Semua Dibaca** untuk membersihkan indikator seluruh notifikasi sekaligus.
3. **Standar Posisi Tombol Aksi di Tabel (`ActionButtons`):**
   - Seluruh tabel di aplikasi menempatkan kolom **Aksi** di **kolom paling kiri** agar mudah dijangkau tanpa perlu menggulir tabel ke kanan.
   - Ikon standar seragam di seluruh modul:
     - **Ikon Mata (Abu-abu/Hijau):** Lihat Detail Lengkap / Komparasi Data.
     - **Ikon Pensil (Biru):** Ubah / Edit Data.
     - **Ikon Tempat Sampah (Merah):** Hapus / Nonaktifkan Data (*Soft Delete*).
     - **Ikon Panah Putar (Hijau):** Aktifkan Kembali (*Restore* akun nonaktif).
4. **FilterBar & Tombol Reset Filter:**
   - Di atas setiap tabel tersedia bilah **FilterBar** yang memuat kolom pencarian (tekan tombol **Enter** untuk menjalankan pencarian) dan pilihan dropdown filter (*Tahun, Status, Kategori, Departemen, dll.*).
   - Begitu minimal **1 filter atau kata kunci pencarian** diisi, tombol **Reset** (ikon panah putar) akan muncul otomatis di sisi kanan bilah filter.
   - Klik tombol **Reset** untuk mengosongkan seluruh kriteria filter dan mengembalikan tabel ke kondisi awal secara instan dalam sekali klik.

---

## 3. Modul Dashboard Analitik (`/dashboard`)

Halaman utama **Dashboard Pengawasan Terpadu** difokuskan sepenuhnya pada ringkasan eksekutif dan visualisasi data interaktif.

### 3.1 Membaca Kartu Ringkasan & Grafik Visualisasi
1. **6 Kartu Ringkasan Statistik (*Summary Cards*):** Menampilkan angka agregat secara *real-time* sesuai filter aktif:
   - **Total Persuratan** *(Surat Masuk & Keluar)*
   - **Surat Masuk** *(Internal & Eksternal)*
   - **Surat Keluar** *(Internal & Eksternal)*
   - **Disposisi Aktif** *(Pending & Dalam Proses)*
   - **Dokumen Master** *(SOP, WI, Form Aktif)*
   - **Jadwal Rapat** *(Rapat Terjadwal)*
2. **Grafik Pergerakan Surat Masuk & Keluar (*Bar Chart*):** Menampilkan tren bulanan volume surat masuk (hijau) dibandingkan surat keluar (biru) sepanjang tahun berjalan atau tahun yang dipilih.
3. **Grafik Distribusi Surat per Departemen (*Donut / Pie Chart*):** Menampilkan sebaran persuratan antar unit kerja PT BSP. Arahkan kursor (*hover*) pada potongan grafik untuk melihat *tooltip* rincian jumlah surat beserta persentasenya.
4. **Panel Bawah:** Menampilkan ringkasan **Jadwal Rapat Mendatang** dan **Jejak Audit Terkini** (*Activity Feed*).

### 3.2 Menggunakan Filter Interaktif Dashboard
1. Pada bilah **Filter Statistik Grafik**, pilih kombinasi filter yang diinginkan:
   - **Tahun:** Memilih tahun arsip secara dinamis atau *Semua Tahun*.
   - **Bulan:** Menyaring data spesifik pada bulan tertentu (Januari–Desember).
   - **Departemen:** Menyaring statistik surat yang berkaitan dengan departemen tertentu.
2. Seluruh kartu metrik dan grafik akan diperbarui secara instan tanpa memuat ulang seluruh halaman.
3. Klik tombol **Reset** di ujung kanan bilah filter untuk mengembalikan dashboard ke tampilan *default*.

---

## 4. Modul Target & Capaian KPI (`/kpis`)

Modul ini terpisah sebagai menu mandiri di Sidebar (**Target & Capaian KPI**) untuk memantau pencapaian Indikator Kinerja Kunci tahunan SPI.

### 4.1 Menambah Target KPI Baru *(Super Admin, Manager SPI, atau PJS)*
1. Buka menu **Target & Capaian KPI** di Sidebar.
2. Klik tombol **Tambah Target KPI** di pojok kanan atas panel KPI.
3. Lengkapi formulir pada modal **Tambah Target KPI Baru**:
   - **Nama Indikator Kinerja (KPI):** Ketik rumusan target kerja (contoh: *Penyelesaian Program Kerja Pengawasan Tahunan (PKPT)*).
   - **Kategori KPI:** Pilih kategori dari Data Master (*Operasional Audit, Kepatuhan & Tata Kelola, dll.*).
   - **Tahun Periode KPI:** Pilih tahun evaluasi dari Data Master (periode aktif berlabel `Aktif Berjalan` otomatis terpilih).
   - **Nilai Target**, **Realisasi Saat Ini**, dan **Satuan Ukur** (contoh: `%`, `Hari`, `Dokumen`).
   - **Polaritas Target:** Pilih arah keberhasilan target:
     - **Positif (Makin Tinggi Baik):** Capaian 100% tercapai jika `Realisasi ≥ Target` *(misal: Persentase penyelesaian PKPT 100%)*.
     - **Negatif (Makin Rendah Baik):** Capaian 100% tercapai jika `Realisasi ≤ Target` *(misal: Lama penyelesaian laporan ≤ 5 hari atau jumlah temuan berulang)*.
     - *Sistem otomatis menampilkan kotak panduan penjelasan singkat di bawah pilihan polaritas saat Anda memilih salah satunya.*
   - **Status Ketercapaian** & **Catatan Evaluasi**.
4. Klik tombol **Simpan KPI**.

### 4.2 Memperbarui Progres & Mengunggah Bukti Kinerja (*Evidence*)
1. Pada kartu KPI yang ingin diperbarui, klik tombol **Update Progres**.
2. Masukkan angka **Realisasi Terbaru**, perbarui **Status Ketercapaian**, dan tuliskan **Catatan Progres**.
3. Unggah berkas dokumen pendukung (**Bukti Capaian / Evidence** — format `pdf, doc, docx, xls, xlsx, jpg, png`, maks. 10MB).
4. Klik **Simpan Progres**. Sistem otomatis menghitung ulang persentase ketercapaian dan menggerakkan *progress bar* sesuai polaritas target.
5. Untuk melihat dokumen bukti yang sudah diunggah, klik tautan **Unduh Bukti** di sudut kiri bawah kartu KPI.

### 4.3 Filter KPI, Report Summary & Cetak PDF
1. Gunakan **FilterBar** di bagian atas halaman untuk mencari berdasarkan kata kunci, **Tahun Periode KPI**, **Kategori**, atau **Status**. Klik **Reset** untuk kembali ke periode aktif berjalan.
2. Klik tombol **Report Summary** untuk melihat jendela ringkasan rekapitulasi seluruh capaian KPI pada periode yang dipilih.
3. Di dalam modal ringkasan tersebut, klik tombol **Unduh PDF** untuk mengunduh laporan resmi siap cetak ber-Kop Surat PT Bumi Siak Pusako sebagai bahan presentasi rapat manajemen.

---

## 5. Modul Dokumen Master SOP (`/documents`)

Modul **Dokumen Master SOP & Pedoman** berfungsi sebagai perpustakaan digital terkendali untuk Manual, SOP, *Work Instruction* (WI), dan Formulir resmi perusahaan.

### 5.1 Mengunggah Dokumen Baru & Revisi Versi Otomatis *(Khusus Super Admin)*
1. Buka menu **Dokumen Master SOP** di Sidebar.
2. Klik tombol **Tambah Dokumen**.
3. Pilih **Departemen Pemilik** dan **Tipe Dokumen** (ditarik dinamis dari Data Master Tipe Dokumen). Sistem dapat membantu menghasilkan **Nomor Dokumen** baku secara otomatis.
4. Isi **Judul Dokumen**, **Tanggal Berlaku (TMT)**, **Tanggal Kadaluarsa (Retensi 3 Tahun)**, dan **Tingkat Kerahasiaan** (`Biasa`, `Terbatas`, `Rahasia`, `Sangat Rahasia`).
5. Unggah file dokumen resmi (maks. 10MB) dan klik **Simpan Dokumen**.

> **Mekanisme Versi Otomatis (*Auto-Versioning*):**  
> Dokumen baru dimulai dari versi `v01` dengan status **`TERKENDALI`**. Apabila di kemudian hari dokumen dengan nomor yang sama direvisi/diperbarui, sistem otomatis menaikkan versi menjadi `v02`, `v03`, dst., dan **secara otomatis mengubah status versi sebelumnya menjadi `KADALUARSA`** (dipindahkan ke tab Arsip Kadaluarsa).

### 5.2 Melihat, Memfilter & Mengunduh Dokumen *(Semua Peran)*
1. Gunakan tab navigasi di atas bilah filter untuk beralih antara:
   - **Dokumen Terkendali (Aktif)**
   - **Arsip Kadaluarsa (Retensi 3 Thn)**
   - **Seluruh Dokumen**
2. Gunakan **FilterBar** untuk mencari nomor/judul dokumen, memfilter berdasarkan **Departemen**, atau **Tipe Dokumen**. Klik **Reset** untuk mengosongkan filter.
3. Klik ikon **Mata (Lihat Detail)** pada kolom **Aksi** untuk membaca informasi lengkap dokumen, lalu klik tombol **Unduh Dokumen** untuk mengunduh file melalui jalur penyimpanan aman (*Private Storage*).

---

## 6. Modul Persuratan Internal & Eksternal (`/letters/internal` & `/letters/external`)

Persuratan dibagi tegas menjadi dua menu: **Surat Internal** (korespondensi antar unit kerja internal PT BSP) dan **Surat Eksternal** (korespondensi dengan pihak luar seperti SKK Migas, DLH, atau Auditor Eksternal, lengkap dengan pelacakan *Follow-Up*).

### 6.1 Mencatat Konsep Surat Baru *(Super Admin & Auditor)*
1. Buka menu **Surat Internal** atau **Surat Eksternal**, lalu klik tombol **Catat Surat Internal** / **Catat Surat Eksternal**.
2. Pilih **Arah Alur Surat** (`Surat Masuk` atau `Surat Keluar`) dan **Kode Jenis Surat** (`ST`, `PA`, `DT`, `KF`, `TL`, `KS`, `KP`, `UM`, `LHA`, `LAP`).
   - Untuk **Surat Keluar**, nomor surat resmi otomatis di-*generate* sesuai rumus baku SPI PT BSP (contoh: `045/SPI/ST/X/2026`).
   - Untuk **Surat Masuk Eksternal**, ketik nomor surat resmi secara manual sesuai dokumen aslinya.
3. Isi **Perihal Surat**, **Asal Surat / Pengirim** (mendukung *auto-complete* riwayat instansi), **Departemen Tujuan**, dan **Pejabat / PIC Penerima** (tersedia pilihan cepat dari **Master Pegawai**).
4. Tentukan **Tanggal Surat** *(tanggal aktual dokumen)*, **Tanggal Diterima** (untuk surat masuk), dan **Kerahasiaan**.
5. Khusus **Surat Eksternal**, tentukan status awal **Pelacakan Tindak Lanjut (Follow-Up)** dan **Tenggat Waktu Follow-Up**.
6. **Wajib:** Unggah **File Lampiran Surat** (`pdf, doc, docx, xls, xlsx, jpg, png`, maks. 10MB).
7. Klik **Simpan Surat**.

### 6.2 Alur Approval Surat Keluar & Siklus Revisi *(Manager SPI & Auditor)*
1. Surat keluar yang dibuat oleh **Auditor** otomatis berstatus **`Menunggu Approval`** (`pending_approval`) dan langsung memicu notifikasi ke **Manager SPI** (atau PJS Manager SPI).
2. **Manager SPI** membuka daftar surat, lalu mengklik tombol **Approval** pada baris surat terkait.
3. Pada modal **Persetujuan Surat Keluar (Approval)**, Manager memilih:
   - **Setujui Surat (`Disetujui`):** Surat resmi disahkan, nomor surat terkunci, Auditor mendapat notifikasi persetujuan, dan surat **baru mulai muncul serta mengirim notifikasi ke Auditee tujuan**.
   - **Tolak / Revisi (`Ditolak`):** Manager menuliskan arahan perbaikan pada kolom **Catatan / Arahan Manager**. Auditor mendapat notifikasi revisi.
4. **Revisi Tanpa Membuat Surat Baru:** Jika ditolak, Auditor cukup klik ikon **Mata** untuk membaca catatan revisi Manager, lalu klik ikon **Pensil (Ubah Surat)** untuk memperbaiki isi/lampiran dan menyimpannya kembali. Status surat **otomatis kembali ke `Menunggu Approval`** dan sistem mengirim notifikasi baru (*Revisi Surat Keluar Diajukan Kembali*) kepada Manager SPI.

> **Kerahasiaan Draf Surat terhadap Auditee:**  
> Selama surat keluar masih berstatus `Menunggu Approval` atau `Ditolak`, surat tersebut **tersembunyi sepenuhnya dari akun Auditee** dan tidak mengirimkan notifikasi apa pun ke Auditee hingga disetujui resmi oleh Manager SPI.

### 6.3 Tindak Lanjut (*Follow-Up*) Surat Eksternal & Filter Tahun Dinamis
1. Pada menu **Surat Eksternal**, klik tombol **Tindak Lanjut** pada kolom Aksi *(tersedia bagi SPI dan bagi Auditee khusus untuk surat yang ditujukan ke departemennya)*.
2. Perbarui **Status Tindak Lanjut** menggunakan pilihan yang ramah pengguna:
   - **Belum Tindak Lanjut (Pending)**
   - **Dalam Proses (In Progress)**
   - **Selesai (Completed)**
   - **Tidak Perlu**
3. Perbarui **Tenggat Waktu Penyelesaian** dan isi **Catatan Hasil Tindak Lanjut**, lalu klik **Simpan Tindak Lanjut**.
4. **Filter Tahun Dinamis:** Dropdown **Semua Tahun** pada FilterBar menarik daftar tahun secara otomatis berdasarkan **tanggal aktual surat (`letter_date`)** yang tersimpan di database (bukan `created_at` dan tanpa batas tahun statis), sehingga arsip surat tahun berapa pun tetap dapat dicari. Klik **Reset** untuk mengembalikan tampilan awal.

---

## 7. Modul Lembar Disposisi Digital (`/dispositions`)

Modul ini digunakan pimpinan SPI untuk mendelegasikan instruksi kerja secara terukur atas surat masuk.

### 7.1 Menerbitkan Lembar Disposisi *(Manager SPI, PJS, atau Super Admin)*
1. Buka menu **Lembar Disposisi** di Sidebar.
2. Gunakan tab di bagian atas untuk memilah tampilan: **Semua Disposisi**, **Tugas Saya (Disposisi Masuk)**, atau **Instruksi Saya (Disposisi Keluar)**.
3. Klik tombol **Terbitkan Disposisi**.
4. Lengkapi formulir:
   - **Surat Masuk Terkait:** Pilih surat yang akan didisposisikan.
   - **Ditujukan Kepada (Penerima):** Pilih Auditor / Staf pelaksana.
   - **Instruksi Disposisi:** Pilih arahan dinamis dari **Data Master Instruksi Disposisi** (*Ditindaklanjuti, Untuk Diketahui, Dibalas, Dikoordinasikan, Dipelajari, Diarsipkan, dll.*).
   - **Derajat Kecepatan:** Pilih prioritas kerja (`Biasa`, `Segera`, atau `Kilat`).
   - **Batas Waktu (Tenggat)** dan **Catatan / Arahan Tambahan**.
5. Klik **Kirim Disposisi**.

### 7.2 Menindaklanjuti & Menyelesaikan Disposisi *(Auditor / Penerima)*
1. Buka menu **Lembar Disposisi** (secara otomatis menampilkan daftar tugas disposisi untuk Anda).
2. Klik ikon **Mata (Lihat Detail)** untuk meninjau surat terkait dan arahan lengkap pimpinan.
3. Klik tombol **Tindak Lanjut** pada kolom Aksi.
4. Ubah status progres dari **Belum Diproses** $\rightarrow$ **Dalam Proses** $\rightarrow$ **Selesai**, tuliskan **Catatan Laporan Penyelesaian**, lalu klik **Simpan**.
5. Gunakan **FilterBar** (*Pencarian, Tahun Dinamis, Derajat, Status*) dan tombol **Reset** untuk mencari riwayat disposisi dengan cepat.

---

## 8. Modul Manajemen Rapat & E-Notulen (`/meetings`)

### 8.1 Menjadwalkan Rapat & Pengiriman Email Undangan *(Manager SPI, PJS, atau Super Admin)*
1. Buka menu **Manajemen Rapat & E-Notulen**, lalu klik tombol **Jadwalkan Rapat**.
2. Isi **Perihal / Agenda Rapat** dan pilih **Jenis Rapat Audit** (dari Data Master Jenis Rapat, misal *Entry Meeting* atau *Exit Meeting*).
3. Pilih **Mode Pelaksanaan**:
   - **Offline (Tatap Muka):** Pilih lokasi ruangan dari **Data Master Ruang Rapat**.
   - **Online (Virtual):** Pilih platform dari **Data Master Platform Rapat** (*Zoom Meeting, Microsoft Teams, Google Meet, dll.*) dan masukkan tautan rapat (*Link Meeting*).
4. Tentukan **Tanggal Mulai** dan **Tanggal Selesai** *(mendukung agenda rapat multi-hari)*, **Jam Mulai & Selesai**, serta **Tingkat Kerahasiaan** (`Biasa`, `Terbatas`, `Rahasia`).
5. **Menambahkan Daftar Peserta Undangan:**
   - **Pegawai Internal PT BSP:** Pilih nama dari dropdown **Master Pegawai** — alamat email otomatis ditambahkan sebagai *tag/chip* undangan.
   - **Tamu Eksternal:** Ketik langsung alamat email tamu luar pada kolom input email manual lalu tekan **Enter** atau klik tombol tambah.
6. *(Opsional)* Unggah **Lampiran Materi / Absensi Rapat** (maks. 10MB).
7. Klik **Jadwalkan Rapat**. Sistem secara otomatis berstatus **`Terjadwal`** dan mengirimkan **Email Undangan Resmi** ke seluruh peserta terdaftar.
8. **Saat Mengubah Jadwal (Edit):** Tersedia kotak centang **Kirim ulang notifikasi email revisi ke peserta** agar seluruh peserta otomatis menerima pemberitahuan perubahan jadwal/lokasi.

### 8.2 Mengisi E-Notulen 6 Poin Terstruktur
1. Pada tabel daftar rapat, klik tombol hijau **E-Notulen** pada kolom paling kiri.
2. Selama status rapat masih **`Terjadwal`**, formulir E-Notulen akan berada dalam kondisi **Terkunci** demi menjaga validitas pencatatan.
3. Setelah rapat selesai dilaksanakan, Manager SPI / Super Admin mengklik tombol **Tandai Rapat Selesai & Buka E-Notulen** untuk mengubah status rapat menjadi **`Selesai`**.
4. Setelah terbuka, **Auditor / Manager SPI / Super Admin** dapat mengisi formulir **Catatan E-Notulen Digital (Level Eksekutif)** yang terdiri dari **Sub Agenda** dan **6 Poin Terstruktur**:
   - **I. Peserta Rapat**
   - **II. Dasar Pelaksanaan Rapat**
   - **III. Pembukaan**
   - **IV. Arahan Direktur, General Manager dan Paparan Manajer**
   - **V. Tanggapan dan Arahan Dewan Komisaris**
   - **VI. Keputusan Rapat**
5. Klik **Simpan E-Notulen** untuk menyimpan risalah secara permanen.

### 8.3 Mengunduh PDF Notulen Resmi Ber-Kop Komisaris
1. Pada halaman **Risalah E-Notulen Rapat** yang telah berstatus **`Selesai`**, klik tombol merah **Unduh PDF** di sudut kanan atas.
2. Sistem otomatis menghasilkan berkas PDF formal siap cetak dengan standar korporasi:
   - **Kop Surat Resmi:** *KOMISARIS PT. BUMI SIAK PUSAKO* dengan Logo SKK Migas (kiri) dan Logo PT BSP (kanan) yang **berulang otomatis di setiap halaman**.
   - **Tipografi & Format:** Font formal **Trebuchet MS**, penomoran Romawi **I–VI** sejajar rapi, penomoran halaman otomatis (`Halaman X dari Y`), dan *watermark* **`RAHASIA`** apabila sifat rapat diatur sebagai Rahasia.
   - **Blok Pengesahan Ganda:** Kolom tanda tangan resmi atas nama **Heriyanto (Komisaris)** dan **Robi Junipa (Direktur)**.

---

## 9. Modul Pengaturan Sistem & Data Master *(Khusus Super Admin)*

Seluruh menu pada bagian ini terletak di dalam grup **Pengaturan Sistem** pada Sidebar dan **terkunci eksklusif hanya untuk Super Admin**.

### 9.1 Kelola Pengguna (`/users`)
1. Klik **Tambah Pengguna** untuk mendaftarkan akun login baru.
2. Pada kotak rekomendasi di bagian atas modal, pilih pegawai dari dropdown **Pilih Pegawai dari Master Data (Rekomendasi)** — kolom *Nama Lengkap*, *Alamat Email*, dan *Unit Kerja / Departemen* akan **otomatis terisi dan tertaut** ke profil pegawai.
3. Masukkan **Kata Sandi** (minimal 8 karakter) dan pilih **Peran Utama (Role)** dari Data Master Peran, lalu klik **Daftarkan Pengguna**.
4. **Indikator Akun Nonaktif:** Jika akun dihapus (*soft delete*), baris akun tetap tercatat demi riwayat arsip dengan **latar merah muda** dan badge **`Nonaktif`**. Super Admin dapat mengaktifkannya kembali kapan saja lewat tombol **Aktifkan Kembali** (ikon panah putar hijau).
5. Gunakan **FilterBar** (*Cari Nama/Email, Filter Peran, Filter Departemen*) dan tombol **Reset** untuk mengelola daftar akun.

### 9.2 Kelola Hak Akses & PJS (`/permissions`)
1. Pilih salah satu nama pengguna pada panel **Daftar Pengguna** di sisi kiri layar (tersedia kolom pencarian cepat).
2. **Penugasan PJS (Panel Kanan Atas):**
   - Pilih **Jabatan PJS yang Ditugaskan** (`Manager SPI`).
   - Tentukan **Tanggal Mulai Tugas** dan **Tanggal Selesai Tugas**.
   - Klik **Tetapkan Penugasan PJS**. Status akan tampil sebagai `PJS AKTIF` (atau `PJS TERJADWAL` jika belum masuk tanggal mulai, dan `PJS KEDALUWARSA` saat melewati tanggal akhir).
   - Klik **Cabut Status PJS** jika delegasi ingin diakhiri lebih awal.
3. **Matriks CRUD Hak Akses (Panel Kanan Bawah):**
   - Centang atau hapus centang izin spesifik (*Create, Read, Update, Delete*) per modul untuk pengguna tersebut, lalu klik simpan.
   - *Demi keamanan, izin mengubah **Pengaturan Data Master** tidak pernah dimunculkan pada matriks peran lain dan tetap menjadi otoritas mutlak Super Admin.*

### 9.3 Log Aktivitas / Audit Trail (`/activity-logs`)
1. Membuka seluruh rekaman aktivitas sistem (penambahan, pembaruan, penghapusan data, persetujuan surat, hingga login/logout) lengkap dengan **Waktu**, **Pengguna**, **Badge Aksi Terhumanisasi**, **Deskripsi**, dan **IP Address**.
2. Gunakan **FilterBar** (*Cari user/deskripsi/IP* dan dropdown **Semua Tipe Aksi**) beserta tombol **Reset**.
3. Pada baris yang memiliki perubahan nilai data, klik ikon **Mata (Lihat Komparasi Perubahan Data)** di kolom paling kiri untuk membuka modal perbandingan **Data Sebelum (*Old Value*)** vs **Data Sesudah (*New Value*)** secara berdampingan.

### 9.4 Pengelolaan 10 Data Master Terpusat
Seluruh Data Master mendukung operasi standar **Tambah**, **Cari**, **Ubah**, dan **Hapus (*Soft Delete*)**:

| Nama Menu Data Master | Rute URL | Fungsi & Dampak di Sistem |
| :--- | :--- | :--- |
| **Data Master Peran (Role)** | `/master-roles` | Mengelola opsi *Peran Utama* pada pendaftaran pengguna. Kode unik & urutan digenerate otomatis oleh sistem; 4 peran inti (`super_admin`, `manager_spi`, `auditor`, `auditee`) dilindungi dari penghapusan. |
| **Data Master Departemen** | `/departments` | Mengelola daftar kode & nama unit kerja PT BSP untuk pemilik SOP, tujuan surat, dan profil pegawai. |
| **Data Master Pegawai** | `/employees` | Mengelola daftar seluruh karyawan PT BSP (**Nama, Email, Jabatan, Departemen**) sebagai sumber profil akun pengguna (`users`) sekaligus referensi undangan rapat & penerima surat. |
| **Data Master Tipe Dokumen** | `/document-types` | Mengelola klasifikasi dokumen pedoman (*SOP, WI, MAN, FORM, dll.*) pada modul Dokumen Master SOP. |
| **Data Master Jenis Rapat** | `/meeting-types` | Mengelola kategori agenda rapat (*Entry Meeting, Exit Meeting, Rapat Pimpinan, dll.*). |
| **Data Master Ruang Rapat** | `/meeting-rooms` | Mengelola daftar ruangan fisik PT BSP untuk rapat mode **Offline**. |
| **Data Master Platform Rapat** | `/meeting-platforms` | Mengelola daftar aplikasi rapat virtual (*Zoom, Google Meet, MS Teams*) untuk rapat mode **Online**. |
| **Data Master Kategori KPI** | `/kpi-categories` | Mengelola pengelompokan indikator kinerja pada modul KPI. |
| **Data Master Periode KPI** | `/kpi-periods` | Mengelola daftar tahun buku KPI serta menentukan tahun mana yang berstatus **`Aktif Berjalan`**. |
| **Data Master Instruksi Disposisi** | `/disposition-instructions` | Mengelola daftar pilihan arahan resmi pimpinan pada formulir Lembar Disposisi. |

---

## 10. Troubleshooting & FAQ Singkat (Untuk Kebutuhan Demo)

### Q1: Mengapa formulir E-Notulen terkunci dan tombol Unduh PDF belum muncul?
**Jawab:** Sesuai prosedur audit, pengisian notulen hasil rapat dan pencetakan risalah PDF resmi hanya diizinkan setelah rapat selesai dilaksanakan. Pastikan **Manager SPI** atau **Super Admin** telah mengklik tombol **Tandai Rapat Selesai & Buka E-Notulen** pada halaman detail rapat agar statusnya berubah dari `Terjadwal` menjadi `Selesai`.

### Q2: Mengapa tahun tertentu (misalnya tahun 2020 atau 2023) tidak muncul di dropdown Filter Tahun pada modul Persuratan atau Rapat?
**Jawab:** Dropdown Filter Tahun bekerja secara **dinamis** dengan membaca langsung tahun dari tanggal aktual dokumen (`letter_date` / `meeting_date_start`) yang ada di database. Jika suatu tahun belum muncul, artinya memang belum ada dokumen/rapat pada tahun tersebut. Begitu Anda mencatat satu dokumen bertanggal tahun tersebut, pilihannya akan langsung muncul otomatis.

### Q3: Jika konsep surat keluar Auditor ditolak oleh Manager SPI, apakah Auditor harus membuat surat baru dari awal?
**Jawab:** **Tidak perlu.** Auditor cukup membaca catatan arahan Manager pada detail surat (ikon Mata), lalu mengklik tombol **Ubah Surat (ikon Pensil)** untuk memperbaiki isi atau mengganti lampiran. Saat disimpan, sistem otomatis mengembalikan status surat ke **`Menunggu Approval`** dan mengirimkan notifikasi pengajuan ulang kepada Manager SPI agar nomor surat resmi tidak terbuang/bolong.

### Q4: Mengapa Auditee belum melihat surat keluar yang baru saja dibuat oleh Auditor?
**Jawab:** Demi menjaga kerahasiaan draf internal audit, surat keluar yang masih berstatus **`Menunggu Approval`** atau **`Ditolak`** disembunyikan sepenuhnya dari akun Auditee. Surat baru akan tampil di akun Auditee (khusus departemen tujuan) dan memicu notifikasi pada detik **Manager SPI mengklik Setujui Surat (`Approved`)**.

### Q5: Bagaimana jika Manager SPI sedang cuti atau dinas luar, sementara ada surat keluar mendesak yang butuh persetujuan?
**Jawab:** Super Admin cukup membuka menu **Pengaturan Sistem $\rightarrow$ Hak Akses & PJS**, memilih salah seorang Auditor senior, lalu menetapkan penugasan **PJS Manager SPI** lengkap dengan **Tanggal Mulai** dan **Tanggal Selesai**. Selama periode tersebut, Auditor tersebut dapat menyetujui surat dan menerbitkan disposisi, dan wewenangnya akan gugur otomatis setelah tanggal selesai berakhir.

### Q6: Mengapa tombol "Masuk" pada halaman Login tidak bisa diklik (redup/disabled)?
**Jawab:** Halaman login dilindungi oleh verifikasi keamanan **Cloudflare Turnstile Captcha**. Pastikan widget keamanan di atas tombol **Masuk** telah selesai memverifikasi hingga muncul tanda centang hijau sebelum menekan tombol login.

### Q7: Saya sudah memindahkan departemen/jabatan pegawai di Data Master Pegawai, apakah perlu mengubah data akun di Kelola Pengguna lagi?
**Jawab:** **Tidak perlu.** Selama akun pengguna sudah ditautkan ke data pegawai (*Single Source of Truth*), perubahan departemen maupun jabatan di menu **Data Master Pegawai** akan langsung tersinkronisasi otomatis pada tabel **Kelola Pengguna**, profil **Topbar**, dan seluruh modul terkait.
