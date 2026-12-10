<?php

namespace Tests\Feature\E2E;

use App\Models\Department;
use App\Models\Disposition;
use App\Models\DispositionRecipient;
use App\Models\DocumentType;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WaveSixPreFreezeRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
    }

    public function test_date_casts_serialize_without_utc_off_by_one_shift_in_asia_jakarta(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);
        date_default_timezone_set('Asia/Jakarta');

        $dept = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'Standard Operating Procedure']);

        $user = User::factory()->create([
            'role' => 'auditor',
            'department_id' => $dept->id,
            'is_pjs' => true,
            'pjs_role' => 'komisaris',
            'pjs_start_date' => '2026-12-10',
            'pjs_end_date' => '2026-12-20',
        ]);

        $doc = MasterDocument::create([
            'document_number' => 'FIN-BSP/SOP/001',
            'title' => 'SOP Keuangan',
            'department_id' => $dept->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-12-10',
            'expired_date' => '2029-12-10',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Terbatas',
            'file_path' => 'private/documents/test_sop.pdf',
            'created_by' => $user->id,
        ]);

        $letter = Letter::create([
            'letter_number' => '001/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Uji Tanggal',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'recipient_department_id' => $dept->id,
            'letter_date' => '2026-12-10',
            'received_date' => '2026-12-11',
            'followup_due_date' => '2026-12-15',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $user->id,
        ]);

        $disp = Disposition::create([
            'letter_id' => $letter->id,
            'from_user_id' => $user->id,
            'to_user_id' => $user->id,
            'urgency' => 'Biasa',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-18',
            'status' => 'pending',
        ]);

        $meeting = Meeting::create([
            'title' => 'Rapat Uji Tanggal',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-10',
            'meeting_date_end' => '2026-12-12',
            'confidentiality' => 'Biasa',
            'status' => 'Terjadwal',
            'created_by' => $user->id,
        ]);

        $this->assertSame('2026-12-10', $user->fresh()->toArray()['pjs_start_date']);
        $this->assertSame('2026-12-20', $user->fresh()->toArray()['pjs_end_date']);
        $this->assertSame('2026-12-10', $doc->fresh()->toArray()['effective_date']);
        $this->assertSame('2029-12-10', $doc->fresh()->toArray()['expired_date']);
        $this->assertSame('2026-12-10', $letter->fresh()->toArray()['letter_date']);
        $this->assertSame('2026-12-11', $letter->fresh()->toArray()['received_date']);
        $this->assertSame('2026-12-15', $letter->fresh()->toArray()['followup_due_date']);
        $this->assertSame('2026-12-18', $disp->fresh()->toArray()['due_date']);
        $this->assertSame('2026-12-10', $meeting->fresh()->toArray()['meeting_date_start']);
        $this->assertSame('2026-12-12', $meeting->fresh()->toArray()['meeting_date_end']);
    }

    public function test_user_request_rejects_duplicate_employee_id_and_syncs_on_store(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $dept = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $emp = Employee::create([
            'name' => 'Budi Lama',
            'email' => 'budi.lama@bsp.co.id',
            'department_id' => $dept->id,
            'position' => 'Staf',
        ]);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Budi Baru',
            'email' => 'budi.baru@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => $emp->id,
            'department_id' => $dept->id,
        ])->assertRedirect(route('users.index'));

        // Sinkronisasi store() ke employees
        $this->assertSame('Budi Baru', $emp->fresh()->name);
        $this->assertSame('budi.baru@bsp.co.id', $emp->fresh()->email);

        // User kedua tidak boleh menautkan employee_id yang sama
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Budi Duplikat',
            'email' => 'budi.dup@bsp.co.id',
            'role' => 'auditor',
            'employee_id' => $emp->id,
            'department_id' => $dept->id,
        ])->assertSessionHasErrors('employee_id');
    }

    public function test_super_admin_cannot_self_demote(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->put(route('users.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'auditor',
        ])->assertSessionHasErrors('role');

        $this->assertSame('super_admin', $admin->fresh()->role);
    }

    public function test_department_only_inertia_props_are_isolated_for_dispositions_and_letters(): void
    {
        $deptFin = Department::create(['code' => 'FIN', 'name' => 'Finance']);
        $deptOps = Department::create(['code' => 'OPS', 'name' => 'Operations']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $picFin = User::factory()->create([
            'role' => 'auditee',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $picFin->permissions()->sync(
            Permission::whereIn('name', ['read_disposition', 'read_letters_internal', 'read_letters_external'])->pluck('id')->all()
        );

        Letter::create([
            'letter_number' => '001/OPS/RAHASIA/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Rahasia OPS',
            'sender' => 'Pengirim Rahasia OPS',
            'recipient' => 'Penerima Rahasia OPS',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        Letter::create([
            'letter_number' => '002/OPS/EXT/2026',
            'scope' => 'external',
            'direction' => 'incoming',
            'subject' => 'Surat Eksternal OPS',
            'sender' => 'Vendor Rahasia OPS',
            'recipient' => 'Kepala OPS Eksklusif',
            'recipient_department_id' => $deptOps->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        // Dispositions index tidak membocorkan incomingLetters lintas departemen
        $this->actingAs($picFin)->get(route('dispositions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dispositions/Index')
                ->has('incomingLetters', 0)
            );

        // Internal & External letter suggestions tidak membocorkan pengirim/penerima departemen lain
        $this->actingAs($picFin)->get(route('letters.internal'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('senderSuggestions', fn ($list) => ! collect($list)->contains('Pengirim Rahasia OPS'))
                ->where('recipientSuggestions', fn ($list) => ! collect($list)->contains('Penerima Rahasia OPS'))
            );

        $this->actingAs($picFin)->get(route('letters.external'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('senderSuggestions', fn ($list) => ! collect($list)->contains('Vendor Rahasia OPS'))
                ->where('recipientSuggestions', fn ($list) => ! collect($list)->contains('Kepala OPS Eksklusif'))
            );
    }

    public function test_letter_approve_rejects_incoming_and_cc_letters(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $incoming = Letter::create([
            'letter_number' => '001/IN/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Masuk',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $cc = Letter::create([
            'letter_number' => '002/CC/2026',
            'scope' => 'internal',
            'direction' => 'cc',
            'subject' => 'Surat Tembusan',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patch(route('letters.approve', $incoming->id), [
            'approval_status' => 'approved',
        ])->assertForbidden();

        $this->actingAs($admin)->patch(route('letters.approve', $cc->id), [
            'approval_status' => 'approved',
        ])->assertForbidden();
    }

    public function test_disposition_update_status_by_sender_syncs_all_recipient_pivots(): void
    {
        $sender = User::factory()->create(['role' => 'super_admin']);
        $rec1 = User::factory()->create(['role' => 'auditor']);
        $rec2 = User::factory()->create(['role' => 'auditor']);

        $letter = Letter::create([
            'letter_number' => '005/KOM/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'subject' => 'Surat Disposisi Multi',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'approved',
            'created_by' => $sender->id,
        ]);

        $disp = Disposition::create([
            'letter_id' => $letter->id,
            'from_user_id' => $sender->id,
            'to_user_id' => $rec1->id,
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);

        $p1 = DispositionRecipient::create(['disposition_id' => $disp->id, 'user_id' => $rec1->id, 'status' => 'pending']);
        $p2 = DispositionRecipient::create(['disposition_id' => $disp->id, 'user_id' => $rec2->id, 'status' => 'in_progress']);

        $this->actingAs($sender)->patch(route('dispositions.update-status', $disp->id), [
            'status' => 'completed',
            'completion_notes' => 'Ditutup menyeluruh oleh pimpinan.',
        ])->assertRedirect();

        $this->assertSame('completed', $disp->fresh()->status);
        $this->assertSame('completed', $p1->fresh()->status);
        $this->assertSame('completed', $p2->fresh()->status);
        $this->assertSame('Ditutup menyeluruh oleh pimpinan.', $p1->fresh()->completion_notes);
    }

    public function test_past_meeting_archive_cannot_be_changed_to_dibatalkan(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $pastArchive = Meeting::create([
            'title' => 'Arsip Historis 2024',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2024-05-10',
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'is_past_archive' => true,
            'minutes_opening' => 'Catatan pembukaan arsip.',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patch(route('meetings.update-minutes', $pastArchive->id), [
            'status' => 'Dibatalkan',
            'minutes_opening' => 'Mencoba membatalkan arsip lampau.',
        ])->assertSessionHasErrors('status');

        $this->assertSame('Selesai', $pastArchive->fresh()->status);
    }

    public function test_kpi_update_progress_can_clear_notes_to_null(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $period = KpiPeriod::create(['year' => 2026, 'is_active' => true]);
        $cat = KpiCategory::create(['name' => 'Pengawasan', 'is_active' => true]);

        $kpi = Kpi::create([
            'title' => 'Realisasi Rapat Evaluasi',
            'category' => $cat->name,
            'kpi_period_id' => $period->id,
            'target_value' => 12,
            'realization_value' => 6,
            'unit' => 'Rapat',
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'notes' => 'Catatan awal yang akan dikosongkan',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('kpis.update-progress', $kpi->id), [
            'realization_value' => 8,
            'status' => 'Dalam Proses',
            'notes' => '',
        ])->assertRedirect();

        $this->assertNull($kpi->fresh()->notes);
        $this->assertEquals(8.0, (float) $kpi->fresh()->realization_value);
    }
}
