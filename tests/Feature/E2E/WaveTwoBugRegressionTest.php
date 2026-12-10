<?php

namespace Tests\Feature\E2E;

use App\Mail\MeetingInvitationMail;
use App\Mail\MeetingUpdatedMail;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\DispositionRecipient;
use App\Models\DocumentType;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\MeetingRoom;
use App\Models\Permission;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WaveTwoBugRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_one_day_meeting_does_not_duplicate_date_in_notulen_pdf_and_email_views(): void
    {
        $komisaris = User::factory()->create([
            'name' => 'H. Komisaris Dinamis',
            'role' => 'komisaris',
        ]);

        $meeting = Meeting::create([
            'title' => 'Rapat Satu Hari',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Online',
            'platform' => 'Zoom Meeting',
            'meeting_date_start' => '2026-12-10',
            'meeting_date_end' => '2026-12-10',
            'start_time' => null,
            'location' => null,
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'minutes_opening' => 'Pembukaan rapat satu hari.',
            'created_by' => $komisaris->id,
        ]);

        $notulenHtml = view('pdf.notulen', [
            'meeting' => $meeting,
            'bspLogoBase64' => null,
            'skkLogoBase64' => null,
            'komisarisName' => $komisaris->name,
            'directorName' => 'Direktur',
        ])->render();

        $this->assertStringNotContainsString('s/d', $notulenHtml);
        $this->assertStringContainsString('Rapat Koordinasi Direktur dan Komisaris', $notulenHtml);
        $this->assertStringNotContainsString('Kordinasi', $notulenHtml);
        $this->assertStringContainsString('H. Komisaris Dinamis', $notulenHtml);

        $attendance = MeetingAttendance::create([
            'meeting_id' => $meeting->id,
            'name' => 'Peserta Uji',
            'email' => 'peserta@bsp.co.id',
            'token' => 'TOKENMAIL1234567890ABCDEF',
            'status' => 'pending',
        ]);

        $inviteHtml = (new MeetingInvitationMail($meeting, $attendance))->render();

        $this->assertStringNotContainsString('s.d. Kamis, 10 Desember 2026', $inviteHtml);
        $this->assertStringContainsString('Sesuai Jadwal Undangan', $inviteHtml);

        $updatedHtml = (new MeetingUpdatedMail($meeting, $attendance, ['date']))->render();

        $this->assertStringNotContainsString('s.d. Kamis, 10 Desember 2026', $updatedHtml);
        $this->assertStringContainsString('Sesuai Jadwal Undangan', $updatedHtml);
    }

    public function test_past_archive_rejects_sub_agenda_longer_than_255_chars(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post(route('minutes.archive.store'), [
                'title' => 'Arsip Rapat Uji Batas Panjang',
                'sub_agenda' => str_repeat('A', 260),
                'meeting_date_start' => '2024-05-10',
                'meeting_type' => 'Rapat Pleno',
                'confidentiality' => 'Biasa',
                'input_mode' => 'manual',
            ])
            ->assertSessionHasErrors('sub_agenda');
    }

    public function test_letter_generate_number_requires_permission_and_valid_date(): void
    {
        $noPermUser = User::factory()->create([
            'role' => 'auditor',
            'has_custom_permissions' => true,
        ]);

        $this->actingAs($noPermUser)
            ->getJson(route('letters.generate-number', ['letter_type_code' => 'ST']))
            ->assertStatus(403);

        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->getJson(route('letters.generate-number', ['letter_type_code' => 'ST', 'letter_date' => 'bukan-tanggal']))
            ->assertStatus(422);

        $this->actingAs($admin)
            ->getJson(route('letters.generate-number', ['letter_type_code' => 'ST', 'letter_date' => '2026-12-10']))
            ->assertOk()
            ->assertJsonStructure(['letter_number']);
    }

    public function test_multi_recipient_disposition_keeps_aggregate_accurate_on_complete_and_edit(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'KOM', 'name' => 'Komisaris']);
        DispositionInstruction::firstOrCreate(['name' => 'Untuk Ditindaklanjuti'], ['is_active' => true]);

        // Penerima 1 memiliki izin create_disposition & update_disposition
        $recipient1 = User::factory()->create([
            'role' => 'manager_spi',
            'department_id' => $dept->id,
        ]);
        $recipient1->syncDefaultRolePermissions();

        $recipient2 = User::factory()->create([
            'role' => 'auditor',
            'department_id' => $dept->id,
        ]);
        $recipient2->syncDefaultRolePermissions();

        $recipient3 = User::factory()->create([
            'role' => 'auditor',
            'department_id' => $dept->id,
        ]);
        $recipient3->syncDefaultRolePermissions();

        $letter = Letter::create([
            'letter_number' => '050/EXT/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Multi Disposisi',
            'sender' => 'SKK Migas',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $disposition = Disposition::create([
            'letter_id' => $letter->id,
            'from_user_id' => $admin->id,
            'to_user_id' => $recipient1->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);

        DispositionRecipient::create(['disposition_id' => $disposition->id, 'user_id' => $recipient1->id, 'status' => 'pending']);
        DispositionRecipient::create(['disposition_id' => $disposition->id, 'user_id' => $recipient2->id, 'status' => 'pending']);

        // Penerima 1 selesai -> tidak boleh menutup disposisi penerima 2 (agregat harus 'in_progress')
        $this->actingAs($recipient1)
            ->patch(route('dispositions.update-status', $disposition->id), [
                'status' => 'completed',
                'completion_notes' => 'Selesai dari sisi Penerima 1',
            ])
            ->assertRedirect();

        $this->assertSame('in_progress', $disposition->fresh()->status);

        // Hapus penerima 2 yang masih pending -> tersisa penerima 1 (completed) -> agregat otomatis 'completed'
        $this->actingAs($admin)
            ->put(route('dispositions.update', $disposition->id), [
                'letter_id' => $letter->id,
                'recipient_ids' => [$recipient1->id],
                'urgency' => 'Segera',
                'instruction' => 'Untuk Ditindaklanjuti',
                'due_date' => '2026-12-20',
            ])
            ->assertRedirect();

        $this->assertSame('completed', $disposition->fresh()->status);

        // Tambah penerima 3 baru (pending) -> agregat otomatis turun menjadi 'in_progress'
        $this->actingAs($admin)
            ->put(route('dispositions.update', $disposition->id), [
                'letter_id' => $letter->id,
                'recipient_ids' => [$recipient1->id, $recipient3->id],
                'urgency' => 'Segera',
                'instruction' => 'Untuk Ditindaklanjuti',
                'due_date' => '2026-12-20',
            ])
            ->assertRedirect();

        $this->assertSame('in_progress', $disposition->fresh()->status);
    }

    public function test_dashboard_stats_are_isolated_for_department_scoped_users(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);

        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
        ]);
        $picFin->syncDefaultRolePermissions();

        // 1 surat approved milik FIN
        Letter::create([
            'letter_number' => '001/FIN/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Approved FIN',
            'sender' => 'Direksi',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        // 1 surat pending_approval milik FIN (tidak boleh dihitung untuk PIC)
        Letter::create([
            'letter_number' => 'DRAFT-UM-002',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Draft Outgoing FIN',
            'sender' => 'Komisaris',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $admin->id,
        ]);

        // 1 surat approved milik OPS (tidak boleh terlihat oleh PIC FIN)
        Letter::create([
            'letter_number' => '003/OPS/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Approved OPS',
            'sender' => 'Direksi',
            'recipient' => 'Operations',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picFin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('stats.total_letters', 1)
                ->where('stats.incoming_letters', 1)
                ->where('stats.outgoing_letters', 0)
            );
    }

    public function test_public_rsvp_rejects_cancelled_completed_and_deleted_meetings_and_pdf_requires_selesai(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $scheduledMeeting = Meeting::create([
            'title' => 'Rapat Belum Selesai',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-15',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada',
            'confidentiality' => 'Biasa',
            'status' => 'Terjadwal',
            'created_by' => $admin->id,
        ]);

        // Export PDF ditolak 403 jika rapat masih Terjadwal
        $this->actingAs($admin)
            ->get(route('meetings.pdf', $scheduledMeeting->id))
            ->assertStatus(403);

        // RSVP untuk rapat Dibatalkan -> 404 tanpa mengubah DB
        $cancelled = Meeting::create([
            'title' => 'Rapat Dibatalkan',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-15',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada',
            'confidentiality' => 'Biasa',
            'status' => 'Dibatalkan',
            'created_by' => $admin->id,
        ]);
        $attCancelled = MeetingAttendance::create([
            'meeting_id' => $cancelled->id,
            'email' => 'peserta1@bsp.co.id',
            'token' => 'CANCELLEDTOKEN1234567890',
            'status' => 'pending',
        ]);

        $this->get(route('meetings.rsvp', ['token' => $attCancelled->token, 'status' => 'attending']))
            ->assertStatus(404);
        $this->assertSame('pending', $attCancelled->fresh()->status);

        // RSVP untuk rapat Selesai -> 404
        $completed = Meeting::create([
            'title' => 'Rapat Selesai',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-10',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada',
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);
        $attCompleted = MeetingAttendance::create([
            'meeting_id' => $completed->id,
            'email' => 'peserta2@bsp.co.id',
            'token' => 'COMPLETEDTOKEN1234567890',
            'status' => 'pending',
        ]);

        $this->get(route('meetings.rsvp', ['token' => $attCompleted->token, 'status' => 'attending']))
            ->assertStatus(404);
        $this->assertSame('pending', $attCompleted->fresh()->status);

        // RSVP untuk rapat Soft-Deleted -> 404
        $deleted = Meeting::create([
            'title' => 'Rapat Dihapus',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-20',
            'start_time' => '09:00',
            'location' => 'Ruang Pedada',
            'confidentiality' => 'Biasa',
            'status' => 'Terjadwal',
            'created_by' => $admin->id,
        ]);
        $attDeleted = MeetingAttendance::create([
            'meeting_id' => $deleted->id,
            'email' => 'peserta3@bsp.co.id',
            'token' => 'DELETEDTOKEN1234567890AB',
            'status' => 'pending',
        ]);
        $deleted->delete();

        $this->get(route('meetings.rsvp', ['token' => $attDeleted->token, 'status' => 'attending']))
            ->assertStatus(404);
        $this->assertSame('pending', $attDeleted->fresh()->status);
    }

    public function test_master_data_in_use_cannot_be_deleted_and_empty_sop_download_returns_404_and_inactive_role_user_can_be_edited(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'super_admin']);

        $dept = Department::create(['code' => 'HRD', 'name' => 'Human Resources']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'SOP', 'is_active' => true]);
        $room = MeetingRoom::create(['name' => 'Ruang Zamrud LT.6', 'capacity' => 20]);

        Kpi::create([
            'title' => 'Target Kepatuhan',
            'category' => 'Kepatuhan',
            'target_value' => 100,
            'realization_value' => 80,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'created_by' => $admin->id,
        ]);

        $doc = MasterDocument::create([
            'document_number' => 'HRD-BSP/SOP/001',
            'title' => 'SOP Kosong Uji',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-01-01',
            'expired_date' => '2029-01-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Biasa',
            'file_path' => '',
            'created_by' => $admin->id,
        ]);

        Meeting::create([
            'title' => 'Rapat Di Zamrud',
            'meeting_type' => 'Rapat Internal',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-20',
            'start_time' => '09:00',
            'location' => 'Ruang Zamrud LT.6',
            'confidentiality' => 'Biasa',
            'status' => 'Terjadwal',
            'created_by' => $admin->id,
        ]);

        // Download SOP dengan file_path '' -> 404 (bukan 500)
        $this->actingAs($admin)->get(route('documents.download', $doc->id))->assertStatus(404);

        // Master Data yang sedang dipakai -> gagal dihapus (tetap ada & flash error)
        $this->actingAs($admin)->delete(route('kpi-periods.destroy', $period->id))->assertSessionHas('error');
        $this->assertDatabaseHas('kpi_periods', ['id' => $period->id, 'deleted_at' => null]);

        $this->actingAs($admin)->delete(route('departments.destroy', $dept->id))->assertSessionHas('error');
        $this->assertDatabaseHas('departments', ['id' => $dept->id, 'deleted_at' => null]);

        $this->actingAs($admin)->delete(route('document-types.destroy', $docType->id))->assertSessionHas('error');
        $this->assertDatabaseHas('document_types', ['id' => $docType->id, 'deleted_at' => null]);

        $this->actingAs($admin)->delete(route('meeting-rooms.destroy', $room->id))->assertSessionHas('error');
        $this->assertDatabaseHas('meeting_rooms', ['id' => $room->id, 'deleted_at' => null]);

        // Edit User yang perannya saat ini sudah dinonaktifkan -> tetap diperbolehkan selama role tidak diganti
        $inactiveRole = MasterRole::create([
            'code' => 'peran_lama',
            'name' => 'Peran Lama',
            'access_scope' => MasterRole::SCOPE_INTERNAL,
            'is_active' => false,
        ]);
        $legacyUser = User::factory()->create([
            'name' => 'User Lama',
            'email' => 'user.lama@bsp.co.id',
            'role' => $inactiveRole->code,
            'department_id' => $dept->id,
        ]);

        $this->actingAs($admin)->put(route('users.update', $legacyUser->id), [
            'name' => 'User Lama Diperbarui',
            'email' => 'user.lama@bsp.co.id',
            'role' => $inactiveRole->code,
            'department_id' => $dept->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('User Lama Diperbarui', $legacyUser->fresh()->name);
    }

    public function test_letter_approval_clears_notifications_for_all_approvers_and_cancelled_meetings_skip_notification(): void
    {
        $dept = Department::create(['code' => 'KOM', 'name' => 'Komisaris']);

        $approver1 = User::factory()->create(['role' => 'manager_spi', 'department_id' => $dept->id]);
        $approver1->syncDefaultRolePermissions();

        $approver2 = User::factory()->create(['role' => 'super_admin', 'department_id' => $dept->id]);

        $letter = Letter::create([
            'letter_number' => 'DRAFT-ST-20261210',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'ST',
            'subject' => 'Surat Uji Bersihkan Notif Semua Approver',
            'sender' => 'Komisaris',
            'recipient' => 'Direksi',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $approver1->id,
        ]);

        NotificationService::notifyPendingLetterApproval($letter);
        $this->assertGreaterThan(0, $approver1->fresh()->unreadNotifications()->count());
        $this->assertGreaterThan(0, $approver2->fresh()->unreadNotifications()->count());

        // Approver 1 menyetujui -> notifikasi approval pada approver 2 juga dibersihkan
        $this->actingAs($approver1)->patch(route('letters.approve', $letter->id), [
            'approval_status' => 'approved',
            'approval_notes' => 'Disetujui.',
        ])->assertRedirect();

        $remainingOnApprover2 = $approver2->fresh()->notifications()
            ->where('data', 'like', '%"reference_type":"letter_approval"%')
            ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
            ->count();
        $this->assertSame(0, $remainingOnApprover2);

        // Rapat berstatus Dibatalkan tidak boleh masuk notifikasi pengingat rapat
        $cancelledMeeting = Meeting::create([
            'title' => 'Rapat Batal Tidak Boleh Dinotifikasi',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => now()->addDay()->toDateString(),
            'start_time' => '09:00',
            'location' => 'Ruang Pedada',
            'invitees' => [$approver1->email],
            'confidentiality' => 'Biasa',
            'status' => 'Dibatalkan',
            'created_by' => $approver2->id,
        ]);

        NotificationService::syncActionableNotifications($approver1);
        $meetingNotifCount = $approver1->fresh()->notifications()
            ->where('data', 'like', '%"reference_type":"meeting"%')
            ->where('data', 'like', '%"reference_id":"' . $cancelledMeeting->id . '"%')
            ->count();
        $this->assertSame(0, $meetingNotifCount);
    }
}
