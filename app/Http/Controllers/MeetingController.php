<?php

namespace App\Http\Controllers;

use App\Http\Requests\MeetingMinutesRequest;
use App\Http\Requests\MeetingRequest;
use App\Mail\MeetingInvitationMail;
use App\Mail\MeetingUpdatedMail;
use App\Models\Employee;
use App\Models\Meeting;
use App\Models\MeetingPlatform;
use App\Models\MeetingRoom;
use App\Models\MeetingType;
use App\Models\User;
use App\Services\ActivityLogger;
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

        $query = Meeting::with('creator');

        if ($year) {
            $query->whereYear('meeting_date_start', $year);
        }

        // Access filter: Auditee can only view meetings they are invited to or created
        if ($user->role === 'auditee') {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereJsonContains('invitees', $user->name)
                    ->orWhereJsonContains('invitees', $user->email);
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
            $invitees = is_array($meeting->invitees) ? $meeting->invitees : [];
            $isInvited = in_array($user->name, $invitees) || in_array($user->email, $invitees);
            $isCreator = $user->id === $meeting->created_by;

            if (! $isInvited && ! $isCreator) {
                abort(403, 'Akses Ditolak: Anda tidak terdaftar sebagai peserta dalam agenda rapat terbatas ini.');
            }
        }

        $meeting->load('creator');

        return Inertia::render('Meetings/Show', [
            'meeting' => $meeting,
            'canEditNotulen' => in_array($user->role, ['super_admin', 'manager_spi', 'auditor']) && $meeting->status === 'Selesai',
            'canChangeStatus' => in_array($user->role, ['super_admin', 'manager_spi']),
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

        // Distribusi email undangan otomatis ke setiap peserta rapat
        $inviteeEmails = is_array($meeting->invitees) ? $meeting->invitees : [];
        $sentCount = 0;

        foreach ($inviteeEmails as $email) {
            $email = trim((string) $email);
            if (! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                try {
                    Mail::to($email)->send(new MeetingInvitationMail($meeting));
                    $sentCount++;
                } catch (\Throwable $e) {
                    Log::warning("Gagal mengirim notifikasi email undangan rapat #{$meeting->id} ke {$email}: " . $e->getMessage());
                }
            }
        }

        $dateInfo = $meeting->meeting_date_start . ($meeting->meeting_date_end ? " s/d {$meeting->meeting_date_end}" : '');
        ActivityLogger::log(
            'CREATE_MEETING',
            "Menjadwalkan rapat: {$meeting->title} ({$meeting->meeting_type}) pada {$dateInfo} (Email terkirim: {$sentCount})"
        );

        return redirect()->route('meetings.index')
            ->with('success', "Jadwal rapat '{$meeting->title}' berhasil diterbitkan dan notifikasi email telah dikirim.");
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
            'title', 'meeting_type', 'meeting_mode', 'platform',
            'meeting_date_start', 'meeting_date_end', 'start_time', 'end_time',
            'location', 'confidentiality', 'status',
        ]);

        $meeting->update($data);

        $newValues = $meeting->only([
            'title', 'meeting_type', 'meeting_mode', 'platform',
            'meeting_date_start', 'meeting_date_end', 'start_time', 'end_time',
            'location', 'confidentiality', 'status',
        ]);

        // Kirim ulang notifikasi email revisi jika opsi dicentang
        $sentCount = 0;
        if ($isResendEmail) {
            $inviteeEmails = is_array($meeting->invitees) ? $meeting->invitees : [];
            foreach ($inviteeEmails as $email) {
                $email = trim((string) $email);
                if (! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        Mail::to($email)->send(new MeetingUpdatedMail($meeting));
                        $sentCount++;
                    } catch (\Throwable $e) {
                        Log::warning("Gagal mengirim email revisi jadwal rapat #{$meeting->id} ke {$email}: " . $e->getMessage());
                    }
                }
            }
        }

        ActivityLogger::logChange(
            'UPDATE_MEETING',
            "Memperbarui agenda rapat: {$meeting->title}" . ($sentCount > 0 ? " (Email revisi terkirim: {$sentCount})" : ''),
            $oldValues,
            $newValues
        );

        $successMessage = "Agenda rapat '{$meeting->title}' berhasil diperbarui" .
            ($sentCount > 0 ? " dan email pemberitahuan revisi telah dikirim ke {$sentCount} peserta." : ".");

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
            $invitees = is_array($meeting->invitees) ? $meeting->invitees : [];
            $isInvited = in_array($user->name, $invitees) || in_array($user->email, $invitees);

            if (! $isInvited && $user->id !== $meeting->created_by) {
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
            $invitees = is_array($meeting->invitees) ? $meeting->invitees : [];
            $isInvited = in_array($user->name, $invitees) || in_array($user->email, $invitees);

            if (! $isInvited && $user->id !== $meeting->created_by) {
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
}
