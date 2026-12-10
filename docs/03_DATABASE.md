# Database Schema - Sistem Integrasi Komisaris PT BSP (MySQL Laragon)

*Catatan Penting: Seluruh tabel utama di bawah ini wajib menyertakan `$table->timestamps();` dan `$table->softDeletes();` (kecuali `activity_logs` dan tabel pivot/log kehadiran).*

## 1. Tabel `departments` (Master Unit Kerja / Departemen PT BSP)
- `id`: bigint unsigned, PK
- `code`: varchar(20), unique (Contoh: `KOMISARIS`, `KOMITE_AUDIT`, `SPI`, `QHSE`, `FIN&ICT`, `HCM`, `SCM`, `OPS`, `CORSEC`)
- `name`: varchar(255) (Contoh: `Sekretariat Komisaris`, `Komite Audit`, `Internal Audit (SPI)`)
- `timestamps` & `softDeletes`

## 2. Tabel `users` (Akun Kredensial Pengguna Sistem)
- `id`: bigint unsigned, PK
- `employee_id`: foreignId (`employees.id`), nullable (Relasi 1-ke-1 ke tabel `employees` untuk sinkronisasi profil, departemen, dan jabatan secara otomatis)
- `department_id`: foreignId (`departments.id`), nullable (Disinkronkan otomatis dengan `employees.department_id` saat tertaut)
- `name`: varchar(255) (Nama akun/sinkron dengan nama pegawai)
- `email`: varchar(255), unique (Kredensial login)
- `role`: varchar(50), default: 'auditor' *(Merujuk pada kode master peran `master_roles.code`)*
- `password`: varchar(255)
- `pjs_role`: varchar(50), nullable
- `pjs_start_date`: date, nullable
- `pjs_end_date`: date, nullable
- `has_custom_permissions`: boolean, default: false (Menandakan hak akses akun diatur secara eksplisit dari tabel `user_permissions` sehingga izin yang tidak dicentang diblokir secara ketat)
- `timestamps` & `softDeletes`

## 3. Tabel `master_documents` (Dokumen Master SOP, Manual, WI, Formulir)
- `id`: bigint unsigned, PK
- `document_number`: varchar(100), unique (Contoh: `QHSE-BSP/SOP/001`)
- `title`: varchar(255)
- `department_id`: foreignId (`departments.id`), nullable
- `document_type_id`: foreignId (`document_types.id`)
- `version`: varchar(10), default: '01' (Otomatis naik: `01`, `02`, `03`)
- `effective_date`: date (Tanggal berlaku / TMT)
- `expired_date`: date, nullable (Batas retensi 3 tahun)
- `control_status`: enum('TERKENDALI', 'TIDAK_TERKENDALI', 'KADALUARSA'), default: 'TERKENDALI'
- `confidentiality`: enum('Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'), default: 'Terbatas'
- `file_path`: varchar(255)
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 4. Tabel `letters` (Surat Internal, Surat Eksternal & Surat Tembusan)
- `id`: bigint unsigned, PK
- `agenda_number`: varchar(100), nullable (Nomor agenda khusus surat masuk/tembusan)
- `letter_number`: varchar(100), unique (Nomor surat resmi / auto-generated untuk surat keluar. Untuk masuk/tembusan diisi manual)
- `scope`: enum('internal', 'external') (Internal: lingkup dalam perusahaan; Eksternal: pihak luar seperti BPK, Inspektorat, SKK Migas)
- `direction`: enum('incoming', 'outgoing', 'cc') *(Revisi Fase 19: Menambahkan `cc` / Surat Tembusan kepada Komisaris)*
- `letter_type_code`: enum('ST', 'PA', 'DT', 'KF', 'TL', 'KS', 'KP', 'UM', 'LHA', 'LAP'), nullable
- `subject`: varchar(255) (Perihal surat)
- `sender`: varchar(255) (Asal surat)
- `recipient`: varchar(255) (Ditujukan kepada)
- `recipient_department_id`: foreignId (`departments.id`), nullable (Unit Kerja / Departemen Tujuan)
- `letter_date`: date (Tanggal surat aktual - **Acuan utama untuk Filter Tahun & Statistik Dashboard, BUKAN `created_at`**)
- `received_date`: date, nullable (Tanggal diterima jika surat masuk/tembusan)
- `confidentiality`: enum('Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'), default: 'Terbatas'
- `approval_status`: enum('draft', 'pending_approval', 'approved', 'rejected'), default: 'approved'
- `approved_by`: foreignId (`users.id`), nullable
- `approval_notes`: text, nullable
- `file_path`: varchar(255) (Wajib lampiran)
- `followup_status`: enum('not_required', 'pending', 'in_progress', 'completed'), default: 'not_required'
- `followup_notes`: text, nullable
- `followup_due_date`: date, nullable
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 5. Tabel `dispositions` (Lembar Disposisi Digital)
- `id`: bigint unsigned, PK
- `letter_id`: foreignId (`letters.id`), onDelete cascade
- `from_user_id`: foreignId (`users.id`) (Pejabat pemberi disposisi: Komisaris, Komite Audit, atau Manager)
- `to_user_id`: foreignId (`users.id`), nullable *(Dipertahankan untuk kompatibilitas mundur; penerima utama/multi-tujuan dikelola di tabel `disposition_recipients`)*
- `urgency`: enum('Biasa', 'Segera', 'Rahasia'), default: 'Biasa' *(Revisi Fase 19: Mengganti `Kilat` menjadi `Rahasia`)*
- `instruction`: varchar(100) (Mengambil dinamis dari `disposition_instructions`)
- `notes`: text, nullable (Catatan instruksi Pimpinan)
- `due_date`: date (Tenggat penyelesaian disposisi - **Acuan Filter Tahun bersama `letter_date` surat terkait**)
- `status`: enum('pending', 'in_progress', 'completed'), default: 'pending'
- `completion_notes`: text, nullable (Laporan hasil tindak lanjut)
- `completed_at`: timestamp, nullable
- `timestamps` & `softDeletes`

## 6. Tabel `meetings` (Manajemen Rapat & Repositori E-Notulen Terpadu)
- `id`: bigint unsigned, PK
- `title`: varchar(255) (Perihal / Agenda Rapat)
- `sub_agenda`: varchar(255), nullable (Rincian sub-topik agenda rapat)
- `letter_number`: varchar(100), nullable (Nomor surat undangan / referensi notulen rapat)
- `meeting_type`: varchar(255), default: 'Rapat Koordinasi' (Dinamis dari `meeting_types`)
- `meeting_mode`: enum('Offline', 'Online'), default: 'Offline'
- `platform`: varchar(255), nullable, default: 'Tatap Muka' (Dinamis dari `meeting_platforms`)
- `meeting_date_start`: date (Tanggal mulai - **Acuan utama Filter Tahun Rapat & E-Notulen, BUKAN `created_at`**)
- `meeting_date_end`: date, nullable
- `start_time`: time, nullable *(Revisi Fase 20: Diubah menjadi nullable agar pencatatan arsip rapat lampau tidak wajib mengisi jam rapat)*
- `end_time`: time, nullable
- `location`: varchar(255), nullable *(Revisi Fase 20: Diubah menjadi nullable untuk mendukung form ringkas arsip rapat lampau)*
- `invitees`: json, nullable *(Revisi Fase 20: Diubah menjadi nullable untuk arsip rapat lampau yang tidak mengirim undangan email)*
- `discussion_points`: longText, nullable
- `decisions`: longText, nullable
- `minutes_attendees`: longText, nullable (Poin I E-Notulen: Peserta Rapat)
- `minutes_basis`: longText, nullable (Poin II E-Notulen: Dasar Pelaksanaan Rapat)
- `minutes_opening`: longText, nullable (Poin III E-Notulen: Pembukaan)
- `minutes_directions`: longText, nullable (Poin IV E-Notulen: Arahan Direktur, GM & Paparan Manajer)
- `minutes_responses`: longText, nullable (Poin V E-Notulen: Tanggapan dan Arahan Komisaris)
- `minutes_decisions`: longText, nullable (Poin VI E-Notulen: Keputusan Rapat)
- `minutes_point_titles`: json, nullable (Judul kustom opsional untuk Poin I–VI E-Notulen; fallback ke judul baku default jika kosong)
- `additional_minutes_points`: json, nullable (Daftar poin pembahasan tambahan dinamis mulai Poin VII dst. berisi `[{title, content}]`)
- `confidentiality`: enum('Biasa', 'Terbatas', 'Rahasia'), default: 'Terbatas'
- `status`: enum('Terjadwal', 'Selesai', 'Dibatalkan'), default: 'Terjadwal'
- `attachment_path`: varchar(255), nullable (File fisik undangan resmi / materi rapat yang ikut dilampirkan ke email)
- `is_past_archive`: boolean, default: false *(Revisi Fase 20: Penanda pencatatan arsip rapat lampau dari menu E-Notulen & Risalah; status langsung `Selesai` dan tidak memicu pengiriman email undangan/RSVP)*
- `minutes_attachment_path`: varchar(255), nullable *(Revisi Fase 20: Path file unggahan dokumen/scan notulen rapat di private storage, terpisah dari `attachment_path` untuk undangan/materi rapat)*
- `created_by`: foreignId (`users.id`)
- `timestamps` & `softDeletes`

## 7. Tabel `activity_logs` (Audit Trail Sistem)
- `id`: bigint unsigned, PK
- `user_id`: foreignId (`users.id`), nullable
- `action`: varchar(100)
- `description`: text
- `old_values`: json, nullable
- `new_values`: json, nullable
- `ip_address`: varchar(45), nullable
- `created_at`: timestamp

## 8. Tabel `kpis` (Pencatatan Target & Capaian KPI Komisaris)
- `id`: bigint unsigned, PK
- `title`: varchar(255)
- `category`: varchar(255) (Dinamis dari `kpi_categories`)
- `target_value`: decimal(8,2)
- `realization_value`: decimal(8,2)
- `unit`: varchar(50), default: '%'
- `kpi_period_id`: foreignId (`kpi_periods.id`)
- `polarity`: enum('positive', 'negative'), default: 'positive'
- `status`: enum('Tercapai', 'Dalam Proses', 'Perlu Perhatian', 'Belum Tercapai'), default: 'Dalam Proses'
- `notes`: text, nullable
- `evidence_path`: varchar(255), nullable
- `order_index`: int, default: 0
- `created_by`: foreignId (`users.id`), nullable
- `updated_by`: foreignId (`users.id`), nullable
- `timestamps` & `softDeletes`

## 9. Tabel `meeting_rooms` (Data Master Ruangan Rapat)
- `id`: bigint unsigned, PK
- `name`: varchar(255), unique
- `capacity`: int, nullable
- `created_by`: foreignId (`users.id`), nullable
- `updated_by`: foreignId (`users.id`), nullable
- `timestamps` & `softDeletes`

## 10. Tabel Hak Akses Dinamis (`permissions` & `user_permissions`)
- `permissions`: `id`, `name` (unique), `label` (varchar 100), `module` (varchar 50), `timestamps`
- `user_permissions`: `user_id` (`users.id`), `permission_id` (`permissions.id`), `timestamps`

## 11. Tabel `meeting_platforms` (Data Master Platform Rapat Online)
- `id`: bigint unsigned, PK
- `name`: varchar(255), unique
- `is_active`: boolean, default: true
- `timestamps` & `softDeletes`

## 12. Tabel `employees` (Data Master Pegawai PT BSP - Referensi Global & Profil Utama)
- `id`: bigint unsigned, PK
- `name`: varchar(255)
- `email`: varchar(255), unique
- `department_id`: foreignId (`departments.id`), nullable
- `position`: varchar(255), nullable
- `timestamps` & `softDeletes`

## 13. Tabel `kpi_periods` (Data Master Periode/Tahun KPI)
- `id`: bigint unsigned, PK
- `year`: varchar(10), unique
- `is_active`: boolean, default: true
- `timestamps` & `softDeletes`

## 14. Tabel `document_types` (Data Master Tipe Dokumen)
- `id`: bigint unsigned, PK
- `code`: varchar(50), unique
- `name`: varchar(255)
- `is_active`: boolean, default: true
- `timestamps` & `softDeletes`

## 15. Tabel `disposition_instructions` (Data Master Instruksi Disposisi)
- `id`: bigint unsigned, PK
- `name`: varchar(100), unique (Contoh: "Untuk Ditindaklanjuti", "Untuk Diketahui", "Untuk Dibalas", "Untuk Dikoordinasikan", "Dipelajari", "Diarsipkan")
- `description`: varchar(255), nullable
- `order_index`: integer, default: 0
- `is_active`: boolean, default: true
- `timestamps` & `softDeletes`

## 16. Tabel `master_roles` (Data Master Peran Utama / Role Akun Pengguna)
- `id`: bigint unsigned, PK
- `code`: varchar(50), unique
- `name`: varchar(100)
- `description`: text, nullable
- `access_scope`: varchar(30), default: 'internal' (`internal`: lintas departemen Komisaris; `department_only`: terisolasi per departemen / PIC Unit Kerja)
- `is_system`: boolean, default: false *(Hanya `super_admin` bernilai `true`; peran lain dapat dikelola CRUD selama tidak dipakai akun aktif)*
- `is_active`: boolean, default: true
- `order_index`: integer, default: 0
- `timestamps` & `softDeletes`

## 17. Tabel `disposition_recipients` (Pivot Multi-Penerima Disposisi - Revisi Fase 19)
- `id`: bigint unsigned, PK
- `disposition_id`: foreignId (`dispositions.id`), onDelete cascade
- `user_id`: foreignId (`users.id`), onDelete cascade
- `status`: enum('pending', 'in_progress', 'completed'), default: 'pending'
- `completion_notes`: text, nullable
- `completed_at`: timestamp, nullable
- `timestamps`

## 18. Tabel `meeting_attendances` (Konfirmasi Kehadiran / RSVP Rapat - Revisi Fase 19)
- `id`: bigint unsigned, PK
- `meeting_id`: foreignId (`meetings.id`), onDelete cascade
- `email`: varchar(255)
- `name`: varchar(255), nullable
- `status`: enum('pending', 'attending', 'declined'), default: 'pending'
- `decline_reason`: text, nullable (Alasan / keterangan berhalangan hadir atau informasi perwakilan)
- `token`: varchar(64), unique (Token unik untuk tautan RSVP satu klik dari email)
- `responded_at`: timestamp, nullable
- `timestamps`

## 19. Tabel `meeting_types` (Data Master Jenis Rapat)
- `id`: bigint unsigned, PK
- `name`: varchar(255), unique
- `description`: text, nullable
- `created_by`: foreignId (`users.id`), nullable
- `updated_by`: foreignId (`users.id`), nullable
- `timestamps` & `softDeletes`

## 20. Tabel `kpi_categories` (Data Master Kategori KPI)
- `id`: bigint unsigned, PK
- `name`: varchar(255), unique
- `description`: text, nullable
- `is_active`: boolean, default: true
- `created_by`: foreignId (`users.id`), nullable
- `updated_by`: foreignId (`users.id`), nullable
- `timestamps` & `softDeletes`

## 21. Tabel `notifications` (Notifikasi Lonceng Sistem Laravel)
- `id`: uuid, PK
- `type`: varchar(255)
- `notifiable_type`, `notifiable_id`: morphs (`users.id`)
- `data`: text/json (Payload judul, pesan, URL target, `reference_type`, `reference_id`)
- `read_at`: timestamp, nullable
- `timestamps`