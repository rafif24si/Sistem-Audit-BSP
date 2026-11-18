# Database Schema - Sistem Integrasi SPI (MySQL Laragon)

*Catatan Penting: Seluruh tabel utama di bawah ini wajib menyertakan `$table->timestamps();` dan `$table->softDeletes();` (kecuali `activity_logs`).*

## 1. Tabel `departments` (Master Unit Kerja / Departemen PT BSP)
- `id`: bigint unsigned, PK
- `code`: varchar(20), unique (Contoh: `SPI`, `QHSE`, `FIN&ICT`, `HCM`, `SCM`, `OPS`, `CORSEC`)
- `name`: varchar(255) (Contoh: `Internal Audit (SPI)`, `Quality, Health, Safety & Environment`)
- `timestamps` & `softDeletes`

## 2. Tabel `users` (Akun Kredensial Pengguna Sistem)
- `id`: bigint unsigned, PK
- `employee_id`: foreignId (`employees.id`), nullable (Relasi/Join ke tabel `employees` untuk menarik profil, departemen, dan jabatan secara otomatis saat login)
- `name`: varchar(255) (Nama akun/sinkron dengan nama pegawai)
- `email`: varchar(255), unique (Kredensial login)
- `role`: varchar(50), default: 'auditor' *(Sebelumnya enum, kini merujuk pada kode master peran `master_roles.code`)*
- `password`: varchar(255)
- `timestamps` & `softDeletes`
*(Catatan Revisi Fase 17: Atribut `department_id` dan jabatan dipindahkan sepenuhnya agar melekat pada tabel `employees`. Jika kolom `department_id` masih ada untuk kompatibilitas mundur, sumber kebenaran utama/single source of truth tetap mengacu pada relasi `user->employee->department`).*

## 3. Tabel `master_documents` (Dokumen Master SOP, Manual, WI, Formulir)
- `id`: bigint unsigned, PK
- `document_number`: varchar(100), unique (Contoh: `QHSE-BSP/SOP/001`)
- `title`: varchar(255)
- `department_id`: foreignId (`departments.id`)
- `document_type`: enum('MAN', 'SOP', 'WI', 'FORM') *(Direvisi di Tabel 14 menjadi `document_type_id`)*
- `version`: varchar(10), default: '01' (Otomatis naik: `01`, `02`, `03`)
- `effective_date`: date (Tanggal berlaku / TMT)
- `expired_date`: date, nullable (Batas retensi 3 tahun)
- `control_status`: enum('TERKENDALI', 'TIDAK_TERKENDALI', 'KADALUARSA'), default: 'TERKENDALI'
- `confidentiality`: enum('Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'), default: 'Terbatas'
- `file_path`: varchar(255)
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 4. Tabel `letters` (Surat Internal & Surat Eksternal)
- `id`: bigint unsigned, PK
- `agenda_number`: varchar(100), nullable (Nomor agenda khusus surat masuk)
- `letter_number`: varchar(100), unique (Nomor surat resmi / auto-generated untuk surat keluar. Untuk eksternal diisi manual)
- `scope`: enum('internal', 'external') (Membedakan Surat Internal dan Eksternal)
- `direction`: enum('incoming', 'outgoing') (Surat Masuk atau Surat Keluar)
- `letter_type_code`: enum('ST', 'PA', 'DT', 'KF', 'TL', 'KS', 'KP', 'UM', 'LHA', 'LAP'), nullable
- `subject`: varchar(255) (Perihal surat)
- `sender`: varchar(255) (Asal surat)
- `recipient`: varchar(255) (Ditujukan kepada)
- `recipient_department_id`: foreignId (`departments.id`), nullable (Unit Kerja / Departemen Tujuan)
- `letter_date`: date (Tanggal surat aktual - **Acuan utama untuk Filter Tahun & Statistik Dashboard, BUKAN `created_at`**)
- `received_date`: date, nullable (Tanggal diterima jika surat masuk)
- `confidentiality`: enum('Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'), default: 'Terbatas'
- `approval_status`: enum('draft', 'pending_approval', 'approved', 'rejected'), default: 'approved' (Status persetujuan surat keluar)
- `approved_by`: foreignId (`users.id`), nullable (Manager SPI / Super Admin pemberi persetujuan)
- `approval_notes`: text, nullable (Catatan persetujuan / revisi)
- `file_path`: varchar(255) (Wajib lampiran)
- `followup_status`: enum('not_required', 'pending', 'in_progress', 'completed'), default: 'not_required' (Khusus pelacakan Follow-Up Surat Eksternal/Audit)
- `followup_notes`: text, nullable (Catatan hasil follow-up)
- `followup_due_date`: date, nullable (Tenggat waktu follow-up)
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 5. Tabel `dispositions` (Lembar Disposisi Digital)
- `id`: bigint unsigned, PK
- `letter_id`: foreignId (`letters.id`), onDelete cascade
- `from_user_id`: foreignId (`users.id`) (Pejabat pemberi disposisi / Manager SPI)
- `to_user_id`: foreignId (`users.id`) (Auditor / Staf penerima disposisi)
- `urgency`: enum('Biasa', 'Segera', 'Kilat'), default: 'Biasa'
- `instruction`: enum('Untuk Diketahui', 'Ditindaklanjuti', 'Dibalas', 'Dikoordinasikan', 'DipelaJari', 'Diarsipkan')
- `notes`: text, nullable (Catatan instruksi Manager)
- `due_date`: date (Tenggat penyelesaian disposisi - **Acuan Filter Tahun bersama `letter_date` surat terkait**)
- `status`: enum('pending', 'in_progress', 'completed'), default: 'pending'
- `completion_notes`: text, nullable (Laporan hasil tindak lanjut dari staf)
- `completed_at`: timestamp, nullable
- `timestamps` & `softDeletes`

## 6. Tabel `meetings` (Manajemen Rapat & E-Notulen)
- `id`: bigint unsigned, PK
- `title`: varchar(255) (Perihal / Agenda Rapat)
- `meeting_type`: varchar(255), default: 'Entry Meeting' (Dinamis mengambil dari tabel master `meeting_types`, seperti 'Entry Meeting', 'Exit Meeting', 'Rapat Pre-Job / Safety Briefing', dll.)
- `meeting_mode`: enum('Offline', 'Online'), default: 'Offline' (Pilihan pelaksanaan rapat Offline atau Online)
- `platform`: enum('Tatap Muka', 'Zoom', 'Google Meet', 'Microsoft Teams'), nullable, default: 'Tatap Muka' (Jika `meeting_mode` = 'Online', pilih `Zoom`, `Google Meet`, atau `Microsoft Teams`; jika `Offline`, bernilai `Tatap Muka` atau `null`)
- `meeting_date_start`: date (Tanggal mulai pelaksanaan rapat - **Acuan utama untuk Filter Tahun Rapat, BUKAN `created_at`**)
- `meeting_date_end`: date, nullable (Tanggal selesai jika lebih dari 1 hari)
- `start_time`: time
- `end_time`: time, nullable
- `location`: varchar(255) (Foreign id ke tabel `meeting_rooms` jika Offline, atau tautan/URL meeting jika Online)
- `invitees`: json (Daftar nama/user_id peserta undangan rapat)
- `discussion_points`: longText, nullable (Isi pembahasan rapat / Notulen. Hanya bisa diinput saat status Selesai)
- `decisions`: longText, nullable (Hasil keputusan / kesimpulan rapat. Hanya bisa diinput saat status Selesai)
- `minutes_attendees`: longText, nullable (Poin I E-Notulen: Peserta Rapat)
- `minutes_basis`: longText, nullable (Poin II E-Notulen: Dasar Pelaksanaan Rapat)
- `minutes_opening`: longText, nullable (Poin III E-Notulen: Pembukaan)
- `minutes_directions`: longText, nullable (Poin IV E-Notulen: Arahan Direktur, GM & Paparan Manajer)
- `minutes_responses`: longText, nullable (Poin V E-Notulen: Tanggapan dan Arahan Dewan Komisaris)
- `minutes_decisions`: longText, nullable (Poin VI E-Notulen: Keputusan Rapat)
- `confidentiality`: enum('Biasa', 'Terbatas', 'Rahasia'), default: 'Terbatas'
- `status`: enum('Terjadwal', 'Selesai', 'Dibatalkan'), default: 'Terjadwal' (Status rapat diubah secara otomatis saat notulen lengkap)
- `attachment_path`: varchar(255), nullable (File absensi / materi rapat)
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 7. Tabel `activity_logs` (Audit Trail Sistem)
- `id`: bigint unsigned, PK
- `user_id`: foreignId (`users.id`), nullable
- `action`: varchar(100) (Contoh: `CREATE_LETTER`, `UPDATE_DISPOSITION`, `ARCHIVE_SOP`)
- `description`: text
- `old_values`: json, nullable (Mencatat snapshot nilai sebelum perubahan)
- `new_values`: json, nullable (Mencatat snapshot nilai sesudah perubahan)
- `ip_address`: varchar(45), nullable
- `created_at`: timestamp

## 8. Tabel `kpis` (Pencatatan Indikator Kinerja Fleksibel)
- `id`: bigint unsigned, PK
- `title`: varchar(255) (Nama indikator kinerja, misal: "Penyelesaian Program Kerja Pengawasan Tahunan (PKPT)")
- `category`: varchar(255), default: 'Operasional Audit' (Dinamis mengambil dari tabel master `kpi_categories`)
- `target_value`: decimal(8,2) (Nilai target kinerja)
- `realization_value`: decimal(8,2) (Nilai realisasi capaian saat ini)
- `unit`: varchar(50), default: '%' (Satuan ukur: '%', 'Hari', 'Dokumen', 'Kegiatan')
- `period`: varchar(50) (Periode capaian, misal: 'Tahun 2026', 'Triwulan III 2026')
- `polarity`: enum('positive', 'negative'), default: 'positive' ('positive' jika makin besar makin baik, 'negative' jika makin kecil makin baik)
- `status`: enum('Tercapai', 'Dalam Proses', 'Perlu Perhatian', 'Belum Tercapai'), default: 'Dalam Proses'
- `notes`: text, nullable (Catatan evaluasi / kendala pencapaian)
- `evidence_path`: varchar(255), nullable (Bukti / lampiran capaian KPI)
- `order_index`: int, default: 0
- `created_by`: foreignId (`users.id`), nullable
- `updated_by`: foreignId (`users.id`), nullable
- `timestamps` & `softDeletes`

## 9. Tabel `meeting_rooms` (Data Master Ruangan Rapat)
- `id`: bigint unsigned, PK
- `name`: varchar(255), unique (Nama ruangan, misal: "Ruang Rapat SPI Lantai 3", "Ruang Komite Lt. 6")
- `capacity`: int, nullable (Kapasitas maksimal ruangan)
- `created_by`: foreignId (`users.id`), nullable
- `updated_by`: foreignId (`users.id`), nullable
- `timestamps` & `softDeletes`

## 10. Tabel Hak Akses Dinamis & PJS (Role Management)

**Tabel `permissions` (Daftar Fitur/Aksi yang bisa dilakukan)**
- `id`: bigint unsigned, PK
- `name`: varchar(255), unique (Contoh: `create_sop`, `read_sop`, `approve_letter`, dll)
- `timestamps`

**Tabel `user_permissions` (Pivot: Hak Akses Spesifik Pengguna)**
- `user_id`: foreignId (`users.id`)
- `permission_id`: foreignId (`permissions.id`)
- `timestamps`

**Penambahan Kolom di Tabel `users` (Untuk Fitur PJS)**
*Ubah definisi tabel users yang sudah ada dengan menambahkan kolom berikut:*
- `pjs_role`: varchar(50), nullable (Contoh: 'manager_spi' jika sedang menjadi PJS)
- `pjs_start_date`: date, nullable (Tanggal mulai tugas PJS)
- `pjs_end_date`: date, nullable (Tanggal akhir tugas PJS. Melewati tanggal ini, hak PJS otomatis gugur)

## 11. Tabel `meeting_platforms` (Data Master Platform Rapat Online)
- `id`: bigint unsigned, PK
- `name`: varchar(255), unique (Contoh: "Zoom Meeting", "Google Meet", "Microsoft Teams")
- `is_active`: boolean, default: true (Untuk menonaktifkan platform yang sudah tidak dipakai perusahaan)
- `timestamps` & `softDeletes`

*(Revisi pada Tabel `meetings`)*: 
- Ubah tipe kolom `platform` yang tadinya `enum` menjadi `varchar(255), nullable` (untuk menampung nama platform dari Data Master jika mode 'Online', atau bernilai 'Tatap Muka'/null jika 'Offline').

## 12. Tabel `employees` (Data Master Pegawai PT BSP - Referensi Global & Profil Utama)
- `id`: bigint unsigned, PK
- `name`: varchar(255)
- `email`: varchar(255), unique
- `department_id`: foreignId (`departments.id`) (Unit kerja / Departemen melekat pada data pegawai)
- `position`: varchar(255), nullable (Jabatan / Posisi karyawan di perusahaan)
- `timestamps` & `softDeletes`

*(Revisi Fase 17 pada Tabel `users` & `employees`)*:
- Tambahkan kolom `position` (varchar, nullable) pada tabel `employees`.
- Tambahkan kolom `employee_id`: foreignId (`employees.id`), nullable, pada tabel `users` untuk menghubungkan akun login dengan data master pegawai.

## 13. Tabel `kpi_periods` (Data Master Periode/Tahun KPI)
- `id`: bigint unsigned, PK
- `year`: varchar(10), unique (Contoh: "2025", "2026")
- `is_active`: boolean, default: true
- `timestamps` & `softDeletes`

*(Revisi pada Tabel 8. `kpis`)*: 
- Hapus kolom `period` (varchar).
- Tambahkan kolom `kpi_period_id`: foreignId (`kpi_periods.id`) untuk mengambil tahun secara dinamis.

## 14. Tabel `document_types` (Data Master Tipe Dokumen)
- `id`: bigint unsigned, PK
- `code`: varchar(50), unique (Contoh: "SOP", "WI", "MAN", "FORM")
- `name`: varchar(255) (Contoh: "Standar Operasional Prosedur")
- `is_active`: boolean, default: true
- `timestamps` & `softDeletes`

*(Revisi pada Tabel 3. `master_documents`)*: 
- Hapus kolom `type` (varchar/enum).
- Tambahkan kolom `document_type_id`: foreignId (`document_types.id`).

## 15. Tabel `disposition_instructions` (Data Master Instruksi Disposisi)
- `id`: bigint unsigned, PK
- `name`: varchar(100), unique (Contoh: "Ditindaklanjuti", "Untuk Diketahui", "Dibalas", "Dikoordinasikan", "Dipelajari", "Diarsipkan")
- `description`: varchar(255), nullable (Keterangan/petunjuk arahan pimpinan)
- `order_index`: integer, default: 0 (Urutan prioritas/tampilan di dropdown form)
- `is_active`: boolean, default: true (Status aktif instruksi)
- `timestamps` & `softDeletes`

*(Revisi pada Tabel 5. `dispositions`)*:
- Ubah tipe kolom `instruction` yang tadinya `enum` menjadi `varchar(100)` agar dapat menampung opsi instruksi baru yang ditambahkan secara dinamis oleh Super Admin melalui data master.

## 16. Tabel `master_roles` (Data Master Peran Utama / Role Akun Pengguna)
- `id`: bigint unsigned, PK
- `code`: varchar(50), unique (Kode unik peran, contoh: `super_admin`, `manager_spi`, `auditor`, `auditee`, `staff_logistik`)
- `name`: varchar(100) (Nama resmi peran, contoh: "Super Admin", "Manager SPI", "Auditor / Staf SPI", "Auditee (PIC Dept)")
- `description`: text, nullable (Uraian tugas pokok / kewenangan peran dalam sistem)
- `is_system`: boolean, default: false (Penanda peran bawaan sistem; jika bernilai `true`, kode peran dan status keaktifan dilindungi dan tidak dapat dihapus)
- `is_active`: boolean, default: true (Status keaktifan peran pada formulir tambah/ubah pengguna)
- `order_index`: integer, default: 0 (Urutan prioritas/tampilan di dropdown antarmuka form pengguna)
- `timestamps` & `softDeletes`

*(Revisi pada Tabel 2. `users`)*:
- Ubah kolom `role` yang sebelumnya bertipe `enum` menjadi `varchar(50), default: 'auditor'`.
- Menjadikan `master_roles.code` sebagai referensi dinamis pilihan peran pengguna saat registrasi atau pembaruan akun pengguna di modul Super Admin.
*(Catatan Penyederhanaan Form: Kolom `code` dan `order_index` digenerate otomatis oleh sistem di Backend melalui mekanisme auto-slug dan auto-increment order, sehingga form Super Admin hanya berfokus pada Nama Peran, Deskripsi, dan Status Aktif tanpa beban teknis).*
