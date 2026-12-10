<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\MeetingPlatform;
use App\Models\MeetingRoom;
use App\Models\MeetingType;
use App\Models\Permission;
use App\Models\User;
use App\Notifications\GeneralSystemNotification;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriticalBugRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_recreating_soft_deleted_master_data_auto_restores_without_sql_duplicate_error(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        // 1. Department
        $dept = Department::create(['code' => 'QHSE', 'name' => 'QHSE Lama']);
        $dept->delete();

        $this->actingAs($admin)->post(route('departments.store'), [
            'code' => 'QHSE',
            'name' => 'QHSE Baru',
        ])->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', [
            'id' => $dept->id,
            'code' => 'QHSE',
            'name' => 'QHSE Baru',
            'deleted_at' => null,
        ]);

        // 2. Employee
        $emp = Employee::create([
            'name' => 'Pegawai Lama',
            'email' => 'pegawai.unik@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Staf',
        ]);
        $emp->delete();

        $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Pegawai Baru',
            'email' => 'pegawai.unik@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Analis',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', [
            'id' => $emp->id,
            'email' => 'pegawai.unik@bsp.co.id',
            'name' => 'Pegawai Baru',
            'deleted_at' => null,
        ]);

        // 3. MeetingRoom
        $room = MeetingRoom::create(['name' => 'Ruang Pedada LT.6', 'capacity' => 15]);
        $room->delete();

        $this->actingAs($admin)->post(route('meeting-rooms.store'), [
            'name' => 'Ruang Pedada LT.6',
            'capacity' => 25,
        ])->assertRedirect(route('meeting-rooms.index'));

        $this->assertDatabaseHas('meeting_rooms', [
            'id' => $room->id,
            'name' => 'Ruang Pedada LT.6',
            'capacity' => 25,
            'deleted_at' => null,
        ]);

        // 4. MeetingType
        $mType = MeetingType::create(['name' => 'Rapat Evaluasi Khusus', 'description' => 'Lama']);
        $mType->delete();

        $this->actingAs($admin)->post(route('meeting-types.store'), [
            'name' => 'Rapat Evaluasi Khusus',
            'description' => 'Baru',
        ])->assertRedirect(route('meeting-types.index'));

        $this->assertDatabaseHas('meeting_types', [
            'id' => $mType->id,
            'name' => 'Rapat Evaluasi Khusus',
            'description' => 'Baru',
            'deleted_at' => null,
        ]);

        // 5. MeetingPlatform
        $platform = MeetingPlatform::create(['name' => 'Webex Corporate', 'is_active' => true]);
        $platform->delete();

        $this->actingAs($admin)->post(route('meeting-platforms.store'), [
            'name' => 'Webex Corporate',
            'is_active' => true,
        ])->assertRedirect(route('meeting-platforms.index'));

        $this->assertDatabaseHas('meeting_platforms', [
            'id' => $platform->id,
            'name' => 'Webex Corporate',
            'deleted_at' => null,
        ]);

        // 6. DispositionInstruction
        $instr = DispositionInstruction::create(['name' => 'Koordinasikan Segera', 'is_active' => true]);
        $instr->delete();

        $this->actingAs($admin)->post(route('disposition-instructions.store'), [
            'name' => 'Koordinasikan Segera',
            'is_active' => true,
        ])->assertRedirect(route('disposition-instructions.index'));

        $this->assertDatabaseHas('disposition_instructions', [
            'id' => $instr->id,
            'name' => 'Koordinasikan Segera',
            'deleted_at' => null,
        ]);

        // 7. DocumentType
        $docType = DocumentType::create(['code' => 'JUKLAK', 'name' => 'Petunjuk Pelaksanaan', 'is_active' => true]);
        $docType->delete();

        $this->actingAs($admin)->post(route('document-types.store'), [
            'code' => 'JUKLAK',
            'name' => 'Petunjuk Pelaksanaan Revisi',
            'is_active' => true,
        ])->assertRedirect(route('document-types.index'));

        $this->assertDatabaseHas('document_types', [
            'id' => $docType->id,
            'code' => 'JUKLAK',
            'name' => 'Petunjuk Pelaksanaan Revisi',
            'deleted_at' => null,
        ]);

        // 8. MasterRole (recreate by same name even when code differs / auto-generated)
        $role = MasterRole::create([
            'code' => 'sekretaris_khusus',
            'name' => 'Sekretaris Khusus',
            'access_scope' => MasterRole::SCOPE_INTERNAL,
            'is_active' => true,
        ]);
        $role->delete();

        $this->actingAs($admin)->post(route('master-roles.store'), [
            'name' => 'Sekretaris Khusus',
            'is_active' => true,
        ])->assertRedirect(route('master-roles.index'));

        $this->assertDatabaseHas('master_roles', [
            'id' => $role->id,
            'name' => 'Sekretaris Khusus',
            'deleted_at' => null,
        ]);
    }

    public function test_employee_update_and_delete_sync_single_source_of_truth_with_linked_user(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptOld = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptNew = Department::create(['code' => 'OPS', 'name' => 'Operations']);

        $employee = Employee::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.lama@bsp.co.id',
            'department_id' => $deptOld->id,
            'position' => 'Staf Finance',
        ]);

        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'name' => 'Budi Santoso',
            'email' => 'budi.lama@bsp.co.id',
            'department_id' => $deptOld->id,
            'role' => 'auditor',
            'is_pjs' => true,
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->subDay()->toDateString(),
            'pjs_end_date' => now()->addDays(5)->toDateString(),
        ]);

        // Update Employee -> User otomatis tersinkronisasi
        $this->actingAs($admin)->put(route('employees.update', $employee->id), [
            'name' => 'Budi Mutasi',
            'email' => 'budi.baru@bsp.co.id',
            'department_id' => $deptNew->id,
            'position' => 'Staf Operations',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('Budi Mutasi', $user->name);
        $this->assertSame('budi.baru@bsp.co.id', $user->email);
        $this->assertSame($deptNew->id, $user->department_id);

        // Delete Employee -> User ikut dinonaktifkan (soft-delete) & PJS dicabut
        $this->actingAs($admin)->delete(route('employees.destroy', $employee->id))
            ->assertRedirect();

        $this->assertSoftDeleted('employees', ['id' => $employee->id]);
        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $trashedUser = User::withTrashed()->findOrFail($user->id);
        $this->assertFalse($trashedUser->is_pjs);
        $this->assertNull($trashedUser->pjs_role);
    }

    public function test_non_approver_cannot_bypass_outgoing_letter_approval_by_editing_direction(): void
    {
        $dept = Department::create(['code' => 'KOM', 'name' => 'Komisaris']);

        $approver = User::factory()->create([
            'role' => 'manager_spi',
            'department_id' => $dept->id,
        ]);
        $approver->syncDefaultRolePermissions();

        $auditor = User::factory()->create([
            'role' => 'auditor',
            'department_id' => $dept->id,
        ]);
        $auditor->syncDefaultRolePermissions();

        // Surat masuk otomatis approved
        $letter = Letter::create([
            'letter_number' => '001/EXT/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Masuk Awal',
            'sender' => 'Divisi Operasional',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'approved_by' => $approver->id,
            'created_by' => $auditor->id,
        ]);

        // Auditor mencoba bypass dengan mengubah direction -> outgoing
        $this->actingAs($auditor)->put(route('letters.update', $letter->id), [
            'letter_number' => '001/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Keluar Bypass',
            'sender' => 'Komisaris',
            'recipient' => 'Direksi',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
        ])->assertRedirect();

        $letter->refresh();
        $this->assertSame('outgoing', $letter->direction);
        $this->assertSame('pending_approval', $letter->approval_status);
        $this->assertNull($letter->approved_by);
        $this->assertStringStartsWith('DRAFT-', $letter->letter_number);
        $this->assertTrue($approver->fresh()->unreadNotifications()->exists());
    }

    public function test_meeting_minutes_respects_dibatalkan_status_from_form(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $meeting = Meeting::create([
            'title' => 'Rapat Koordinasi Q4',
            'meeting_type' => 'Rapat Internal',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-05',
            'meeting_date_end' => '2026-12-05',
            'start_time' => '09:00',
            'location' => 'Ruang Rapat Pedada LT.6',
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patch(route('meetings.update-minutes', $meeting->id), [
            'status' => 'Dibatalkan',
            'minutes_opening' => 'Rapat dibatalkan sesuai arahan pimpinan.',
        ])->assertRedirect();

        $this->assertSame('Dibatalkan', $meeting->fresh()->status);
    }

    public function test_notification_mark_as_read_returns_json_without_redirect_race(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $user->notify(new GeneralSystemNotification([
            'title' => 'Uji Notifikasi',
            'message' => 'Pesan uji klik notifikasi.',
            'url' => '/dashboard',
            'type' => 'general',
        ]));

        $notification = $user->unreadNotifications()->firstOrFail();

        $this->actingAs($user)
            ->postJson(route('notifications.mark-as-read', $notification->id))
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'id' => $notification->id,
            ]);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_role_change_clears_old_permissions_revokes_pjs_and_cascades_role_code(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'FIN', 'name' => 'Finance']);

        $customInternalRole = MasterRole::create([
            'code' => 'staf_kustom',
            'name' => 'Staf Kustom Internal',
            'access_scope' => MasterRole::SCOPE_INTERNAL,
            'is_active' => true,
        ]);

        $picRole = MasterRole::create([
            'code' => 'pic_divisi',
            'name' => 'PIC Divisi',
            'access_scope' => MasterRole::SCOPE_DEPARTMENT_ONLY,
            'is_active' => true,
        ]);

        // 7a: Pindah dari manager_spi (16+ izin) -> peran kustom internal (default []) WAJIB membersihkan izin lama
        $user = User::factory()->create([
            'role' => 'manager_spi',
            'department_id' => $dept->id,
            'is_pjs' => true,
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->subDay()->toDateString(),
            'pjs_end_date' => now()->addDays(3)->toDateString(),
        ]);
        $user->syncDefaultRolePermissions();
        $this->assertTrue($user->hasPermission('approve_letter'));

        $this->actingAs($admin)->put(route('users.update', $user->id), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $customInternalRole->code,
            'department_id' => $dept->id,
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame([], $user->permissions()->pluck('name')->all());
        $this->assertTrue($user->has_custom_permissions);

        // 7c: Ubah code MasterRole non-sistem -> cascade ke users.role & users.pjs_role
        $user->update(['pjs_role' => $customInternalRole->code]);
        $this->actingAs($admin)->put(route('master-roles.update', $customInternalRole->id), [
            'code' => 'staf_kustom_v2',
            'name' => 'Staf Kustom Internal',
            'access_scope' => MasterRole::SCOPE_INTERNAL,
            'is_active' => true,
        ])->assertRedirect(route('master-roles.index'));

        $user->refresh();
        $this->assertSame('staf_kustom_v2', $user->role);
        $this->assertSame('staf_kustom_v2', $user->pjs_role);

        // 7b-1: Ubah access_scope peran menjadi department_only -> auto-revoke PJS seluruh pemegang peran tsb
        $this->actingAs($admin)->put(route('master-roles.update', $customInternalRole->id), [
            'code' => 'staf_kustom_v2',
            'name' => 'Staf Kustom Internal',
            'access_scope' => MasterRole::SCOPE_DEPARTMENT_ONLY,
            'is_active' => true,
        ])->assertRedirect(route('master-roles.index'));

        $user->refresh();
        $this->assertFalse($user->is_pjs);
        $this->assertNull($user->pjs_role);
        $this->assertFalse($user->is_pjs_active);

        // 7b-2: Ubah user ber-PJS aktif menjadi peran department_only via UserController -> auto-revoke PJS
        $pjsUser = User::factory()->create([
            'role' => 'auditor',
            'department_id' => $dept->id,
            'is_pjs' => true,
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->subDay()->toDateString(),
            'pjs_end_date' => now()->addDays(5)->toDateString(),
        ]);
        $this->assertTrue($pjsUser->is_pjs_active);

        $this->actingAs($admin)->put(route('users.update', $pjsUser->id), [
            'name' => $pjsUser->name,
            'email' => $pjsUser->email,
            'role' => $picRole->code,
            'department_id' => $dept->id,
        ])->assertRedirect();

        $pjsUser->refresh();
        $this->assertFalse($pjsUser->is_pjs);
        $this->assertNull($pjsUser->pjs_role);
        $this->assertFalse($pjsUser->is_pjs_active);

        // 7b-3: Guard langsung pada accessor is_pjs_active untuk department_only & super_admin
        $pjsUser->forceFill([
            'is_pjs' => true,
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->subDay(),
            'pjs_end_date' => now()->addDay(),
        ])->save();
        $this->assertFalse($pjsUser->fresh()->is_pjs_active);
    }

    public function test_idor_mutation_endpoints_return_403_for_meetings_letters_and_dispositions(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        DispositionInstruction::firstOrCreate(['name' => 'Untuk Ditindaklanjuti'], ['is_active' => true]);

        // Akun PIC Finance (department_only) yang sengaja diberi semua izin mutasi untuk menguji pagar anti-IDOR
        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $picFin->permissions()->sync(
            Permission::whereIn('name', [
                'read_meeting', 'update_meeting', 'delete_meeting',
                'read_minutes', 'update_minutes', 'delete_minutes',
                'read_letters_internal', 'update_letters_internal', 'delete_letters_internal',
                'read_letters_external', 'update_letters_external', 'delete_letters_external', 'create_letters_external',
                'read_disposition', 'create_disposition', 'update_disposition', 'delete_disposition',
            ])->pluck('id')->all()
        );

        // 1. Meeting Rahasia -> 403 pada update, updateStatus, updateMinutes, destroy
        $secretMeeting = Meeting::create([
            'title' => 'Rapat Rahasia Komisaris',
            'meeting_type' => 'Rapat Komisaris',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-08',
            'meeting_date_end' => '2026-12-08',
            'start_time' => '10:00',
            'location' => 'Ruang Komisaris',
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picFin)->put(route('meetings.update', $secretMeeting->id), [
            'title' => 'Dibajak',
            'meeting_type' => 'Rapat Komisaris',
            'meeting_mode' => 'Offline',
            'meeting_date_start' => '2026-12-08',
            'meeting_date_end' => '2026-12-08',
            'start_time' => '10:00',
            'location' => 'Ruang Komisaris',
            'invitees' => ['komisaris@bsp.co.id'],
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
        ])->assertStatus(403);

        $this->actingAs($picFin)->patch(route('meetings.update-status', $secretMeeting->id), [
            'status' => 'Dibatalkan',
        ])->assertStatus(403);

        $this->actingAs($picFin)->patch(route('meetings.update-minutes', $secretMeeting->id), [
            'minutes_opening' => 'Coba timpa notulen rahasia',
        ])->assertStatus(403);

        $this->actingAs($picFin)->delete(route('meetings.destroy', $secretMeeting->id))
            ->assertStatus(403);

        // 2. Surat Departemen Lain -> 403 pada update & destroy; updateFollowUp 403 pada surat internal & pending_approval
        $opsLetter = Letter::create([
            'letter_number' => '010/OPS/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Internal OPS',
            'sender' => 'Operations',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picFin)->put(route('letters.update', $opsLetter->id), [
            'letter_number' => '010/OPS/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Dibajak PIC Finance',
            'sender' => 'Operations',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
        ])->assertStatus(403);

        $this->actingAs($picFin)->delete(route('letters.destroy', $opsLetter->id))
            ->assertStatus(403);

        // updateFollowUp ditolak untuk surat internal (meski departemen sendiri) & surat eksternal pending_approval
        $finInternalLetter = Letter::create([
            'letter_number' => '011/FIN/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Surat Internal FIN',
            'sender' => 'Finance',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picFin)->patch(route('letters.update-followup', $finInternalLetter->id), [
            'followup_status' => 'completed',
        ])->assertStatus(403);

        $finPendingExternal = Letter::create([
            'letter_number' => 'DRAFT-UM-20261201',
            'scope' => 'external',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Konsep Eksternal FIN',
            'sender' => 'Komisaris',
            'recipient' => 'SKK Migas',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picFin)->patch(route('letters.update-followup', $finPendingExternal->id), [
            'followup_status' => 'completed',
        ])->assertStatus(403);

        // Scope tampering: user hanya punya update_letters_internal (tanpa update_letters_external) -> 403 saat ubah scope ke external
        $internalOnlyEditor = User::factory()->create([
            'role' => 'auditor',
            'has_custom_permissions' => true,
        ]);
        $internalOnlyEditor->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal', 'update_letters_internal'])->pluck('id')->all()
        );

        $this->actingAs($internalOnlyEditor)->put(route('letters.update', $finInternalLetter->id), [
            'letter_number' => '011/FIN/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Pindah ke Eksternal',
            'sender' => 'Finance',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-01',
            'confidentiality' => 'Biasa',
        ])->assertStatus(403);

        // 3. Disposisi milik orang lain -> 403 pada update & destroy untuk non-owner (bukan super_admin)
        $disposition = Disposition::create([
            'letter_id' => $opsLetter->id,
            'from_user_id' => $admin->id,
            'to_user_id' => $picFin->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);

        $this->actingAs($picFin)->put(route('dispositions.update', $disposition->id), [
            'letter_id' => $opsLetter->id,
            'recipient_ids' => [$picFin->id],
            'urgency' => 'Biasa',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-25',
        ])->assertStatus(403);

        $this->actingAs($picFin)->delete(route('dispositions.destroy', $disposition->id))
            ->assertStatus(403);
    }
}
