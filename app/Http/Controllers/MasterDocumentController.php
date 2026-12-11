<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDocumentRequest;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\MasterDocument;
use App\Services\ActivityLogger;
use App\Services\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDocumentController extends Controller
{
    /**
     * Display a listing of master documents.
     */
    public function index(Request $request): Response
    {
        if (! Auth::user()?->hasPermission('read_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Dokumen Master SOP.');
        }

        MasterDocument::syncRetentionStatuses();

        $tab = $request->input('tab', 'active');
        $search = $request->input('search');
        $year = $request->input('year');
        $departmentId = $request->input('department_id');
        $documentTypeId = $request->input('document_type_id') ?? $request->input('document_type');
        $confidentiality = $request->input('confidentiality');

        $query = MasterDocument::with(['department', 'creator', 'documentType']);

        if ($tab === 'expired') {
            $query->where('control_status', 'KADALUARSA');
        } elseif ($tab === 'active') {
            $query->where('control_status', 'TERKENDALI');
        }

        if ($year) {
            $query->whereYear('effective_date', $year);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%");
            });
        }

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($documentTypeId) {
            if (is_numeric($documentTypeId)) {
                $query->where('document_type_id', $documentTypeId);
            } else {
                $query->whereHas('documentType', fn ($q) => $q->where('code', $documentTypeId));
            }
        }

        if ($confidentiality) {
            $query->where('confidentiality', $confidentiality);
        }

        $documents = $query->latest('effective_date')->paginate(10)->withQueryString();
        $documentTypes = DocumentType::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);

        $yearsQuery = MasterDocument::whereNotNull('effective_date');
        if ($tab === 'expired') {
            $yearsQuery->where('control_status', 'KADALUARSA');
        } elseif ($tab === 'active') {
            $yearsQuery->where('control_status', 'TERKENDALI');
        }

        $availableYears = $yearsQuery
            ->selectRaw('DISTINCT YEAR(effective_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->values()
            ->toArray();

        if ($year && ! in_array((int) $year, $availableYears, true)) {
            $availableYears[] = (int) $year;
            rsort($availableYears);
        }

        return Inertia::render('Documents/Index', [
            'documents' => $documents,
            'departments' => Department::orderBy('name')->get(['id', 'code', 'name']),
            'documentTypes' => $documentTypes,
            'availableYears' => $availableYears,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'year' => $year,
                'department_id' => $departmentId,
                'document_type_id' => $documentTypeId,
                'confidentiality' => $confidentiality,
            ],
        ]);
    }

    /**
     * Generate document number preview.
     */
    public function generateNumber(Request $request)
    {
        if (! Auth::user()?->hasPermission('create_sop') && ! Auth::user()?->hasPermission('update_sop')) {
            abort(403, 'Akses Ditolak.');
        }

        $deptId = (int) $request->input('department_id');
        $type = $request->input('document_type_id') ?? $request->input('document_type', 'SOP');

        $number = DocumentNumberService::generateMasterDocumentNumber($deptId, $type);

        return response()->json(['document_number' => $number]);
    }

    /**
     * Store a newly created master document.
     */
    public function store(MasterDocumentRequest $request): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('create_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menambahkan dokumen master.');
        }

        $data = $request->validated();
        $file = $request->file('file');

        if (empty($data['version'])) {
            // Otomatisasi Penomoran Versi: Mulai dari 01, naik berurutan jika nomor dokumen sama diinput ulang
            $baseNumber = $data['document_number'];
            $existingDocuments = MasterDocument::withTrashed()
                ->where(function ($q) use ($baseNumber) {
                    $q->where('document_number', $baseNumber)
                      ->orWhere('document_number', 'like', "{$baseNumber}-v%");
                })
                ->get();

            if ($existingDocuments->isEmpty()) {
                $version = '01';
            } else {
                $maxVersion = 0;
                foreach ($existingDocuments as $doc) {
                    $verNum = (int) $doc->version;
                    if ($verNum > $maxVersion) {
                        $maxVersion = $verNum;
                    }
                }
                $nextVersion = $maxVersion > 0 ? $maxVersion + 1 : count($existingDocuments) + 1;
                $version = sprintf('%02d', $nextVersion);
            }
            $data['version'] = $version;
        }

        if (empty($data['expired_date']) && ! empty($data['effective_date'])) {
            $data['expired_date'] = Carbon::parse($data['effective_date'])->addYears(3)->toDateString();
        }
        if (($data['control_status'] ?? null) === 'TERKENDALI' && ! empty($data['expired_date']) && $data['expired_date'] <= Carbon::today()->toDateString()) {
            $data['control_status'] = 'KADALUARSA';
        }

        // Validasi konflik nomor dokumen aktif ketika status baru bukan TERKENDALI (tidak melakukan auto-archive versi lama)
        if ($data['control_status'] !== 'TERKENDALI' && MasterDocument::where('document_number', $data['document_number'])->exists()) {
            return back()
                ->withErrors(['document_number' => "Nomor dokumen '{$data['document_number']}' sudah digunakan oleh dokumen aktif lain."])
                ->withInput();
        }

        // Clean document code for filename (maks 80 char slug agar total path aman < varchar 255)
        $safeCode = Str::limit(Str::slug($data['document_number']), 80, '') ?: 'doc';
        $docType = DocumentType::find($data['document_type_id']);
        $safeType = $docType ? (Str::slug($docType->code) ?: 'doc') : 'doc';
        $safeVer = Str::limit(Str::slug($data['version']), 10, '') ?: '01';
        $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'];
        $mimeExt = strtolower((string) ($file->extension() ?: $file->guessExtension() ?: ''));
        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        $extension = in_array($mimeExt, $allowedExts, true)
            ? $mimeExt
            : (in_array($clientExt, $allowedExts, true) ? $clientExt : 'pdf');
        $uniqueSuffix = time() . '_' . Str::lower(Str::random(4));
        $fileName = "{$safeCode}_{$safeType}_v{$safeVer}_{$uniqueSuffix}.{$extension}";

        // Store file in private local disk
        $path = $file->storeAs('private/documents', $fileName, 'local');
        $data['file_path'] = $path;
        $data['created_by'] = Auth::id();

        $archivedLogInfo = null;
        $document = DB::transaction(function () use ($data, &$archivedLogInfo) {
            // Bebaskan nomor dokumen dari arsip soft-deleted agar tidak memicu tabrakan UNIQUE (SQL 1062)
            $trashedConflict = MasterDocument::onlyTrashed()->where('document_number', $data['document_number'])->first();
            if ($trashedConflict) {
                $delSuffix = "-del-{$trashedConflict->id}";
                $delBase = Str::limit($trashedConflict->document_number, max(1, 100 - strlen($delSuffix)), '');
                $safeDeletedNumber = "{$delBase}{$delSuffix}";
                $delCounter = 2;
                while (MasterDocument::withTrashed()->where('document_number', $safeDeletedNumber)->exists()) {
                    $extraSuffix = "{$delSuffix}-{$delCounter}";
                    $delBase = Str::limit($trashedConflict->document_number, max(1, 100 - strlen($extraSuffix)), '');
                    $safeDeletedNumber = "{$delBase}{$extraSuffix}";
                    $delCounter++;
                }
                $trashedConflict->update(['document_number' => $safeDeletedNumber]);
            }

            // Auto Status Control: Jika dokumen baru TERKENDALI dan nomor dokumen sama, arsipkan versi lama dengan nomor unik (<= 100 char)
            if ($data['control_status'] === 'TERKENDALI') {
                $existing = MasterDocument::where('document_number', $data['document_number'])->first();
                if ($existing) {
                    $verSuffix = "-v{$existing->version}";
                    $arcBase = Str::limit($existing->document_number, max(1, 100 - strlen($verSuffix)), '');
                    $archivedNumber = "{$arcBase}{$verSuffix}";
                    $suffix = 2;
                    while (MasterDocument::withTrashed()->where('document_number', $archivedNumber)->exists()) {
                        $extraSuffix = "{$verSuffix}-{$suffix}";
                        $arcBase = Str::limit($existing->document_number, max(1, 100 - strlen($extraSuffix)), '');
                        $archivedNumber = "{$arcBase}{$extraSuffix}";
                        $suffix++;
                    }

                    $existing->update([
                        'document_number' => $archivedNumber,
                        'control_status' => 'KADALUARSA',
                        'expired_date' => Carbon::today()->toDateString(),
                    ]);

                    $archivedLogInfo = [
                        'version' => $existing->version,
                        'archived_number' => $archivedNumber,
                    ];
                }
            }

            return MasterDocument::create($data);
        });

        if ($archivedLogInfo) {
            ActivityLogger::log(
                'ARCHIVE_SOP',
                "Dokumen versi {$archivedLogInfo['version']} dialihkan statusnya menjadi KADALUARSA dengan nomor arsip {$archivedLogInfo['archived_number']}"
            );
        }

        ActivityLogger::log(
            'CREATE_MASTER_DOCUMENT',
            "Menambahkan dokumen master: {$document->document_number} ({$document->title}) versi {$document->version}"
        );

        return redirect()->route('documents.index')
            ->with('success', "Dokumen master {$document->document_number} versi {$document->version} berhasil disimpan.");
    }

    /**
     * Update the specified master document.
     */
    public function update(MasterDocumentRequest $request, MasterDocument $document): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('update_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk memperbarui dokumen master.');
        }

        $data = $request->validated();
        if (empty($data['version'])) {
            $data['version'] = $document->version;
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $safeCode = Str::limit(Str::slug($data['document_number']), 80, '') ?: 'doc';
            $docType = DocumentType::find($data['document_type_id'] ?? $document->document_type_id);
            $safeType = $docType ? (Str::slug($docType->code) ?: 'doc') : 'doc';
            $safeVer = Str::limit(Str::slug($data['version']), 10, '') ?: '01';
            $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'];
            $mimeExt = strtolower((string) ($file->extension() ?: $file->guessExtension() ?: ''));
            $clientExt = strtolower((string) $file->getClientOriginalExtension());
            $extension = in_array($mimeExt, $allowedExts, true)
                ? $mimeExt
                : (in_array($clientExt, $allowedExts, true) ? $clientExt : 'pdf');
            $uniqueSuffix = time() . '_' . Str::lower(Str::random(4));
            $fileName = "{$safeCode}_{$safeType}_v{$safeVer}_{$uniqueSuffix}.{$extension}";

            $path = $file->storeAs('private/documents', $fileName, 'local');
            $data['file_path'] = $path;
        }

        if (empty($data['expired_date']) && ! empty($data['effective_date'])) {
            $data['expired_date'] = Carbon::parse($data['effective_date'])->addYears(3)->toDateString();
        }
        if (($data['control_status'] ?? null) === 'TERKENDALI' && ! empty($data['expired_date']) && $data['expired_date'] <= Carbon::today()->toDateString()) {
            $data['control_status'] = 'KADALUARSA';
        }

        $fieldsToTrack = [
            'document_number', 'title', 'department_id', 'document_type_id',
            'version', 'effective_date', 'expired_date', 'control_status',
            'confidentiality',
        ];
        $oldValues = $document->only($fieldsToTrack);

        $document->update($data);
        $newValues = $document->only($fieldsToTrack);

        ActivityLogger::log(
            'UPDATE_MASTER_DOCUMENT',
            "Memperbarui dokumen master: {$document->document_number} ({$document->title})",
            null,
            $oldValues,
            $newValues
        );

        return redirect()->back()
            ->with('success', "Dokumen master {$document->document_number} berhasil diperbarui.");
    }

    /**
     * Remove the specified master document (Soft Delete).
     */
    public function destroy(MasterDocument $document): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('delete_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk menghapus dokumen master.');
        }

        $docNumber = $document->document_number;
        $document->delete();

        ActivityLogger::log(
            'DELETE_MASTER_DOCUMENT',
            "Menghapus (soft delete) dokumen master: {$docNumber}"
        );

        return redirect()->back()
            ->with('success', "Dokumen master {$docNumber} berhasil dipindahkan ke arsip sampah.");
    }

    /**
     * Download or view document file with role & confidentiality verification.
     */
    public function download(MasterDocument $document): StreamedResponse
    {
        $user = Auth::user();
        if (! $user?->hasPermission('read_sop')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh Dokumen Master SOP.');
        }

        // Access control for Rahasia and Sangat Rahasia
        if (in_array($document->confidentiality, ['Rahasia', 'Sangat Rahasia'], true)) {
            $hasSpecialRole = ! $user->isDepartmentScoped() || (bool) $user->is_pjs_active;
            $isOwnerDepartment = $user->department_id !== null
                && $document->department_id !== null
                && (int) $user->department_id === (int) $document->department_id;

            if (! $hasSpecialRole && ! $isOwnerDepartment) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh dokumen dengan klasifikasi kerahasiaan ini.');
            }
        }

        if (empty($document->file_path) || ! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan di penyimpanan server.');
        }

        ActivityLogger::log(
            'DOWNLOAD_MASTER_DOCUMENT',
            "Mengunduh file dokumen master: {$document->document_number}"
        );

        return Storage::disk('local')->download($document->file_path, basename($document->file_path));
    }
}
