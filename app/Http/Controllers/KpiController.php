<?php

namespace App\Http\Controllers;

use App\Http\Requests\KpiRequest;
use App\Models\Kpi;
use App\Models\KpiCategory;
use App\Models\KpiPeriod;
use App\Models\MasterRole;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KpiController extends Controller
{
    /**
     * Display a listing of KPI targets and achievements.
     */
    public function index(Request $request): Response
    {
        if (! Auth::user()?->hasPermission('read_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Target & Capaian Kinerja.');
        }

        $kpiPeriods = KpiPeriod::orderByDesc('year')->get(['id', 'year', 'is_active']);
        $activePeriod = $kpiPeriods->firstWhere('is_active', true) ?? $kpiPeriods->first();

        $selectedPeriodId = $request->input('kpi_period_id');
        $year = $request->input('year');
        $search = $request->input('search');
        $category = $request->input('category');
        $status = $request->input('status');

        // Jika parameter 'year' dikirim, cari kpi_period_id yang cocok
        if (! $selectedPeriodId && $year) {
            $period = $kpiPeriods->firstWhere('year', (string) $year);
            if ($period) {
                $selectedPeriodId = (string) $period->id;
            }
        }

        // Default ke periode aktif jika belum ada filter
        if ($selectedPeriodId === null && ! $year && $activePeriod) {
            $selectedPeriodId = (string) $activePeriod->id;
        }

        $kpisQuery = Kpi::with(['creator:id,name', 'kpiPeriod:id,year'])
            ->orderBy('order_index')
            ->latest('updated_at');

        // Filter data KPI berdasarkan relasi ke kpi_periods (Bukan created_at)
        if ($selectedPeriodId) {
            $kpisQuery->where('kpi_period_id', $selectedPeriodId);
        } elseif ($year) {
            $kpisQuery->whereHas('kpiPeriod', function ($q) use ($year) {
                $q->where('year', $year);
            });
        }

        if ($search) {
            $kpisQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category) {
            $kpisQuery->where('category', $category);
        }

        if ($status) {
            $kpisQuery->where('status', $status);
        }

        $kpis = $kpisQuery->get();
        $kpiCategories = KpiCategory::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Kpis/Index', [
            'kpis' => $kpis,
            'kpiCategories' => $kpiCategories,
            'kpiPeriods' => $kpiPeriods,
            'selectedPeriodId' => $selectedPeriodId ? (int) $selectedPeriodId : null,
            'defaultPeriodId' => $activePeriod?->id ? (int) $activePeriod->id : null,
            'selectedYear' => $year ?: ($kpiPeriods->firstWhere('id', $selectedPeriodId)?->year ?? null),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'status' => $status,
                'kpi_period_id' => $selectedPeriodId ? (string) $selectedPeriodId : '',
            ],
        ]);
    }

    /**
     * Export KPI summary report to PDF.
     */
    public function exportPdfSummary(Request $request): HttpResponse
    {
        if (! Auth::user()?->hasPermission('read_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh laporan ringkasan KPI.');
        }

        $kpiPeriodId = $request->input('kpi_period_id');
        $year = $request->input('year');
        $period = null;

        if ($kpiPeriodId) {
            $period = KpiPeriod::find($kpiPeriodId);
        } elseif ($year) {
            $period = KpiPeriod::where('year', (string) $year)->first();
        }

        if (! $period) {
            $period = KpiPeriod::where('is_active', true)->first() ?? KpiPeriod::orderByDesc('year')->first();
        }

        $query = Kpi::with(['creator', 'kpiPeriod'])
            ->orderBy('order_index')
            ->latest('updated_at');

        // Filter data KPI berdasarkan relasi ke kpi_periods
        if ($period) {
            $query->where('kpi_period_id', $period->id);
        } elseif ($year) {
            $query->whereHas('kpiPeriod', function ($q) use ($year) {
                $q->where('year', $year);
            });
        }

        $kpis = $query->get();

        $totalKpis = $kpis->count();
        $achievedKpis = $kpis->where('status', 'Tercapai')->count();
        $inProgressKpis = $kpis->where('status', 'Dalam Proses')->count();
        $needAttentionKpis = $kpis->filter(fn ($k) => in_array($k->status, ['Perlu Perhatian', 'Belum Tercapai']))->count();

        $avgAchievement = $totalKpis > 0
            ? round($kpis->avg('achievement_percentage'))
            : 0;

        $categoryStats = [];
        foreach ($kpis as $kpi) {
            $cat = $kpi->category ?: 'Lainnya';
            if (! isset($categoryStats[$cat])) {
                $categoryStats[$cat] = ['name' => $cat, 'total' => 0, 'achieved' => 0, 'totalPct' => 0];
            }
            $categoryStats[$cat]['total']++;
            if ($kpi->status === 'Tercapai') {
                $categoryStats[$cat]['achieved']++;
            }
            $categoryStats[$cat]['totalPct'] += (float) ($kpi->achievement_percentage ?? 0);
        }

        foreach ($categoryStats as $key => $val) {
            $categoryStats[$key]['avgPct'] = $val['total'] > 0 ? round($val['totalPct'] / $val['total']) : 0;
        }

        $bspLogoPath = public_path('images/Logo_BSP_TOk-removebg-preview.png');
        if (! file_exists($bspLogoPath)) {
            $bspLogoPath = public_path('images/logo.png');
        }
        $bspLogoBase64 = file_exists($bspLogoPath) ? base64_encode(file_get_contents($bspLogoPath)) : null;

        $skkLogoPath = public_path('images/skkmigas.png');
        $skkLogoBase64 = file_exists($skkLogoPath) ? base64_encode(file_get_contents($skkLogoPath)) : null;

        $year = $period?->year ?? date('Y');

        ActivityLogger::log(
            'EXPORT_KPI_SUMMARY_PDF',
            "Mengunduh laporan ringkasan capaian KPI Komisaris Tahun {$year}"
        );

        $authUser = Auth::user();
        $signerTitle = 'Komisaris';
        if ($authUser && $authUser->role !== 'super_admin') {
            $signerTitle = $authUser->position
                ?: MasterRole::withTrashed()->where('code', $authUser->role)->value('name')
                ?: ($authUser->role === 'manager_spi' ? 'Manager' : 'Komisaris');
        }

        $pdf = Pdf::loadView('pdf.kpi_summary', [
            'period' => $period,
            'year' => $year,
            'kpis' => $kpis,
            'totalKpis' => $totalKpis,
            'achievedKpis' => $achievedKpis,
            'inProgressKpis' => $inProgressKpis,
            'needAttentionKpis' => $needAttentionKpis,
            'avgAchievement' => $avgAchievement,
            'categoryStats' => $categoryStats,
            'skkLogoBase64' => $skkLogoBase64,
            'bspLogoBase64' => $bspLogoBase64,
            'signerTitle' => $signerTitle,
            'printedBy' => $authUser?->name ?? 'Sistem Komisaris',
            'printedAt' => now()->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Laporan_Ringkasan_KPI_Komisaris_{$year}.pdf");
    }

    /**
     * Store a newly created KPI record.
     */
    public function store(KpiRequest $request): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('create_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menambahkan indikator kinerja.');
        }

        $data = $request->validated();
        unset($data['evidence']);

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            $safeTitle = Str::limit(Str::slug($data['title']), 80, '') ?: 'kpi';
            $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'];
            $mimeExt = strtolower((string) ($file->extension() ?: $file->guessExtension() ?: ''));
            $clientExt = strtolower((string) $file->getClientOriginalExtension());
            $ext = in_array($mimeExt, $allowedExts, true)
                ? $mimeExt
                : (in_array($clientExt, $allowedExts, true) ? $clientExt : 'pdf');
            $uniqueSuffix = time() . '_' . Str::lower(Str::random(4));
            $fileName = "kpi_{$safeTitle}_{$uniqueSuffix}.{$ext}";
            $path = $file->storeAs('private/kpis', $fileName, 'local');
            $data['evidence_path'] = $path;
        }

        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        $kpi = Kpi::create($data);

        $periodYear = $kpi->kpiPeriod?->year ?? '-';
        ActivityLogger::log(
            'CREATE_KPI',
            "Menambahkan target KPI baru: {$kpi->title} (Target: {$kpi->target_value} {$kpi->unit}, Polarisasi: {$kpi->polarity}, Periode Tahun: {$periodYear})"
        );

        return redirect()->back()->with('success', "Indikator kinerja '{$kpi->title}' berhasil ditambahkan.");
    }

    /**
     * Update the specified KPI record.
     */
    public function update(KpiRequest $request, Kpi $kpi): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('update_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengubah data indikator kinerja.');
        }

        $oldValues = $kpi->only([
            'title', 'category', 'target_value', 'realization_value', 'unit',
            'kpi_period_id', 'polarity', 'status', 'notes', 'evidence_path',
        ]);

        $data = $request->validated();
        unset($data['evidence']);

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            $safeTitle = Str::limit(Str::slug($data['title']), 80, '') ?: 'kpi';
            $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'];
            $mimeExt = strtolower((string) ($file->extension() ?: $file->guessExtension() ?: ''));
            $clientExt = strtolower((string) $file->getClientOriginalExtension());
            $ext = in_array($mimeExt, $allowedExts, true)
                ? $mimeExt
                : (in_array($clientExt, $allowedExts, true) ? $clientExt : 'pdf');
            $uniqueSuffix = time() . '_' . Str::lower(Str::random(4));
            $fileName = "kpi_{$safeTitle}_{$uniqueSuffix}.{$ext}";
            $path = $file->storeAs('private/kpis', $fileName, 'local');
            $data['evidence_path'] = $path;
        }

        $data['updated_by'] = Auth::id();
        $kpi->update($data);

        $newValues = $kpi->only([
            'title', 'category', 'target_value', 'realization_value', 'unit',
            'kpi_period_id', 'polarity', 'status', 'notes', 'evidence_path',
        ]);

        ActivityLogger::logChange(
            'UPDATE_KPI',
            "Memperbarui parameter KPI: {$kpi->title} (Status: {$kpi->status})",
            $oldValues,
            $newValues
        );

        return redirect()->back()->with('success', "Indikator kinerja '{$kpi->title}' berhasil diperbarui.");
    }

    /**
     * Quick progress update with evidence upload.
     */
    public function updateProgress(Request $request, Kpi $kpi): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('update_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk memperbarui progres capaian KPI.');
        }

        $validated = $request->validate([
            'realization_value' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'status' => [
                'required',
                Rule::in(['Tercapai', 'Dalam Proses', 'Perlu Perhatian', 'Belum Tercapai']),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,png', 'max:10240'],
        ], [
            'realization_value.required' => 'Nilai realisasi capaian wajib diisi.',
            'realization_value.numeric' => 'Nilai realisasi harus berupa angka yang valid.',
            'realization_value.min' => 'Nilai realisasi tidak boleh negatif.',
            'realization_value.max' => 'Nilai realisasi capaian maksimal 999.999,99.',
            'status.required' => 'Status ketercapaian wajib dipilih.',
            'status.in' => 'Status ketercapaian tidak valid.',
            'notes.max' => 'Catatan evaluasi maksimal 1.000 karakter.',
            'evidence.file' => 'Lampiran bukti verifikasi harus berupa berkas yang valid.',
            'evidence.mimes' => 'Format berkas bukti harus berupa: pdf, doc, docx, xls, xlsx, jpg, atau png.',
            'evidence.max' => 'Ukuran berkas bukti maksimal 10MB.',
        ]);

        $oldValues = [
            'realization_value' => $kpi->realization_value,
            'status' => $kpi->status,
            'notes' => $kpi->notes,
            'evidence_path' => $kpi->evidence_path,
        ];

        $updateData = [
            'realization_value' => $validated['realization_value'],
            'status' => $validated['status'],
            'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $kpi->notes,
            'updated_by' => Auth::id(),
        ];

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            $safeTitle = Str::limit(Str::slug($kpi->title), 80, '') ?: 'kpi';
            $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'];
            $mimeExt = strtolower((string) ($file->extension() ?: $file->guessExtension() ?: ''));
            $clientExt = strtolower((string) $file->getClientOriginalExtension());
            $ext = in_array($mimeExt, $allowedExts, true)
                ? $mimeExt
                : (in_array($clientExt, $allowedExts, true) ? $clientExt : 'pdf');
            $uniqueSuffix = time() . '_' . Str::lower(Str::random(4));
            $fileName = "kpi_bukti_{$safeTitle}_{$uniqueSuffix}.{$ext}";
            $path = $file->storeAs('private/kpis', $fileName, 'local');
            $updateData['evidence_path'] = $path;
        }

        $kpi->update($updateData);

        $newValues = [
            'realization_value' => $kpi->realization_value,
            'status' => $kpi->status,
            'notes' => $kpi->notes,
            'evidence_path' => $kpi->evidence_path,
        ];

        ActivityLogger::logChange(
            'UPDATE_KPI_PROGRESS',
            "Memperbarui progres capaian KPI: {$kpi->title} -> {$kpi->realization_value} {$kpi->unit} ({$kpi->achievement_percentage}%)",
            $oldValues,
            $newValues
        );

        return redirect()->back()->with('success', "Capaian progres KPI '{$kpi->title}' berhasil disimpan.");
    }

    /**
     * Download KPI evidence / verification file.
     */
    public function downloadEvidence(Kpi $kpi): StreamedResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        if (! $user->hasPermission('read_kpi') || ($user->isDepartmentScoped() && ! $user->is_pjs_active)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengunduh berkas bukti kinerja internal.');
        }

        if (! $kpi->evidence_path || ! Storage::disk('local')->exists($kpi->evidence_path)) {
            abort(404, 'Berkas bukti kinerja KPI tidak ditemukan di server.');
        }

        ActivityLogger::log(
            'DOWNLOAD_KPI_EVIDENCE',
            "Mengunduh berkas bukti capaian KPI: {$kpi->title}"
        );

        return Storage::disk('local')->download($kpi->evidence_path, basename($kpi->evidence_path));
    }

    /**
     * Remove the specified KPI record (Soft Delete).
     */
    public function destroy(Kpi $kpi): RedirectResponse
    {
        if (! Auth::user()?->hasPermission('delete_kpi')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menghapus indikator kinerja.');
        }

        $title = $kpi->title;
        $kpi->delete();

        ActivityLogger::log(
            'DELETE_KPI',
            "Menghapus (soft delete) indikator kinerja: {$title}"
        );

        return redirect()->back()->with('success', "Indikator kinerja '{$title}' berhasil dihapus.");
    }
}
