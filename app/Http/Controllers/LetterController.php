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
        if (! $user?->hasPermission('read_letters_internal')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Surat Internal.');
        }

        $direction = $request->input('direction');
        $search = $request->input('search');
        $confidentiality = $request->input('confidentiality');
        $letterTypeCode = $request->input('letter_type_code');
        $approvalStatus = $request->input('approval_status');
        $year = $request->input('year');

        $query = Letter::with(['creator', 'recipientDepartment', 'approver'])
            ->where('scope', 'internal');

        // RBAC Isolation: Department-scoped PIC can ONLY view approved letters (or incoming/cc letters) addressed to their department
        if ($user->isDepartmentScoped()) {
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
            $query->whereYear('letter_date', $year);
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
            ->whereNotNull('letter_date')
            ->when($user->isDepartmentScoped(), function ($q) use ($user) {
                if ($user->department_id) {
                    $q->where('recipient_department_id', $user->department_id)
                        ->where(function ($sub) {
                            $sub->whereIn('direction', ['incoming', 'cc'])
                                ->orWhere('approval_status', 'approved');
                        });
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->selectRaw('DISTINCT YEAR(letter_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->toArray();

        $applySuggestionScope = function ($q) use ($user) {
            if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
                if ($user->department_id) {
                    $q->where('recipient_department_id', $user->department_id)
                        ->where(function ($sub) {
                            $sub->whereIn('direction', ['incoming', 'cc'])
                                ->orWhere('approval_status', 'approved');
                        });
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        };

        $senderSuggestions = Letter::where('scope', 'internal')
            ->tap($applySuggestionScope)
            ->whereNotNull('sender')
            ->where('sender', '!=', '')
            ->pluck('sender')
            ->concat([
                'Komisaris PT Bumi Siak Pusako',
                'Komite Audit Komisaris PT BSP',
                'Sekretariat Komisaris PT BSP',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $recipientSuggestions = Letter::where('scope', 'internal')
            ->tap($applySuggestionScope)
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
        if (! $user?->hasPermission('read_letters_external')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Surat Eksternal.');
        }

        $direction = $request->input('direction');
        $search = $request->input('search');
        $followupStatus = $request->input('followup_status');
        $confidentiality = $request->input('confidentiality');
        $approvalStatus = $request->input('approval_status');
        $year = $request->input('year');

        $query = Letter::with(['creator', 'recipientDepartment', 'approver'])
            ->where('scope', 'external');

        // RBAC Isolation: Department-scoped PIC can ONLY view approved letters (or incoming/cc letters) addressed to their department
        if ($user->isDepartmentScoped()) {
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
            $query->whereYear('letter_date', $year);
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
            ->whereNotNull('letter_date')
            ->when($user->isDepartmentScoped(), function ($q) use ($user) {
                if ($user->department_id) {
                    $q->where('recipient_department_id', $user->department_id)
                        ->where(function ($sub) {
                            $sub->whereIn('direction', ['incoming', 'cc'])
                                ->orWhere('approval_status', 'approved');
                        });
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->selectRaw('DISTINCT YEAR(letter_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->toArray();

        $applyExternalSuggestionScope = function ($q) use ($user) {
            if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
                if ($user->department_id) {
                    $q->where('recipient_department_id', $user->department_id)
                        ->where(function ($sub) {
                            $sub->whereIn('direction', ['incoming', 'cc'])
                                ->orWhere('approval_status', 'approved');
                        });
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        };

        $senderSuggestions = Letter::where('scope', 'external')
            ->tap($applyExternalSuggestionScope)
            ->whereNotNull('sender')
            ->where('sender', '!=', '')
            ->pluck('sender')
            ->concat([
                'SKK Migas Perwakilan Sumbagut',
                'Dinas Lingkungan Hidup Kabupaten Siak',
                'Badan Pengawasan Keuangan dan Pembangunan (BPKP)',
                'KAP Tanudiredja, Wibisana, Rintis & Rekan (PwC)',
                'Kementerian ESDM Republik Indonesia',
                'Komisaris PT Bumi Siak Pusako',
            ])
            ->unique()
            ->filter()
            ->values()
            ->all();

        $recipientSuggestions = Letter::where('scope', 'external')
            ->tap($applyExternalSuggestionScope)
            ->whereNotNull('recipient')
            ->where('recipient', '!=', '')
            ->pluck('recipient')
            ->concat([
                'Komisaris PT Bumi Siak Pusako',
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
        $user = Auth::user();
        $canGenerate = $user && (
            $user->hasPermission('create_letters_internal')
            || $user->hasPermission('create_letters_external')
            || $user->hasPermission('update_letters_internal')
            || $user->hasPermission('update_letters_external')
        );

        if (! $canGenerate) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk membuat nomor surat otomatis.');
        }

        $validated = $request->validate([
            'letter_type_code' => ['nullable', 'string', 'max:20'],
            'letter_date' => ['nullable', 'date'],
        ]);

        $typeCode = (string) ($validated['letter_type_code'] ?? 'ST');
        $dateStr = $validated['letter_date'] ?? null;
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
        $requiredPerm = $request->input('scope') === 'external'
            ? 'create_letters_external'
            : 'create_letters_internal';

        if (! $user?->hasPermission($requiredPerm)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mencatat surat pada modul ini.');
        }

        $data = $request->validated();

        // Isolasi departemen untuk peran department_only agar tidak bisa mencatat surat untuk departemen lain
        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $user->department_id) {
                abort(403, 'Akses Ditolak: Akun Anda belum memiliki unit kerja/departemen yang ditetapkan.');
            }
            if (! empty($data['recipient_department_id']) && (int) $data['recipient_department_id'] !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak mencatat surat untuk departemen Anda sendiri.');
            }
            $data['recipient_department_id'] = $user->department_id;
        }

        // Outgoing letters by users without approve_letter require Pimpinan Komisaris / Super Admin approval
        if ($data['direction'] === 'outgoing' && ! $user->hasPermission('approve_letter')) {
            $data['approval_status'] = 'pending_approval';
            if (empty($data['letter_number'])) {
                $data['letter_number'] = 'DRAFT-' . strtoupper(Str::random(8));
            }
        } else {
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
            if ($data['direction'] === 'outgoing' && empty($data['letter_number'])) {
                $data['letter_number'] = DocumentNumberService::generateLetterNumber(
                    (string) ($data['letter_type_code'] ?? 'UM'),
                    Carbon::parse($data['letter_date'])
                );
            }
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $safeNumber = Str::slug($data['letter_number']) ?: 'draft-' . time();
            $extension = $file->getClientOriginalExtension();
            $uniqueSuffix = time() . '_' . Str::lower(Str::random(4));
            $fileName = "surat_{$safeNumber}_{$uniqueSuffix}." . $extension;

            $path = $file->storeAs('private/letters', $fileName, 'local');
            $data['file_path'] = $path;
        }

        $data['created_by'] = $user->id;

        $letter = Letter::create($data);

        if ($letter->approval_status === 'pending_approval') {
            NotificationService::notifyPendingLetterApproval($letter);
        }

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
        $oldScopePerm = $letter->scope === 'external'
            ? 'update_letters_external'
            : 'update_letters_internal';
        $newScope = $request->input('scope', $letter->scope);
        $newScopePerm = $newScope === 'external'
            ? 'update_letters_external'
            : 'update_letters_internal';

        // RBAC: Permission-driven; department-scoped PIC with default update_letters_external only updates follow-up unless granted create_letters_external
        $auditeeExternalMetaBlocked = ($letter->scope === 'external' || $newScope === 'external')
            && $user->isDepartmentScoped()
            && ! $user->hasPermission('create_letters_external');

        if (! $user?->hasPermission($oldScopePerm) || ! $user?->hasPermission($newScopePerm) || $auditeeExternalMetaBlocked) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui surat.');
        }

        // Isolasi departemen untuk peran department_only agar tidak bisa memodifikasi surat unit lain (anti-IDOR)
        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $letter->recipient_department_id || (int) $letter->recipient_department_id !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak memperbarui surat milik departemen Anda.');
            }
            $requestedDeptId = $request->input('recipient_department_id');
            if ($requestedDeptId !== null && (int) $requestedDeptId !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda tidak berhak memindahkan surat ke departemen lain.');
            }
        }

        // Penguncian surat keluar yang telah disahkan (Approved)
        if ($letter->direction === 'outgoing' && $letter->approval_status === 'approved' && $user->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Surat keluar yang telah disahkan telah terkunci dan tidak dapat diubah.');
        }

        $data = $request->validated();

        // Isolasi departemen untuk peran department_only agar tidak bisa mencatat surat untuk departemen lain
        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $user->department_id) {
                abort(403, 'Akses Ditolak: Akun Anda belum memiliki unit kerja/departemen yang ditetapkan.');
            }
            if (! empty($data['recipient_department_id']) && (int) $data['recipient_department_id'] !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak mencatat surat untuk departemen Anda sendiri.');
            }
            $data['recipient_department_id'] = $user->department_id;
        }
        if (empty($data['letter_number'])) {
            $data['letter_number'] = $letter->letter_number;
        }

        // Cegah bypass approval saat surat masuk/tembusan diubah menjadi surat keluar oleh non-approver
        $switchedToOutgoing = $letter->direction !== 'outgoing' && ($data['direction'] ?? $letter->direction) === 'outgoing';
        $needsNewApproval = false;
        if ($switchedToOutgoing && ! $user->hasPermission('approve_letter') && $user->role !== 'super_admin') {
            $data['approval_status'] = 'pending_approval';
            $data['approved_by'] = null;
            $data['approval_notes'] = null;
            $currentNum = trim((string) ($data['letter_number'] ?? ''));
            if ($currentNum === '' || ! preg_match('/^(DRAFT|KONSEP)/i', $currentNum)) {
                $typeCode = strtoupper((string) ($data['letter_type_code'] ?? $letter->letter_type_code ?? 'UM'));
                $data['letter_number'] = 'DRAFT-' . $typeCode . '-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));
            }
            $needsNewApproval = true;
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $safeNumber = Str::slug($data['letter_number']) ?: 'revisi-' . time();
            $extension = $file->getClientOriginalExtension();
            $uniqueSuffix = time() . '_' . Str::lower(Str::random(4));
            $fileName = "surat_{$safeNumber}_{$uniqueSuffix}." . $extension;

            $path = $file->storeAs('private/letters', $fileName, 'local');
            $data['file_path'] = $path;
        }

        // Jika surat keluar yang sebelumnya ditolak (rejected) diperbarui oleh Auditor/Admin,
        // kembalikan statusnya ke 'pending_approval' agar Pimpinan dapat memeriksa dan menyetujui kembali.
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

        if ($needsNewApproval) {
            NotificationService::notifyPendingLetterApproval($letter->fresh());
        } elseif ($wasRejected) {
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
            ? "Surat {$letter->letter_number} berhasil diperbarui dan diajukan ulang untuk persetujuan Pimpinan."
            : "Surat {$letter->letter_number} berhasil diperbarui.";

        return redirect()->back()
            ->with('success', $successMsg);
    }

    /**
     * Approve or reject an outgoing letter (Pimpinan Komisaris or Super Admin).
     */
    public function approve(LetterApprovalRequest $request, Letter $letter): RedirectResponse
    {
        $user = Auth::user();

        if (! $user?->hasPermission('approve_letter')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memberikan persetujuan surat keluar.');
        }

        if ($letter->direction !== 'outgoing') {
            abort(403, 'Akses Ditolak: Persetujuan hanya berlaku untuk surat keluar.');
        }

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $letter->recipient_department_id || (int) $letter->recipient_department_id !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak menyetujui surat keluar milik departemen Anda.');
            }
        }

        if ($letter->direction === 'outgoing' && $letter->approval_status === 'approved' && $user->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Surat keluar ini telah disahkan dan status persetujuannya telah terkunci.');
        }

        $updatePayload = [
            'approval_status' => $request->approval_status,
            'approved_by' => $user->id,
            'approval_notes' => $request->approval_notes,
        ];

        // Auto-numbering resmi ketika surat keluar disetujui (approved) dan nomor masih kosong / berupa konsep draft
        if ($request->approval_status === 'approved' && $letter->direction === 'outgoing') {
            $currentNum = trim((string) $letter->letter_number);
            if ($currentNum === '' || preg_match('/^(DRAFT|KONSEP)/i', $currentNum) || ! preg_match('~^\d{3}/(KOM-BSP|LHA-KOM|DK-BSP|LHA-DK|SPI|LHA-SPI)/~', $currentNum)) {
                $updatePayload['letter_number'] = DocumentNumberService::generateLetterNumber(
                    (string) ($letter->letter_type_code ?: 'UM'),
                    $letter->letter_date ? Carbon::parse($letter->letter_date) : Carbon::now()
                );
            }
        }

        $letter->update($updatePayload);

        // Hapus notifikasi antrean approval surat ini pada SELURUH akun approver agar tidak basi
        \Illuminate\Support\Facades\DB::table('notifications')
            ->where('data', 'like', '%"reference_id":"' . $letter->id . '"%')
            ->where('data', 'like', '%"reference_type":"letter_approval"%')
            ->delete();

        // Kirim notifikasi hasil persetujuan / revisi ke Staf Sekretariat & Auditee tujuan
        NotificationService::notifyApprovalDecision($letter->fresh());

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

        if (! $user?->hasPermission('update_letters_external')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui tindak lanjut surat eksternal.');
        }

        if ($letter->scope !== 'external') {
            abort(403, 'Akses Ditolak: Pembaruan tindak lanjut hanya berlaku untuk surat eksternal.');
        }

        if ($letter->approval_status !== 'approved') {
            abort(403, 'Akses Ditolak: Surat belum disahkan sehingga belum dapat ditindaklanjuti.');
        }

        // Department-scoped PIC can ONLY update followup if letter is directed to their department
        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $letter->recipient_department_id || (int) $letter->recipient_department_id !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak memperbarui tindak lanjut surat yang ditujukan ke unit kerja Anda.');
            }
        }

        $data = $request->validated();

        // Isolasi departemen untuk peran department_only agar tidak bisa mencatat surat untuk departemen lain
        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $user->department_id) {
                abort(403, 'Akses Ditolak: Akun Anda belum memiliki unit kerja/departemen yang ditetapkan.');
            }
            if (! empty($data['recipient_department_id']) && (int) $data['recipient_department_id'] !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak mencatat surat untuk departemen Anda sendiri.');
            }
            $data['recipient_department_id'] = $user->department_id;
        }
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
        $requiredPerm = $letter->scope === 'external'
            ? 'delete_letters_external'
            : 'delete_letters_internal';

        if (! $user?->hasPermission($requiredPerm)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menghapus surat.');
        }

        if ($user->isDepartmentScoped() && ! $user->is_pjs_active) {
            if (! $letter->recipient_department_id || (int) $letter->recipient_department_id !== (int) $user->department_id) {
                abort(403, 'Akses Ditolak: Anda hanya berhak menghapus surat milik departemen Anda.');
            }
        }

        if ($letter->direction === 'outgoing' && $letter->approval_status === 'approved' && $user->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Surat keluar yang telah disahkan telah terkunci dan tidak dapat dihapus.');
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
        $readPerm = $letter->scope === 'external'
            ? 'read_letters_external'
            : 'read_letters_internal';

        if (! $user?->hasPermission($readPerm)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lampiran surat ini.');
        }

        // Isolasi Departemen & Status Pengesahan ketat untuk PIC Departemen (mencegah IDOR semua klasifikasi)
        if ($user->isDepartmentScoped()) {
            $isOwnDepartment = $letter->recipient_department_id !== null
                && $user->department_id !== null
                && (int) $user->department_id === (int) $letter->recipient_department_id;
            $isVisibleStatus = in_array($letter->direction, ['incoming', 'cc'], true)
                || $letter->approval_status === 'approved';

            if (! $isOwnDepartment || ! $isVisibleStatus) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh lampiran surat ini.');
            }
        } elseif (in_array($letter->confidentiality, ['Rahasia', 'Sangat Rahasia'], true)) {
            $hasSpecialRole = ! $user->isDepartmentScoped() || (bool) $user->is_pjs_active;
            $isCreator = $user->id === $letter->created_by;

            if (! $hasSpecialRole && ! $isCreator) {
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
