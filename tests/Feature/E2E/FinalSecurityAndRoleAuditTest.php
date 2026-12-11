<?php

namespace Tests\Feature\E2E;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\DocumentType;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\MasterRole;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalSecurityAndRoleAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
    }

    public function test_security_headers_are_applied_on_web_responses_and_hsts_on_https(): void
    {
        $guestResponse = $this->get(route('login'));
        $guestResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Strict-Transport-Security');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $authResponse = $this->actingAs($admin)->get(route('dashboard'));
        $authResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $httpsResponse = $this->actingAs($admin)->get('https://localhost/dashboard');
        $httpsResponse->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_password_recovery_and_rsvp_routes_enforce_rate_limiting(): void
    {
        Notification::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('password.email'), ['email' => 'notfound@bsp.co.id']);
        }
        $this->post(route('password.email'), ['email' => 'notfound@bsp.co.id'])
            ->assertStatus(429);

        for ($i = 0; $i < 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
                ->post(route('password.store'), [
                    'token' => 'invalid-token',
                    'email' => 'notfound@bsp.co.id',
                    'password' => 'Password123!',
                    'password_confirmation' => 'Password123!',
                ]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
            ->post(route('password.store'), [
                'token' => 'invalid-token',
                'email' => 'notfound@bsp.co.id',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertStatus(429);

        $rsvpRoute = app('router')->getRoutes()->getByName('meetings.rsvp');
        $this->assertNotNull($rsvpRoute);
        $this->assertContains('throttle:30,1', $rsvpRoute->gatherMiddleware());
    }

    public function test_uploaded_file_spoofed_php_extension_is_neutralized_to_mime_extension(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'super_admin']);

        // 1. Both raw PHP and MIME-spoofed .php uploads are strictly rejected by validation
        $rawPhp = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "owned"; ?>');
        $this->actingAs($admin)->post(route('letters.store'), [
            'letter_number' => '000/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Tolak Skrip PHP',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'file' => $rawPhp,
        ])->assertSessionHasErrors('file');

        $spoofedPhp = UploadedFile::fake()->create('evil.php', 10, 'application/pdf');
        $this->actingAs($admin)->post(route('letters.store'), [
            'letter_number' => '000B/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Tolak File Ekstensi PHP',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'file' => $spoofedPhp,
        ])->assertSessionHasErrors('file');

        // 2. Real UploadedFile with valid PDF bytes disguised as .jpg is normalized to MIME-derived .pdf extension
        $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";
        $tmpPath = tempnam(sys_get_temp_dir(), 'sec_pdf_');
        file_put_contents($tmpPath, $pdfBytes);
        $disguisedFile = new UploadedFile($tmpPath, 'disguised.jpg', 'image/jpeg', null, true);

        $this->actingAs($admin)->post(route('letters.store'), [
            'letter_number' => '001/KOM-BSP/UM/XII/2026',
            'scope' => 'internal',
            'direction' => 'incoming',
            'letter_type_code' => 'UM',
            'subject' => 'Uji Netralisasi Ekstensi Spoof',
            'sender' => 'Direksi',
            'recipient' => 'Komisaris',
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'file' => $disguisedFile,
        ])->assertRedirect(route('letters.internal'));

        @unlink($tmpPath);

        $letter = Letter::latest('id')->firstOrFail();
        $this->assertStringEndsWith('.pdf', $letter->file_path);
        $this->assertStringNotContainsString('.jpg', $letter->file_path);
        Storage::disk('local')->assertExists($letter->file_path);
    }

    public function test_full_cross_role_simulation_komisaris_komite_audit_manager_auditor_pjs_auditee_and_public(): void
    {
        Storage::fake('local');

        $deptFin = Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Finance']);
        $deptOps = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operations']);
        $docType = DocumentType::firstOrCreate(['code' => 'SOP'], ['name' => 'Standard Operating Procedure']);
        $period = KpiPeriod::firstOrCreate(['year' => '2026'], ['is_active' => true]);

        MasterRole::updateOrCreate(['code' => 'komisaris'], ['name' => 'Komisaris', 'access_scope' => MasterRole::SCOPE_INTERNAL, 'is_active' => true, 'is_system' => false, 'order_index' => 2]);
        MasterRole::updateOrCreate(['code' => 'komite_audit'], ['name' => 'Komite Audit', 'access_scope' => MasterRole::SCOPE_INTERNAL, 'is_active' => true, 'is_system' => false, 'order_index' => 3]);
        MasterRole::updateOrCreate(['code' => 'manager'], ['name' => 'Manager', 'access_scope' => MasterRole::SCOPE_INTERNAL, 'is_active' => true, 'is_system' => false, 'order_index' => 4]);

        $admin = User::factory()->create(['role' => 'super_admin']);

        $komisaris = User::factory()->create([
            'name' => 'Pejabat Komisaris',
            'role' => 'komisaris',
            'department_id' => $deptFin->id,
            'has_custom_permissions' => true,
        ]);
        $komisaris->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal', 'approve_letter', 'read_disposition', 'create_disposition'])->pluck('id')->all()
        );

        $komiteAudit = User::factory()->create([
            'name' => 'Ketua Komite Audit',
            'role' => 'komite_audit',
            'has_custom_permissions' => true,
        ]);
        $komiteAudit->permissions()->sync(
            Permission::whereIn('name', ['read_letters_internal', 'read_kpi'])->pluck('id')->all()
        );

        $manager = User::factory()->create([
            'name' => 'Manager Terkait',
            'role' => 'manager',
            'has_custom_permissions' => true,
        ]);
        $manager->permissions()->sync(
            Permission::whereIn('name', ['read_meeting', 'read_minutes'])->pluck('id')->all()
        );

        $auditor = User::factory()->create(['name' => 'Staf Sekretariat', 'role' => 'auditor']);

        $picOps = User::factory()->create([
            'name' => 'PIC Operations',
            'role' => 'auditee',
            'department_id' => $deptOps->id,
        ]);

        // 1. Auditor membuat surat keluar -> wajib pending_approval & DRAFT-; tidak bisa approve sendiri (403)
        $this->actingAs($auditor)->post(route('letters.store'), [
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'ST',
            'subject' => 'Konsep Surat Tugas Komisaris',
            'sender' => 'Komisaris PT Bumi Siak Pusako',
            'recipient' => 'Kepala Departemen Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Rahasia',
            'file' => UploadedFile::fake()->createWithContent('konsep.pdf', '%PDF-1.4 test'),
        ])->assertRedirect(route('letters.internal'));

        $outgoing = Letter::latest('id')->firstOrFail();
        $this->assertSame('pending_approval', $outgoing->approval_status);
        $this->assertStringStartsWith('DRAFT-', $outgoing->letter_number);

        $this->actingAs($auditor)->patch(route('letters.approve', $outgoing->id), ['approval_status' => 'approved'])->assertForbidden();

        // 2. Komisaris menyetujui surat -> auto-numbering KOM-BSP, lalu menerbitkan disposisi & unduh PDF, serta akses E-Book
        $this->actingAs($komisaris)->patch(route('letters.approve', $outgoing->id), ['approval_status' => 'approved'])->assertRedirect();
        $outgoing->refresh();
        $this->assertSame('approved', $outgoing->approval_status);
        $this->assertStringContainsString('/KOM-BSP/', $outgoing->letter_number);

        $this->actingAs($komisaris)->post(route('dispositions.store'), [
            'letter_id' => $outgoing->id,
            'recipient_ids' => [$auditor->id],
            'urgency' => 'Segera',
            'instruction' => 'Untuk Ditindaklanjuti',
            'due_date' => '2026-12-20',
            'notes' => 'Segera eksekusi.',
        ])->assertRedirect(route('dispositions.index'));

        $disp = Disposition::latest('id')->firstOrFail();
        $this->actingAs($komisaris)->get(route('dispositions.pdf', $disp->id))->assertOk();
        $this->actingAs($komisaris)->get(route('guide.index'))->assertOk();
        $this->actingAs($komisaris)->get(route('guide.pdf'))->assertOk();

        // 3. Komite Audit & Manager mematuhi Matriks CRUD (izin dicentang OK, tidak dicentang 403)
        $this->actingAs($komiteAudit)->get(route('kpis.index'))->assertOk();
        $this->actingAs($komiteAudit)->patch(route('letters.approve', $outgoing->id), ['approval_status' => 'approved'])->assertForbidden();
        $this->actingAs($manager)->get(route('meetings.index'))->assertOk();
        $this->actingAs($manager)->get(route('dispositions.index'))->assertForbidden();

        // 4. Siklus 4 kondisi PJS pada Staf Sekretariat (Terjadwal -> Aktif -> Kedaluwarsa -> Dicabut)
        $secondOutgoing = Letter::create([
            'letter_number' => 'DRAFT-ST-002',
            'scope' => 'internal',
            'direction' => 'outgoing',
            'letter_type_code' => 'ST',
            'subject' => 'Konsep Surat Uji PJS',
            'sender' => 'Komisaris',
            'recipient' => 'Finance',
            'recipient_department_id' => $deptFin->id,
            'letter_date' => '2026-12-10',
            'confidentiality' => 'Biasa',
            'approval_status' => 'pending_approval',
            'created_by' => $auditor->id,
        ]);

        // Terjadwal (besok -> +3 hari WIB) -> belum aktif
        $this->actingAs($admin)->post(route('permissions.update-pjs', $auditor->id), [
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->addDay()->format('Y-m-d'),
            'pjs_end_date' => now()->addDays(3)->format('Y-m-d'),
        ])->assertRedirect();
        $this->assertFalse($auditor->fresh()->is_pjs_active);
        $this->actingAs($auditor->fresh())->patch(route('letters.approve', $secondOutgoing->id), ['approval_status' => 'approved'])->assertForbidden();

        // Aktif (hari ini -> +3 hari WIB) -> mewarisi approval
        $this->actingAs($admin)->post(route('permissions.update-pjs', $auditor->id), [
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->format('Y-m-d'),
            'pjs_end_date' => now()->addDays(3)->format('Y-m-d'),
        ])->assertRedirect();
        $this->assertTrue($auditor->fresh()->is_pjs_active);
        $this->actingAs($auditor->fresh())->patch(route('letters.approve', $secondOutgoing->id), ['approval_status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $secondOutgoing->fresh()->approval_status);

        // Kedaluwarsa (kemarin) -> otomatis gugur
        $auditor->forceFill(['pjs_start_date' => now()->subDays(5)->format('Y-m-d'), 'pjs_end_date' => now()->subDay()->format('Y-m-d')])->save();
        $this->assertFalse($auditor->fresh()->is_pjs_active);

        // Dicabut -> ditolak saat coba tetapkan PJS pada PIC departemen
        $this->actingAs($admin)->delete(route('permissions.revoke-pjs', $auditor->id))->assertRedirect();
        $this->assertFalse((bool) $auditor->fresh()->is_pjs);

        $this->actingAs($admin)->post(route('permissions.update-pjs', $picOps->id), [
            'pjs_role' => 'komisaris',
            'pjs_start_date' => now()->format('Y-m-d'),
            'pjs_end_date' => now()->addDays(2)->format('Y-m-d'),
        ])->assertSessionHasErrors('pjs_role');

        // 5. Isolasi PIC Unit Kerja (department_only): blokir lintas unit untuk Surat, Disposisi, SOP Rahasia, KPI Evidence, Rapat Rahasia & Arsip Lampau
        Storage::disk('local')->put('private/documents/sop-fin-secret.pdf', '%PDF-1.4 secret');
        $finSecretSop = MasterDocument::create([
            'document_number' => 'FIN-BSP/SOP/999',
            'title' => 'SOP Keuangan Rahasia',
            'department_id' => $deptFin->id,
            'document_type_id' => $docType->id,
            'version' => '01',
            'effective_date' => '2026-12-01',
            'expired_date' => '2029-12-01',
            'control_status' => 'TERKENDALI',
            'confidentiality' => 'Rahasia',
            'file_path' => 'private/documents/sop-fin-secret.pdf',
            'created_by' => $admin->id,
        ]);

        Storage::disk('local')->put('private/kpis/kpi-bukti.pdf', '%PDF-1.4 kpi');
        $kpi = Kpi::create([
            'title' => 'KPI Internal Komisaris',
            'category' => 'Tata Kelola',
            'target_value' => 100,
            'realization_value' => 90,
            'unit' => '%',
            'kpi_period_id' => $period->id,
            'polarity' => 'positive',
            'status' => 'Dalam Proses',
            'evidence_path' => 'private/kpis/kpi-bukti.pdf',
            'created_by' => $admin->id,
        ]);

        $secretMeeting = Meeting::create([
            'title' => 'Rapat Rahasia Komisaris',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2026-12-12',
            'confidentiality' => 'Rahasia',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'invitees' => ['komisaris@bsp.co.id'],
            'created_by' => $admin->id,
        ]);

        $pastArchive = Meeting::create([
            'title' => 'Arsip Lampau 2024',
            'meeting_type' => 'Rapat Evaluasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => '2024-06-01',
            'confidentiality' => 'Biasa',
            'status' => 'Selesai',
            'is_past_archive' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($picOps)->get(route('letters.download', $outgoing->id))->assertForbidden();
        $this->actingAs($picOps)->get(route('documents.download', $finSecretSop->id))->assertForbidden();
        $this->actingAs($picOps)->get(route('kpis.evidence', $kpi->id))->assertForbidden();
        $this->actingAs($picOps)->get(route('meetings.show', $secretMeeting->id))->assertForbidden();
        $this->actingAs($admin)->patch(route('meetings.update-status', $pastArchive->id), ['status' => 'Dibatalkan'])->assertForbidden();

        // 6. Akses Publik / Tamu: /register 404, DELETE /profile 405, RSVP publik tanpa duplikasi log
        $this->get('/register')->assertNotFound();
        $this->actingAs($auditor)->delete('/profile')->assertStatus(405);

        $publicMeeting = Meeting::create([
            'title' => 'Rapat Koordinasi Terbuka',
            'meeting_type' => 'Rapat Koordinasi',
            'meeting_mode' => 'Offline',
            'platform' => 'Tatap Muka',
            'meeting_date_start' => now()->addDays(4)->format('Y-m-d'),
            'confidentiality' => 'Biasa',
            'status' => 'Terjadwal',
            'is_past_archive' => false,
            'created_by' => $admin->id,
        ]);
        $rsvpToken = 'AUDITPUBLICTOKEN1234567890';
        MeetingAttendance::create([
            'meeting_id' => $publicMeeting->id,
            'name' => 'Tamu Eksternal',
            'email' => 'tamu@skkmigas.go.id',
            'token' => $rsvpToken,
            'status' => 'pending',
        ]);

        $this->followingRedirects()->post(route('meetings.rsvp-reason', $rsvpToken), [
            'decline_reason' => 'Dinas luar daerah.',
        ])->assertOk();

        $this->assertSame(1, ActivityLog::where('action', 'MEETING_RSVP')->count());

        $publicMeeting->update(['status' => 'Selesai']);
        $this->get(route('meetings.rsvp', ['token' => $rsvpToken, 'status' => 'attending']))->assertNotFound();
    }
}
