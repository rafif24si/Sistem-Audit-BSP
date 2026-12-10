<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionRecipient;
use App\Models\Employee;
use App\Models\Kpi;
use App\Models\KpiCategory;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\Permission;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaveEightFinalCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_and_demo_data_seeder_run_cleanly_without_sql_errors(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Semua pegawai di EmployeeSeeder memiliki department_id valid (tidak null)
        $this->assertGreaterThanOrEqual(8, Employee::count());
        $this->assertSame(0, Employee::whereNull('department_id')->count());

        // Dokumen Master memiliki document_type_id valid (tidak null)
        $this->assertGreaterThanOrEqual(4, MasterDocument::count());
        $this->assertSame(0, MasterDocument::whereNull('document_type_id')->count());

        // KPI terhubung ke kpi_period_id valid
        $this->assertGreaterThanOrEqual(4, Kpi::count());
        $this->assertSame(0, Kpi::whereNull('kpi_period_id')->count());

        // Disposisi memiliki baris pivot disposition_recipients dan urgency valid
        $this->assertGreaterThanOrEqual(2, Disposition::count());
        $this->assertGreaterThanOrEqual(2, DispositionRecipient::count());
        $this->assertSame(0, Disposition::where('urgency', 'Kilat')->count());
    }

    public function test_disposition_update_blocks_cross_department_letter_idor_with_403(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $deptFin = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $deptOps = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operations']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $picFin->permissions()->sync(
            Permission::whereIn('name', ['read_disposition', 'create_disposition', 'update_disposition'])->pluck('id')->all()
        );

        $recipient = User::factory()->create([
            'role' => 'auditor',
            'has_custom_permissions' => true,
        ]);
        $recipient->permissions()->sync(
            Permission::whereIn('name', ['read_disposition'])->pluck('id')->all()
        );

        $finLetter = Letter::create([
            'letter_number' => '001/FIN/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Finance',
            'sender' => 'Direksi',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $opsLetter = Letter::create([
            'letter_number' => '002/OPS/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Rahasia OPS',
            'sender' => 'Direksi',
            'recipient' => 'Operations',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $disp = Disposition::create([
            'letter_id' => $finLetter->id,
            'from_user_id' => $picFin->id,
            'to_user_id' => $recipient->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);

        $this->actingAs($picFin)->put(route('dispositions.update', $disp->id), [
            'letter_id' => $opsLetter->id,
            'recipient_ids' => [$recipient->id],
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-20',
            'notes' => 'Coba pindah ke surat OPS',
        ])->assertForbidden();

        $this->assertSame($finLetter->id, $disp->fresh()->letter_id);
    }

    public function test_user_update_without_employee_id_field_preserves_existing_employee_link(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $emp = Employee::create([
            'name' => 'Sari Pegawai',
            'email' => 'sari.preserve@bsp.co.id',
            'department_id' => $dept->id,
        ]);
        $target = User::factory()->create([
            'name' => 'Sari Pegawai',
            'email' => 'sari.preserve@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => $emp->id,
            'department_id' => $dept->id,
        ]);

        // Kirim update parsial tanpa kunci employee_id
        $this->actingAs($admin)->put(route('users.update', $target->id), [
            'name' => 'Sari Diperbarui',
            'email' => 'sari.preserve@bsp.co.id',
            'role' => 'auditor',
        ])->assertRedirect();

        $this->assertSame($emp->id, $target->fresh()->employee_id);
        $this->assertSame('Sari Diperbarui', $emp->fresh()->name);
    }

    public function test_kpi_numeric_max_bound_and_master_role_auto_slug_max_50_chars(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $period = KpiPeriod::create(['year' => '2026', 'is_active' => true]);
        $cat = KpiCategory::create(['name' => 'Pengawasan', 'is_active' => true]);

        // Nilai KPI >= 1.000.000 ditolak rapi oleh validasi (422 / session errors, bukan SQL 500)
        $this->actingAs($admin)->post(route('kpis.store'), [
            'title' => 'KPI Nilai Ekstrem',
            'category' => $cat->name,
            'target_value' => 1500000,
            'realization_value' => 1000000,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
        ])->assertSessionHasErrors(['target_value', 'realization_value']);

        // Auto-slug MasterRole panjang dipotong aman <= 50 karakter
        $longRoleName = 'Koordinator Pengawasan Kepatuhan Tata Kelola Risiko Operasional Lapangan Wilayah Kerja';
        $this->actingAs($admin)->post(route('master-roles.store'), [
            'name' => $longRoleName,
            'access_scope' => MasterRole::SCOPE_INTERNAL,
            'is_active' => true,
        ])->assertRedirect(route('master-roles.index'));

        $createdRole = MasterRole::where('name', $longRoleName)->firstOrFail();
        $this->assertLessThanOrEqual(50, strlen($createdRole->code));
    }

    public function test_rejected_outgoing_letter_switched_to_incoming_or_cc_becomes_approved(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $letter = Letter::create([
            'letter_number' => 'DRAFT-UM-20261210',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'UM',
            'subject' => 'Konsep Surat Ditolak',
            'sender' => 'Komisaris',
            'recipient' => 'Direksi',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'rejected',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->put(route('letters.update', $letter->id), [
            'letter_number' => '055/DIR-BSP/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Diubah Menjadi Surat Masuk',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
        ])->assertRedirect();

        $fresh = $letter->fresh();
        $this->assertSame('incoming', $fresh->direction);
        $this->assertSame('approved', $fresh->approval_status);
    }

    public function test_meeting_minutes_request_returns_403_before_validation_for_unauthorized_user(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $pic = User::factory()->create([
            'role' => 'auditee',
            'has_custom_permissions' => true,
        ]);
        $pic->permissions()->sync(
            Permission::whereIn('name', ['read_minutes', 'update_minutes'])->pluck('id')->all()
        );

        $secretMeeting = Meeting::create([
            'title' => 'Rapat Rahasia Internal',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'status' => 'Selesai',
            'is_past_archive' => false,
            'invitees' => ['komisaris@bsp.co.id'],
            'created_by' => $admin->id,
        ]);

        // Kirim payload kosong/invalid -> wajib langsung 403 di authorize(), bukan 422
        $this->actingAs($pic)->patch(route('meetings.update-minutes', $secretMeeting->id), [])
            ->assertForbidden();
    }

    public function test_pending_letter_approval_notification_does_not_leak_cross_department_to_department_only(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $deptFin = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $deptOps = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operations']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $picFin->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal', 'approve_letter'])->pluck('id')->all()
        );

        $opsOutgoing = Letter::create([
            'letter_number' => 'DRAFT-ST-OPS-001',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'subject' => 'Surat Keluar Rahasia OPS',
            'sender' => 'Komisaris',
            'recipient' => 'Operations',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'pending_approval',
            'created_by' => $admin->id,
        ]);

        NotificationService::notifyPendingLetterApproval($opsOutgoing);

        $this->assertSame(0, $picFin->notifications()->count());
        $this->assertGreaterThanOrEqual(1, $admin->notifications()->count());
    }
}
