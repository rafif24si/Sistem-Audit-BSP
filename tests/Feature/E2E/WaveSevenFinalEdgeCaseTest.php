<?php

namespace Tests\Feature\E2E;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\Permission;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaveSevenFinalEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
    }

    public function test_user_update_logs_fresh_department_id_without_stale_employee_cache(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $deptOps = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operations']);

        $employee = Employee::create([
            'name' => 'Andi Pegawai',
            'email' => 'andi.cache@bsp.co.id',
            'department_id' => $deptFin->id,
            'position' => 'Staf',
        ]);

        $targetUser = User::factory()->create([
            'name' => 'Andi Pegawai',
            'email' => 'andi.cache@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => $employee->id,
            'department_id' => $deptFin->id,
        ]);

        $this->actingAs($admin)->put(route('users.update', $targetUser->id), [
            'name' => 'Andi Pegawai',
            'email' => 'andi.cache@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => $employee->id,
            'department_id' => $deptOps->id,
        ])->assertRedirect();

        $log = ActivityLog::where('action', 'UPDATE_USER')->latest('id')->firstOrFail();
        $this->assertSame($deptFin->id, (int) ($log->old_values['department_id'] ?? 0));
        $this->assertSame($deptOps->id, (int) ($log->new_values['department_id'] ?? 0));
    }

    public function test_user_request_rejects_soft_deleted_employee_and_allows_unlinking(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);

        $trashedEmp = Employee::create([
            'name' => 'Pegawai Dihapus',
            'email' => 'trashed.emp@bsp.co.id',
            'department_id' => $dept->id,
        ]);
        $trashedEmp->delete();

        // Tidak boleh menautkan akun baru ke pegawai yang sudah di-soft delete
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Akun Baru',
            'email' => 'akun.baru@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => $trashedEmp->id,
            'department_id' => $dept->id,
        ])->assertSessionHasErrors('employee_id');

        // Akun tertaut boleh di-unlink (employee_id = null)
        $activeEmp = Employee::create([
            'name' => 'Pegawai Aktif',
            'email' => 'active.emp@bsp.co.id',
            'department_id' => $dept->id,
        ]);
        $linkedUser = User::factory()->create([
            'name' => 'Pegawai Aktif',
            'email' => 'active.emp@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => $activeEmp->id,
            'department_id' => $dept->id,
        ]);

        $this->actingAs($admin)->put(route('users.update', $linkedUser->id), [
            'name' => 'Akun Mandiri',
            'email' => 'mandiri@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => null,
            'department_id' => $dept->id,
        ])->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertNull($linkedUser->fresh()->employee_id);
        $this->assertSame('active.emp@bsp.co.id', $activeEmp->fresh()->email);
    }

    public function test_past_meeting_archive_blocks_update_and_update_status_with_403(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $pastArchive = Meeting::create([
            'title' => 'Arsip Rapat Historis 2024',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2024-08-15',
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'is_past_archive' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patch(route('meetings.update-status', $pastArchive->id), [
            'status' => 'Terjadwal',
        ])->assertForbidden();

        $this->actingAs($admin)->put(route('meetings.update', $pastArchive->id), [
            'title' => 'Coba Ubah Arsip',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2024-08-15',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'location' => 'Ruang Rapat',
            'invitees' => ['peserta@bsp.co.id'],
            'confidentiality' => 'Biasa',
            'status' => 'Dibatalkan',
        ])->assertForbidden();

        $this->assertSame('Selesai', $pastArchive->fresh()->status);
    }

    public function test_save_rsvp_reason_redirect_does_not_duplicate_notification_or_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $meeting = Meeting::create([
            'title' => 'Rapat Koordinasi Q4',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => now()->addDays(2)->format('Y-m-d'),
            'confidentiality' => 'Biasa',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'created_by' => $admin->id,
        ]);

        $token = 'RSVPUNIQUE1234567890ABCD';
        MeetingAttendance::create([
            'meeting_id' => $meeting->id,
            'name' => 'Peserta Uji',
            'email' => 'peserta.rsvp@bsp.co.id',
            'token' => $token,
            'status' => 'pending',
        ]);

        $response = $this->followingRedirects()->post(route('meetings.rsvp-reason', $token), [
            'decline_reason' => 'Sedang bertugas di lapangan.',
        ]);

        $response->assertOk();

        $this->assertSame(1, ActivityLog::where('action', 'MEETING_RSVP')->count());
        $this->assertSame(1, $admin->notifications()->where('data', 'like', '%"reference_type":"meeting_rsvp"%')->count());
    }

    public function test_inactive_master_role_is_rejected_as_pjs_role(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $staff = User::factory()->create(['role' => 'auditor']);

        MasterRole::updateOrCreate(
            ['code' => 'komisaris'],
            [
                'name' => 'Komisaris',
                'access_scope' => MasterRole::SCOPE_INTERNAL,
                'is_active' => false,
                'is_system' => false,
                'order_index' => 10,
            ]
        );

        $this->actingAs($admin)->post(route('permissions.update-pjs', $staff->id), [
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->format('Y-m-d'),
            'pjs_end_date' => now()->addDays(5)->format('Y-m-d'),
        ])->assertSessionHasErrors('pjs_role');

        $this->assertFalse((bool) $staff->fresh()->is_pjs);
    }

    public function test_department_only_user_cannot_create_disposition_for_another_departments_letter(): void
    {
        $deptFin = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $deptOps = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operations']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $picFin->permissions()->sync(
            Permission::whereIn('name', ['read_disposition', 'create_disposition'])->pluck('id')->all()
        );

        $recipient = User::factory()->create([
            'role' => 'auditor',
            'has_custom_permissions' => true,
        ]);
        $recipient->permissions()->sync(
            Permission::whereIn('name', ['read_disposition'])->pluck('id')->all()
        );

        $opsLetter = Letter::create([
            'letter_number' => '010/OPS/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Rahasia OPS',
            'sender' => 'Manager OPS',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picFin)->post(route('dispositions.store'), [
            'letter_id' => $opsLetter->id,
            'recipient_ids' => [$recipient->id],
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => now()->addDays(5)->format('Y-m-d'),
            'notes' => 'Coba disposisi surat unit lain',
        ])->assertForbidden();
    }

    public function test_internal_letter_approval_decision_does_not_use_external_followup_title(): void
    {
        $deptFin = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $picFin->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal'])->pluck('id')->all()
        );

        $internalLetter = Letter::create([
            'letter_number' => '020/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'subject' => 'Surat Internal Disahkan',
            'sender' => 'Komisaris',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'followup_status' => 'pending',
            'created_by' => $admin->id,
        ]);

        NotificationService::notifyApprovalDecision($internalLetter);

        $notif = $picFin->notifications()->latest('created_at')->firstOrFail();
        $this->assertSame('Surat Resmi Diterima', $notif->data['title'] ?? null);
        $this->assertNotSame('Tindak Lanjut Surat Eksternal', $notif->data['title'] ?? null);
    }
}
