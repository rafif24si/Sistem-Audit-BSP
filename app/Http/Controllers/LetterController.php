<?php

namespace App\Http\Controllers;

use App\Http\Requests\LetterApprovalRequest;
use App\Http\Requests\LetterRequest;
use App\Http\Requests\UpdateFollowUpRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Letter;
use App\Services\ActivityLogger;
use App\Services\DocumentNumberService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterController extends Controller
{
    /**
     * Display Internal Letters page.
     */
    public function internal(Request $request): Response
    {
        $user = Auth::user();
        $direction = $request->input('direction');
        $search = $request->input('search');
        $confidentiality = $request->input('confidentiality');
        $letterTypeCode = $request->input('letter_type_code');
        $approvalStatus = $request->input('approval_status');
        $year = $request->input('year');

        $query = Letter::with(['creator', 'recipientDepartment', 'approver'])
            ->where('scope', 'internal');

        // RBAC Isolation: Auditee can ONLY view approved letters (or incoming/cc letters) addressed to their department
        if ($user->role === 'auditee') {
            if ($user->department_id) {
                $query->where('recipient_department_id', $user->department_id)
                    ->where(function ($q) {
                        $q->whereIn('direction', ['incoming', 'cc'])
                          ->orWhere('approval_status', 'approved');
                    });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($year) {
            $query->where(function ($q) use ($year) {
                $q->where('letter_number', 'like', "%/{$year}")
                  ->orWhereRaw("SUBSTRING_INDEX(TRIM(letter_number), '/', -1) = ?", [$year])
                  ->orWhere(function ($sub) use ($year) {
                      $sub->where('letter_number', 'not like', '%/%')
                          ->whereYear('letter_date', $year);
                  });
            });
        }

        if ($direction) {
            $query->where('direction', $direction);
        }

        if ($approvalStatus) {
            $query->where('approval_status', $approvalStatus);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('letter_number', 'like', "%{$search}%")
                    ->orWhere('sender', 'like', "%{$search}%")
                    ->orWhere('recipient', 'like', "%{$search}%");
            });
        }

        if ($confidentiality) {
            $query->where('confidentiality', $confidentiality);
        }

        if ($letterTypeCode) {
            $query->where('letter_type_code', $letterTypeCode);
        }

        $letters = $query->orderByDesc('letter_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);

        $availableYears = Letter::where('scope', 'internal')
            ->when($user->role === 'auditee', function ($q) use ($user) {
                $user->department_id ? $q->where('recipient_department_id', $user->department_id) : $q->whereRaw('1 = 0');
            })
            ->get(['letter_number', 'letter_date'])
            ->map(function ($letter) {
                if (preg_match('~/(\d{4})\s*$~', trim($letter->letter_number ?? ''), $m)) {
                    return (int) $m[1];
                }
                if ($letter->letter_date) {
                    return (int) Carbon::parse($letter->letter_date)->year;
                }
                return null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();

        $senderSuggestions = Letter::where('scope', 'internal')
            ->whereNotNull('sender')
            ->where('sender', '!=', '')
            ->pluck('sender')
            ->concat([
                'Satuan Pengawasan Intern (SPI) PT BSP',
                'Kepala Satuan Pengawasan Intern',
                'Auditor SPI PT BSP',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $recipientSuggestions = Letter::where('scope', 'internal')
            ->whereNotNull('recipient')
            ->where('recipient', '!=', '')
            ->pluck('recipient')
            ->concat([
                'Direksi PT Bumi Siak Pusako',
                'General Manager PT BSP',
                'Kepala Departemen QHSE PT BSP',
                'Kepala Departemen Finance & Accounting',
                'Kepala Departemen Operations WK CPP',
                'Kepala Departemen Human Capital Management',
                'Kepala Departemen Legal & Relations',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $employees = Employee::orderBy('name')->get(['id', 'name', 'position', 'department_id']);

        return Inertia::render('Letters/Internal', [
            'letters' => $letters,
            'departments' => $departments,
            'employees' => $employees,
            'senderSuggestions' => $senderSuggestions,
            'recipientSuggestions' => $recipientSuggestions,
            'availableYears' => $availableYears,
            'filters' => [
                'direction' => $direction,
                'search' => $search,
                'confidentiality' => $confidentiality,
                'letter_type_code' => $letterTypeCode,
                'approval_status' => $approvalStatus,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Display External Letters page.
     */
    public function external(Request $request): Response
    {
        $user = Auth::user();
        $direction = $request->input('direction');
        $search = $request->input('search');
        $followupStatus = $request->input('followup_status');
        $confidentiality = $request->input('confidentiality');
        $approvalStatus = $request->input('approval_status');
        $year = $request->input('year');

        $query = Letter::with(['creator', 'recipientDepartment', 'approver'])
            ->where('scope', 'external');

        // RBAC Isolation: Auditee can ONLY view approved letters (or incoming/cc letters) addressed to their department
        if ($user->role === 'auditee') {
            if ($user->department_id) {
                $query->where('recipient_department_id', $user->department_id)
                    ->where(function ($q) {
                        $q->whereIn('direction', ['incoming', 'cc'])
                          ->orWhere('approval_status', 'approved');
                    });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($year) {
            $query->where(function ($q) use ($year) {
                $q->where('letter_number', 'like', "%/{$year}")
                  ->orWhereRaw("SUBSTRING_INDEX(TRIM(letter_number), '/', -1) = ?", [$year])
                  ->orWhere(function ($sub) use ($year) {
                      $sub->where('letter_number', 'not like', '%/%')
                          ->whereYear('letter_date', $year);
                  });
            });
        }

        if ($direction) {
            $query->where('direction', $direction);
        }

        if ($approvalStatus) {
            $query->where('approval_status', $approvalStatus);
        }

        if ($followupStatus) {
            $query->where('followup_status', $followupStatus);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('letter_number', 'like', "%{$search}%")
                    ->orWhere('sender', 'like', "%{$search}%")
                    ->orWhere('recipient', 'like', "%{$search}%");
            });
        }

        if ($confidentiality) {
            $query->where('confidentiality', $confidentiality);
        }

        $letters = $query->orderByDesc('letter_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);

        $availableYears = Letter::where('scope', 'external')
            ->when($user->role === 'auditee', function ($q) use ($user) {
                $user->department_id ? $q->where('recipient_department_id', $user->department_id) : $q->whereRaw('1 = 0');
            })
            ->get(['letter_number', 'letter_date'])
            ->map(function ($letter) {
                if (preg_match('~/(\d{4})\s*$~', trim($letter->letter_number ?? ''), $m)) {
                    return (int) $m[1];
                }
                if ($letter->letter_date) {
                    return (int) Carbon::parse($letter->letter_date)->year;
                }
                return null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();

        $senderSuggestions = Letter::where('scope', 'external')
            ->whereNotNull('sender')
            ->where('sender', '!=', '')
            ->pluck('sender')
            ->concat([
                'SKK Migas Perwakilan Sumbagut',
                'Dinas Lingkungan Hidup Kabupaten Siak',
                'Badan Pengawasan Keuangan dan Pembangunan (BPKP)',
                'KAP Tanudiredja, Wibisana, Rintis & Rekan (PwC)',
                'Kementerian ESDM Republik Indonesia',
                'Satuan Pengawasan Intern (SPI) PT BSP',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $recipientSuggestions = Letter::where('scope', 'external')
            ->whereNotNull('recipient')
            ->where('recipient', '!=', '')
            ->pluck('recipient')
            ->concat([
                'Kepala SPI PT Bumi Siak Pusako',
                'General Manager PT BSP',
                'Kepala Departemen QHSE PT BSP',
                'Kepala Perwakilan SKK Migas Sumbagut',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $employees = Employee::orderBy('name')->get(['id', 'name', 'position', 'department_id']);

        return Inertia::render('Letters/External', [
            'letters' => $letters,
            'departments' => $departments,
            'employees' => $employees,
            'senderSuggestions' => $senderSuggestions,
            'recipientSuggestions' => $recipientSuggestions,
            'availableYears' => $availableYears,
            'filters' => [
                'direction' => $direction,
                'search' => $search,
                'followup_status' => $followupStatus,
                'confidentiality' => $confidentiality,
                'approval_status' => $approvalStatus,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Generate automatic letter number for outgoing letters.
     */
    public function generateNumber(Request $request): JsonResponse
    {
        $typeCode = (string) $request->input('letter_type_code', 'ST');
        $dateStr = $request->input('letter_date');
        $date = $dateStr ? Carbon::parse($dateStr) : Carbon::now();

        $number = DocumentNumberService::generateLetterNumber($typeCode, $date);

        return response()->json(['letter_number' => $number]);
    }

    /**
     * Store a newly created letter.
     */
    public function store(LetterRequest $request): RedirectResponse
    {
        $user = Auth::user();

        // RBAC: Only Super Admin and Auditor can store letters
        if (! in_array($user->role, ['super_admin', 'auditor'])) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mencatat surat.');
        }

        $data = $request->validated();

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $safeNumber = Str::slug($data['letter_number']);
            $extension = $file->getClientOriginalExtension();
            $fileName = "surat_{$safeNumber}." . $extension;

            $path = $file->storeAs('private/letters', $fileName, 'local');
            $data['file_path'] = $path;
        }

        $data['created_by'] = $user->id;

        // Approval status logic:
        // Outgoing letters by Auditor require Manager SPI / Super Admin approval
        if ($data['direction'] === 'outgoing' && $user->role === 'auditor') {
            $data['approval_status'] = 'pending_approval';
        } else {
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
        }

        $letter = Letter::create($data);

        ActivityLogger::log(
            'CREATE_LETTER',
            "Mencatat surat {$letter->scope} ({$letter->direction}): {$letter->letter_number} - {$letter->subject} [Status: {$letter->approval_status}]"
        );

        $redirectRoute = $letter->scope === 'external' ? 'letters.external' : 'letters.internal';
        return redirect()->route($redirectRoute)
            ->with('success', "Surat {$letter->letter_number} berhasil disimpan.");
    }

    /**
     * Update the specified letter.
     */
    public function update(LetterRequest $request, Letter $letter): RedirectResponse
    {
        $user = Auth::user();

        // RBAC: Only Super Admin and Auditor can edit letters
        if (! in_array($user->role, ['super_admin', 'auditor'])) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui surat.');
        }

        $data = $request->validated();

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $safeNumber = Str::slug($data['letter_number']);
            $extension = $file->getClientOriginalExtension();
            $fileName = "surat_{$safeNumber}." . $extension;

            $path = $file->storeAs('private/letters', $fileName, 'local');
            $data['file_path'] = $path;
        }

        // Jika surat keluar yang sebelumnya ditolak (rejected) diperbarui oleh Auditor/Admin,
        // kembalikan statusnya ke 'pending_approval' agar Manager SPI dapat memeriksa dan menyetujui kembali.
        $wasRejected = ($letter->direction === 'outgoing' && $letter->approval_status === 'rejected');
        if ($wasRejected) {
            $data['approval_status'] = 'pending_approval';
        }

        $fieldsToTrack = [
            'letter_number', 'subject', 'direction', 'scope', 'letter_date',
            'sender', 'recipient', 'recipient_department_id', 'confidentiality',
            'followup_status', 'followup_due_date', 'followup_notes',
            'approval_status',
        ];
        $oldValues = $letter->only($fieldsToTrack);

        $letter->update($data);
        $newValues = $letter->only($fieldsToTrack);

        if ($wasRejected) {
            NotificationService::notifyResubmittedLetter($letter);
        }

        ActivityLogger::log(
            'UPDATE_LETTER',
            $wasRejected
                ? "Memperbarui dan mengajukan ulang persetujuan surat: {$letter->letter_number}"
                : "Memperbarui data surat: {$letter->letter_number}",
            null,
            $oldValues,
            $newValues
        );

        $successMsg = $wasRejected
            ? "Surat {$letter->letter_number} berhasil diperbarui dan diajukan ulang untuk persetujuan Manager SPI."
            : "Surat {$letter->letter_number} berhasil diperbarui.";

        return redirect()->back()
            ->with('success', $successMsg);
    }

    /**
     * Approve or reject an outgoing letter (Manager SPI or Super Admin).
     */
    public function approve(LetterApprovalRequest $request, Letter $letter): RedirectResponse
    {
        $user = Auth::user();

        if (! in_array($user->role, ['super_admin', 'manager_spi']) && ! $user->is_pjs && ! $user->hasPermission('letters.approve')) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak memberikan persetujuan surat keluar.');
        }

        $letter->update([
            'approval_status' => $request->approval_status,
            'approved_by' => $user->id,
            'approval_notes' => $request->approval_notes,
        ]);

        // Hapus notifikasi antrean approval pada Manager yang telah merespon
        $user->notifications()
            ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
            ->where('data', 'like', '%"reference_type":"letter_approval"%')
            ->delete();

        // Kirim notifikasi hasil persetujuan / revisi ke Auditor pembuat surat
        NotificationService::notifyApprovalDecision($letter);

        ActivityLogger::log(
            'APPROVE_LETTER',
            "Menetapkan status persetujuan '{$request->approval_status}' pada surat {$letter->letter_number}"
        );

        return redirect()->back()
            ->with('success', "Status persetujuan surat {$letter->letter_number} berhasil diperbarui.");
    }

    /**
     * Update Follow-up status for external letter.
     */
    public function updateFollowUp(UpdateFollowUpRequest $request, Letter $letter): RedirectResponse
    {
        $user = Auth::user();

        // Auditee can ONLY update followup if letter is directed to their department
        if ($user->role === 'auditee') {
            if (! $letter->recipient_department_id || $letter->recipient_department_id !== $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak memperbarui tindak lanjut surat yang ditujukan ke unit kerja Anda.');
            }
        } elseif (! in_array($user->role, ['super_admin', 'manager_spi', 'auditor'])) {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $letter->update($data);

        ActivityLogger::log(
            'UPDATE_LETTER_FOLLOWUP',
            "Memperbarui status tindak lanjut surat eksternal {$letter->letter_number} menjadi {$data['followup_status']}"
        );

        return redirect()->back()
            ->with('success', "Status tindak lanjut surat {$letter->letter_number} berhasil diperbarui.");
    }

    /**
     * Remove the specified letter (Soft Delete).
     */
    public function destroy(Letter $letter): RedirectResponse
    {
        $user = Auth::user();

        // RBAC: Only Super Admin and Auditor can delete letters
        if (! in_array($user->role, ['super_admin', 'auditor'])) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menghapus surat.');
        }

        $num = $letter->letter_number;
        $letter->delete();

        ActivityLogger::log(
            'DELETE_LETTER',
            "Menghapus (soft delete) surat: {$num}"
        );

        return redirect()->back()
            ->with('success', "Surat {$num} berhasil dihapus.");
    }

    /**
     * Download letter attachment.
     */
    public function download(Letter $letter): StreamedResponse
    {
        $user = Auth::user();

        if (in_array($letter->confidentiality, ['Rahasia', 'Sangat Rahasia'])) {
            $hasSpecialRole = in_array($user->role, ['super_admin', 'manager_spi', 'auditor']);
            $isCreator = $user->id === $letter->created_by;
            $isRecipientDept = $letter->recipient_department_id && $user->department_id === $letter->recipient_department_id;

            if (! $hasSpecialRole && ! $isCreator && ! $isRecipientDept) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lampiran surat rahasia ini.');
            }
        }

        if (! $letter->file_path || ! Storage::disk('local')->exists($letter->file_path)) {
            abort(404, 'Lampiran surat tidak ditemukan di server.');
        }

        ActivityLogger::log(
            'DOWNLOAD_LETTER_ATTACHMENT',
            "Mengunduh lampiran file surat: {$letter->letter_number}"
        );

        return Storage::disk('local')->download($letter->file_path, basename($letter->file_path));
    }
}
