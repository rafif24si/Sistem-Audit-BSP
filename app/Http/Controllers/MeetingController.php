<?php

namespace App\Http\Controllers;

use App\Http\Requests\MeetingMinutesRequest;
use App\Http\Requests\MeetingRequest;
use App\Http\Requests\MeetingRsvpReasonRequest;
use App\Http\Requests\MeetingRsvpRequest;
use App\Mail\MeetingInvitationMail;
use App\Mail\MeetingUpdatedMail;
use App\Models\Employee;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\MeetingPlatform;
use App\Models\MeetingRoom;
use App\Models\MeetingType;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\MeetingMailService;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MeetingController extends Controller
{
    /**
     * Display a listing of scheduled and completed meetings.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $search = $request->input('search');
        $status = $request->input('status');
        $meetingType = $request->input('meeting_type');
        $year = $request->input('year');

        $query = Meeting::with(['creator', 'attendances']);

        if ($year) {
            $query->whereYear('meeting_date_start', $year);
        }

        // Access filter: Auditee can only view meetings they are invited to or created
        if ($user->role === 'auditee') {
            $userEmails = $this->getUserMeetingEmails($user);
            $query->where(function ($q) use ($user, $userEmails) {
                $q->where('created_by', $user->id)
                    ->orWhereJsonContains('invitees', $user->name);

                foreach ($userEmails as $email) {
                    $q->orWhereJsonContains('invitees', $email);
                }

                if (! empty($userEmails)) {
                    $q->orWhereHas('attendances', function ($aq) use ($userEmails) {
                        $aq->whereIn('email', $userEmails);
                    });
                }
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('discussion_points', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($meetingType) {
            $query->where('meeting_type', $meetingType);
        }

        $meetings = $query->orderByDesc('meeting_date_start')
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $allUsers = User::with('department')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'department_id']);

        $employees = Employee::with('department')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'department_id']);

        $meetingTypes = MeetingType::orderBy('name')->get(['id', 'name']);
        $meetingRooms = MeetingRoom::orderBy('name')->get(['id', 'name', 'capacity']);
        $meetingPlatforms = MeetingPlatform::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $availableYears = Meeting::whereNotNull('meeting_date_start')
            ->selectRaw('DISTINCT YEAR(meeting_date_start) as year')
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all();

        if (!in_array((int) date('Y'), $availableYears)) {
            $availableYears[] = (int) date('Y');
        }
        if ($year && !in_array((int) $year, $availableYears)) {
            $availableYears[] = (int) $year;
        }
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        return Inertia::render('Meetings/Index', [
            'meetings' => $meetings,
            'allUsers' => $allUsers,
            'employees' => $employees,
            'meetingTypes' => $meetingTypes,
            'meetingRooms' => $meetingRooms,
            'meetingPlatforms' => $meetingPlatforms,
            'availableYears' => $availableYears,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'meeting_type' => $meetingType,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Display meeting details and E-Notulen form.
     */
    public function show(Meeting $meeting): Response
    {
        $user = Auth::user();

        // Enforce Meeting Security (Auditee access check)
        if ($user->role === 'auditee') {
            if (! $this->isUserInvitedToMeeting($user, $meeting) && $user->id !== $meeting->created_by) {
                abort(403, 'Akses Ditolak: Anda tidak terdaftar sebagai peserta dalam agenda rapat terbatas ini.');
            }
        }

        $meeting->load(['creator', 'attendances']);

        return Inertia::render('Meetings/Show', [
            'meeting' => $meeting,
            'canEditNotulen' => in_array($user->role, ['super_admin', 'manager_spi', 'auditor']) && $meeting->status === 'Selesai',
            'canChangeStatus' => in_array($user->role, ['super_admin', 'manager_spi']) || $user->is_pjs_active,
        ]);
    }

    /**
     * Store a newly scheduled meeting.
     */
    public function store(MeetingRequest $request): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user?->role, ['super_admin', 'manager_spi']) && ! $user?->is_pjs && ! $user?->hasPermission('meetings.manage')) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak menjadwalkan rapat.');
        }

        $data = $request->validated();

        if (($data['meeting_mode'] ?? 'Offline') === 'Offline') {
            $data['platform'] = 'Tatap Muka';
        } elseif (empty($data['platform'])) {
            $data['platform'] = 'Zoom';
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $safeTitle = Str::slug($data['title']);
            $ext = $file->getClientOriginalExtension();
            $fileName = "rapat_{$safeTitle}_" . time() . ".{$ext}";

            $path = $file->storeAs('private/meetings', $fileName, 'local');
            $data['attachment_path'] = $path;
        }

        $data['created_by'] = Auth::id();
        $meeting = Meeting::create($data);

        // Sinkronisasi daftar peserta ke tabel meeting_attendances (token RSVP unik)
        $attendances = $this->syncMeetingAttendances($meeting);
        $recipientCount = $attendances->count();

        // Distribusi email undangan secara asynchronous di background agar respon form instan
        if ($recipientCount > 0) {
            MeetingMailService::dispatchMeetingEmails($meeting, 'invitation');
        }

        $dateInfo = $meeting->meeting_date_start . ($meeting->meeting_date_end ? " s/d {$meeting->meeting_date_end}" : '');
        ActivityLogger::log(
            'CREATE_MEETING',
            "Menjadwalkan rapat: {$meeting->title} ({$meeting->meeting_type}) pada {$dateInfo} (Antrean email: {$recipientCount} peserta)"
        );

        return redirect()->route('meetings.index')
            ->with('success', "Jadwal rapat '{$meeting->title}' berhasil diterbitkan" . ($recipientCount > 0 ? " dan email undangan sedang dikirim ke {$recipientCount} peserta." : '.'));
    }

    /**
     * Update meeting schedule and details.
     */
    public function update(MeetingRequest $request, Meeting $meeting): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user?->role, ['super_admin', 'manager_spi']) && ! $user?->is_pjs && ! $user?->hasPermission('meetings.manage')) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak memperbarui jadwal rapat.');
        }

        $data = $request->validated();
        $isResendEmail = $request->boolean('is_resend_email');
        unset($data['is_resend_email']);

        if (($data['meeting_mode'] ?? 'Offline') === 'Offline') {
            $data['platform'] = 'Tatap Muka';
        } elseif (empty($data['platform'])) {
            $data['platform'] = 'Zoom';
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $safeTitle = Str::slug($data['title']);
            $ext = $file->getClientOriginalExtension();
            $fileName = "rapat_{$safeTitle}_" . time() . ".{$ext}";

            $path = $file->storeAs('private/meetings', $fileName, 'local');
            $data['attachment_path'] = $path;
        }

        $oldValues = $meeting->only([
            'title', 'sub_agenda', 'meeting_type', 'meeting_mode', 'platform',
            'meeting_date_start', 'meeting_date_end', 'start_time', 'end_time',
            'location', 'confidentiality', 'status', 'discussion_points', 'attachment_path',
        ]);

        $meeting->update($data);

        // Sinkronisasi daftar peserta & token RSVP
        $attendances = $this->syncMeetingAttendances($meeting);

        $newValues = $meeting->only([
            'title', 'sub_agenda', 'meeting_type', 'meeting_mode', 'platform',
            'meeting_date_start', 'meeting_date_end', 'start_time', 'end_time',
            'location', 'confidentiality', 'status', 'discussion_points', 'attachment_path',
        ]);

        $changedFields = $this->detectMeetingChangedFields($oldValues, $newValues);

        // Kirim ulang notifikasi email revisi secara asynchronous di background jika opsi dicentang
        $recipientCount = $attendances->count();
        $dispatchedRevision = $isResendEmail && $recipientCount > 0;
        if ($dispatchedRevision) {
            MeetingMailService::dispatchMeetingEmails($meeting, 'updated', $changedFields);
        }

        ActivityLogger::logChange(
            'UPDATE_MEETING',
            "Memperbarui agenda rapat: {$meeting->title}" . ($dispatchedRevision ? " (Antrean email revisi: {$recipientCount} peserta)" : ''),
            $oldValues,
            $newValues
        );

        $successMessage = "Agenda rapat '{$meeting->title}' berhasil diperbarui" .
            ($dispatchedRevision ? " dan email revisi sedang dikirim ke {$recipientCount} peserta." : '.');

        return redirect()->back()
            ->with('success', $successMessage);
    }

    /**
     * Save E-Notulen (discussion points & decisions).
     */
    public function updateMinutes(MeetingMinutesRequest $request, Meeting $meeting): RedirectResponse
    {
        if (! in_array(Auth::user()?->role, ['super_admin', 'manager_spi', 'auditor'])) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengisi atau memperbarui E-Notulen.');
        }

        if ($meeting->status !== 'Selesai') {
            abort(403, 'Akses Ditolak: Pengisian E-Notulen hanya diperbolehkan apabila status rapat telah Selesai.');
        }

        $trackedFields = [
            'sub_agenda',
            'minutes_attendees',
            'minutes_basis',
            'minutes_opening',
            'minutes_directions',
            'minutes_responses',
            'minutes_decisions',
            'discussion_points',
            'decisions',
            'status',
        ];
        $oldValues = $meeting->only($trackedFields);
        $data = $request->validated();

        // Sinkronisasi discussion_points dan decisions untuk kompatibilitas data lama
        if (isset($data['minutes_directions']) && empty($data['discussion_points'])) {
            $data['discussion_points'] = $data['minutes_directions'];
        }
        if (isset($data['minutes_decisions']) && empty($data['decisions'])) {
            $data['decisions'] = $data['minutes_decisions'];
        }

        $meeting->update($data);
        $newValues = $meeting->only($trackedFields);

        ActivityLogger::logChange(
            'UPDATE_NOTULEN',
            "Mencatat E-Notulen hasil rapat (6 Poin Eksekutif): {$meeting->title} (Status: {$data['status']})",
            $oldValues,
            $newValues
        );

        return redirect()->back()
            ->with('success', 'E-Notulen (6 Poin Eksekutif) dan keputusan rapat berhasil disimpan.');
    }

    /**
     * Direct status update (e.g. from Meeting Detail to mark as Selesai).
     */
    public function updateStatus(Request $request, Meeting $meeting): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user?->role, ['super_admin', 'manager_spi']) && ! $user?->is_pjs && ! $user?->hasPermission('meetings.manage')) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak memperbarui status rapat.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Terjadwal,Selesai,Dibatalkan'],
        ]);

        $oldStatus = $meeting->status;
        $meeting->update(['status' => $validated['status']]);

        ActivityLogger::logChange(
            'UPDATE_MEETING_STATUS',
            "Mengubah status rapat '{$meeting->title}' dari {$oldStatus} menjadi {$validated['status']}",
            ['status' => $oldStatus],
            ['status' => $validated['status']]
        );

        return redirect()->back()
            ->with('success', "Status rapat berhasil diperbarui menjadi '{$validated['status']}'.");
    }

    /**
     * Remove the specified meeting (Soft Delete).
     */
    public function destroy(Meeting $meeting): RedirectResponse
    {
        if (! in_array(Auth::user()?->role, ['super_admin', 'manager_spi'])) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak menghapus agenda rapat.');
        }

        $title = $meeting->title;
        $meeting->delete();

        ActivityLogger::log(
            'DELETE_MEETING',
            "Menghapus (soft delete) agenda rapat: {$title}"
        );

        return redirect()->route('meetings.index')
            ->with('success', "Agenda rapat '{$title}' berhasil dihapus.");
    }

    /**
     * Download meeting material or attendance sheet attachment.
     */
    public function downloadAttachment(Meeting $meeting): StreamedResponse
    {
        $user = Auth::user();

        if ($user->role === 'auditee') {
            if (! $this->isUserInvitedToMeeting($user, $meeting) && $user->id !== $meeting->created_by) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lampiran rapat ini.');
            }
        }

        if (! $meeting->attachment_path || ! Storage::disk('local')->exists($meeting->attachment_path)) {
            abort(404, 'Berkas lampiran rapat tidak ditemukan di server.');
        }

        ActivityLogger::log(
            'DOWNLOAD_MEETING_ATTACHMENT',
            "Mengunduh lampiran materi/notulen rapat: {$meeting->title}"
        );

        return Storage::disk('local')->download($meeting->attachment_path, basename($meeting->attachment_path));
    }

    /**
     * Export meeting minutes (E-Notulen) as an official PDF document.
     */
    public function exportPdf(Meeting $meeting): HttpResponse
    {
        $user = Auth::user();

        // Enforce Meeting Security (Auditee access check)
        if ($user->role === 'auditee') {
            if (! $this->isUserInvitedToMeeting($user, $meeting) && $user->id !== $meeting->created_by) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh PDF notulen rapat ini.');
            }
        }

        $meeting->load(['creator.department']);

        $bspLogoPath = public_path('images/Logo_BSP_TOk-removebg-preview.png');
        if (! file_exists($bspLogoPath)) {
            $bspLogoPath = public_path('images/logo.png');
        }
        $bspLogoBase64 = file_exists($bspLogoPath) ? base64_encode(file_get_contents($bspLogoPath)) : null;

        $skkLogoPath = public_path('images/skkmigas.png');
        $skkLogoBase64 = file_exists($skkLogoPath) ? base64_encode(file_get_contents($skkLogoPath)) : null;

        ActivityLogger::log(
            'EXPORT_MEETING_PDF',
            "Mengunduh risalah notulen PDF resmi: {$meeting->title}"
        );

        $rawTitle = trim($meeting->title ?: 'Notulen Rapat');
        // Bersihkan karakter yang tidak valid untuk nama file (Windows / Linux)
        $cleanTitle = trim(preg_replace('~[\\\\/:*?"<>|]~', ' ', $rawTitle));
        $cleanTitle = preg_replace('/\s+/', ' ', $cleanTitle);
        if (empty($cleanTitle)) {
            $cleanTitle = 'Notulen Rapat ' . $meeting->id;
        }
        $fileName = "{$cleanTitle}.pdf";

        $pdf = Pdf::loadView('pdf.notulen', [
            'meeting' => $meeting,
            'bspLogoBase64' => $bspLogoBase64,
            'skkLogoBase64' => $skkLogoBase64,
            'logoBase64' => $bspLogoBase64, // fallback if referenced
        ])->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
    }

    /**
     * Public RSVP response handler triggered from email invitation buttons.
     */
    public function respondRsvp(string $token, string $status): View
    {
        if (! in_array($status, ['attending', 'declined'], true)) {
            abort(404, 'Status konfirmasi kehadiran tidak valid.');
        }

        $attendance = MeetingAttendance::with(['meeting.creator'])
            ->where('token', $token)
            ->firstOrFail();

        $updatePayload = [
            'status' => $status,
            'responded_at' => now(),
        ];
        if ($status === 'attending') {
            $updatePayload['decline_reason'] = null;
        }
        $attendance->update($updatePayload);

        $meeting = $attendance->meeting;
        if ($meeting) {
            NotificationService::notifyMeetingRsvp($meeting, $attendance);

            $statusText = $status === 'attending' ? 'HADIR' : 'TIDAK HADIR';
            ActivityLogger::log(
                'MEETING_RSVP',
                "Konfirmasi RSVP ({$statusText}) oleh {$attendance->email} untuk rapat: {$meeting->title}"
            );
        }

        return view('meetings.rsvp_confirmation', [
            'attendance' => $attendance,
            'meeting' => $meeting,
        ]);
    }

    /**
     * Save decline reason submitted from the public email RSVP confirmation page.
     */
    public function saveRsvpReason(MeetingRsvpReasonRequest $request, string $token): RedirectResponse
    {
        $attendance = MeetingAttendance::with(['meeting.creator'])
            ->where('token', $token)
            ->firstOrFail();

        $reason = trim((string) $request->validated('decline_reason'));

        $attendance->update([
            'status' => 'declined',
            'decline_reason' => $reason,
            'responded_at' => now(),
        ]);

        $meeting = $attendance->meeting;
        if ($meeting) {
            NotificationService::notifyMeetingRsvp($meeting, $attendance);

            ActivityLogger::log(
                'MEETING_RSVP',
                "Keterangan ketidakhadiran RSVP oleh {$attendance->email} untuk rapat '{$meeting->title}': {$reason}"
            );
        }

        return redirect()
            ->route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'declined'])
            ->with('reason_saved', 'Keterangan alasan berhalangan hadir berhasil disimpan dan diteruskan ke Sekretariat.');
    }

    /**
     * In-app RSVP confirmation for logged-in invited participants.
     */
    public function respondRsvpInApp(MeetingRsvpRequest $request, Meeting $meeting): RedirectResponse
    {
        if ($meeting->status === 'Dibatalkan') {
            return redirect()->back()
                ->with('error', 'Konfirmasi kehadiran tidak dapat dilakukan karena agenda rapat telah dibatalkan.');
        }

        $user = Auth::user();
        $userEmails = $this->getUserMeetingEmails($user);

        $attendance = $meeting->attendances()
            ->whereIn('email', $userEmails)
            ->first();

        if (! $attendance) {
            abort(403, 'Akses Ditolak: Akun Anda tidak terdaftar dalam daftar undangan rapat ini.');
        }

        $status = $request->validated('status');
        $declineReason = $status === 'declined'
            ? (trim((string) ($request->validated('decline_reason') ?? '')) ?: null)
            : null;
        $oldValues = [
            'status' => $attendance->status,
            'decline_reason' => $attendance->decline_reason,
        ];

        $attendance->update([
            'status' => $status,
            'decline_reason' => $declineReason,
            'responded_at' => now(),
        ]);

        $meeting->loadMissing('creator');
        NotificationService::notifyMeetingRsvp($meeting, $attendance);

        $statusText = $status === 'attending' ? 'HADIR' : 'TIDAK HADIR';
        $reasonSuffix = $declineReason ? " (Alasan: {$declineReason})" : '';
        ActivityLogger::logChange(
            'MEETING_RSVP',
            "Konfirmasi RSVP dalam aplikasi ({$statusText}) oleh {$attendance->email} untuk rapat: {$meeting->title}{$reasonSuffix}",
            $oldValues,
            ['status' => $status, 'decline_reason' => $declineReason]
        );

        $friendlyStatus = $status === 'attending' ? 'Hadir' : 'Tidak Hadir';

        return redirect()->back()
            ->with('success', "Konfirmasi kehadiran Anda sebagai '{$friendlyStatus}' berhasil disimpan.");
    }

    /**
     * Collect normalized emails linked to a user (account email & employee master email).
     *
     * @return array<int, string>
     */
    private function getUserMeetingEmails(User $user): array
    {
        $user->loadMissing('employee');
        $emails = array_filter([
            strtolower(trim((string) $user->email)),
            strtolower(trim((string) ($user->employee?->email ?? ''))),
        ]);

        return array_values(array_unique($emails));
    }

    /**
     * Check whether a user is invited to a meeting by name, account email, or employee email.
     */
    private function isUserInvitedToMeeting(User $user, Meeting $meeting): bool
    {
        $userEmails = $this->getUserMeetingEmails($user);
        $invitees = is_array($meeting->invitees) ? $meeting->invitees : [];
        $normalizedInvitees = array_map(fn ($v) => strtolower(trim((string) $v)), $invitees);

        if (in_array(strtolower(trim((string) $user->name)), $normalizedInvitees, true)) {
            return true;
        }

        foreach ($userEmails as $email) {
            if (in_array($email, $normalizedInvitees, true)) {
                return true;
            }
        }

        if (! empty($userEmails) && $meeting->attendances()->whereIn('email', $userEmails)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Detect which meeting sections actually changed (normalizing date/time formats to avoid false positives).
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array<int, string>
     */
    private function detectMeetingChangedFields(array $old, array $new): array
    {
        $normText = static fn ($v): string => trim((string) ($v ?? ''));
        $normDate = static function ($v): string {
            if (empty($v)) {
                return '';
            }
            return substr(trim((string) $v), 0, 10);
        };
        $normTime = static function ($v): string {
            if (empty($v)) {
                return '';
            }
            return substr(trim((string) $v), 0, 5);
        };

        $changed = [];

        if ($normText($old['title'] ?? null) !== $normText($new['title'] ?? null)) {
            $changed[] = 'title';
        }
        if ($normText($old['meeting_type'] ?? null) !== $normText($new['meeting_type'] ?? null)) {
            $changed[] = 'meeting_type';
        }
        if ($normText($old['confidentiality'] ?? null) !== $normText($new['confidentiality'] ?? null)) {
            $changed[] = 'confidentiality';
        }
        if ($normText($old['status'] ?? null) !== $normText($new['status'] ?? null)) {
            $changed[] = 'status';
        }
        if (
            $normDate($old['meeting_date_start'] ?? null) !== $normDate($new['meeting_date_start'] ?? null) ||
            $normDate($old['meeting_date_end'] ?? null) !== $normDate($new['meeting_date_end'] ?? null)
        ) {
            $changed[] = 'date';
        }
        if (
            $normTime($old['start_time'] ?? null) !== $normTime($new['start_time'] ?? null) ||
            $normTime($old['end_time'] ?? null) !== $normTime($new['end_time'] ?? null)
        ) {
            $changed[] = 'time';
        }
        if (
            $normText($old['meeting_mode'] ?? null) !== $normText($new['meeting_mode'] ?? null) ||
            $normText($old['platform'] ?? null) !== $normText($new['platform'] ?? null)
        ) {
            $changed[] = 'mode';
        }
        if ($normText($old['location'] ?? null) !== $normText($new['location'] ?? null)) {
            $changed[] = 'location';
        }
        if (
            $normText($old['discussion_points'] ?? null) !== $normText($new['discussion_points'] ?? null) ||
            $normText($old['sub_agenda'] ?? null) !== $normText($new['sub_agenda'] ?? null)
        ) {
            $changed[] = 'discussion';
        }
        if ($normText($old['attachment_path'] ?? null) !== $normText($new['attachment_path'] ?? null)) {
            $changed[] = 'attachment';
        }

        return $changed;
    }

    /**
     * Sync meeting invitee emails into meeting_attendances with unique tokens.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, MeetingAttendance>
     */
    private function syncMeetingAttendances(Meeting $meeting)
    {
        $invitees = is_array($meeting->invitees) ? $meeting->invitees : [];
        $validEmails = [];
        foreach ($invitees as $raw) {
            $email = strtolower(trim((string) $raw));
            if (! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $validEmails[$email] = $email;
            }
        }

        $employeeNames = Employee::whereIn('email', array_values($validEmails))
            ->get(['email', 'name'])
            ->mapWithKeys(fn ($e) => [strtolower(trim($e->email)) => $e->name])
            ->all();

        $existing = $meeting->attendances()->get()->keyBy(fn ($a) => strtolower(trim($a->email)));

        // Hapus peserta yang sudah dicabut dari daftar undangan
        $emailsToKeep = array_keys($validEmails);
        if (empty($emailsToKeep)) {
            $meeting->attendances()->delete();
        } else {
            $meeting->attendances()
                ->whereNotIn('email', $emailsToKeep)
                ->delete();
        }

        foreach ($validEmails as $email) {
            if ($existing->has($email)) {
                $att = $existing->get($email);
                if (! $att->name && isset($employeeNames[$email])) {
                    $att->update(['name' => $employeeNames[$email]]);
                }
            } else {
                MeetingAttendance::create([
                    'meeting_id' => $meeting->id,
                    'email' => $email,
                    'name' => $employeeNames[$email] ?? null,
                    'status' => 'pending',
                    'token' => Str::random(40),
                ]);
            }
        }

        return $meeting->attendances()->orderBy('id')->get();
    }
}
