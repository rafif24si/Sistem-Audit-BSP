<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\Letter;
use App\Models\MasterDocument;
use App\Models\Meeting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the main integrated audit dashboard with statistical charts and KPI targets.
     */
    public function index(Request $request): Response
    {
        $today = Carbon::today();

        // 1. Dynamic Year & Filters
        $yearInput = $request->input('year');
        $monthInput = $request->input('month');
        $departmentId = $request->input('department_id');

        // Tarik semua tahun dari akhiran nomor surat (misal /2025, /2021) dan dari tanggal surat (letter_date)
        $availableYears = Letter::get(['letter_number', 'letter_date'])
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
            ->all();

        $currentYear = (int) date('Y');
        if (! in_array($currentYear, $availableYears)) {
            $availableYears[] = $currentYear;
        }
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        // Jika yearInput kosong, berarti "Semua Tahun" (null)
        $selectedYear = ($yearInput !== null && $yearInput !== '') ? (int) $yearInput : null;
        $selectedMonth = $monthInput ? (int) $monthInput : null;
        $selectedDept = $departmentId ? (int) $departmentId : null;

        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);

        // 2. Base Query for Filtered Letters
        $filteredLetters = Letter::query();
        if ($selectedYear) {
            $filteredLetters->where(function ($q) use ($selectedYear) {
                $q->where('letter_number', 'like', "%/{$selectedYear}")
                  ->orWhereRaw("SUBSTRING_INDEX(TRIM(letter_number), '/', -1) = ?", [$selectedYear])
                  ->orWhere(function ($sub) use ($selectedYear) {
                      $sub->where('letter_number', 'not like', '%/%')
                          ->whereYear('letter_date', $selectedYear);
                  })
                  ->orWhereYear('letter_date', $selectedYear);
            });
        }
        if ($selectedMonth) {
            $filteredLetters->whereMonth('letter_date', $selectedMonth);
        }
        if ($selectedDept) {
            $filteredLetters->where('recipient_department_id', $selectedDept);
        }

        $totalIncoming = (clone $filteredLetters)->where('direction', 'incoming')->count();
        $totalOutgoing = (clone $filteredLetters)->where('direction', 'outgoing')->count();
        $totalCc = (clone $filteredLetters)->where('direction', 'cc')->count();
        $totalLetters = $totalIncoming + $totalOutgoing + $totalCc;

        // General System Stats
        $activeDispositions = Disposition::whereIn('status', ['pending', 'in_progress'])->count();
        $controlledDocuments = MasterDocument::where('control_status', 'TERKENDALI')->count();
        $upcomingMeetingsCount = Meeting::where('status', 'Terjadwal')->where('meeting_date_start', '>=', $today)->count();

        // 3. Monthly Movement Data (Jan - Des) for Selected Year or All Years
        $monthQuery = Letter::query();
        if ($selectedYear) {
            $monthQuery->where(function ($q) use ($selectedYear) {
                $q->where('letter_number', 'like', "%/{$selectedYear}")
                  ->orWhereRaw("SUBSTRING_INDEX(TRIM(letter_number), '/', -1) = ?", [$selectedYear])
                  ->orWhere(function ($sub) use ($selectedYear) {
                      $sub->where('letter_number', 'not like', '%/%')
                          ->whereYear('letter_date', $selectedYear);
                  })
                  ->orWhereYear('letter_date', $selectedYear);
            });
        }
        if ($selectedDept) {
            $monthQuery->where('recipient_department_id', $selectedDept);
        }

        $monthAggregates = $monthQuery->whereNotNull('letter_date')
            ->selectRaw('MONTH(letter_date) as m, direction, COUNT(*) as count')
            ->groupBy('m', 'direction')
            ->get();

        $monthsName = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $monthlyMovements = [];
        for ($m = 1; $m <= 12; $m++) {
            $inc = $monthAggregates->first(fn ($item) => (int) $item->m === $m && $item->direction === 'incoming')?->count ?? 0;
            $out = $monthAggregates->first(fn ($item) => (int) $item->m === $m && $item->direction === 'outgoing')?->count ?? 0;
            $cc = $monthAggregates->first(fn ($item) => (int) $item->m === $m && $item->direction === 'cc')?->count ?? 0;
            $monthlyMovements[] = [
                'month' => $m,
                'month_name' => $monthsName[$m],
                'incoming' => (int) $inc,
                'outgoing' => (int) $out,
                'cc' => (int) $cc,
                'total' => (int) ($inc + $out + $cc),
            ];
        }

        // 4. Department Distribution Data
        $deptQuery = Letter::query();
        if ($selectedYear) {
            $deptQuery->where(function ($q) use ($selectedYear) {
                $q->where('letter_number', 'like', "%/{$selectedYear}")
                  ->orWhereRaw("SUBSTRING_INDEX(TRIM(letter_number), '/', -1) = ?", [$selectedYear])
                  ->orWhere(function ($sub) use ($selectedYear) {
                      $sub->where('letter_number', 'not like', '%/%')
                          ->whereYear('letter_date', $selectedYear);
                  })
                  ->orWhereYear('letter_date', $selectedYear);
            });
        }
        if ($selectedMonth) {
            $deptQuery->whereMonth('letter_date', $selectedMonth);
        }

        $deptAggregates = $deptQuery->whereNotNull('recipient_department_id')
            ->selectRaw('recipient_department_id, COUNT(*) as count')
            ->groupBy('recipient_department_id')
            ->pluck('count', 'recipient_department_id')
            ->toArray();

        $totalDeptCount = array_sum($deptAggregates);

        $departmentDistribution = $departments->map(function ($dept) use ($deptAggregates, $totalDeptCount) {
            $cnt = $deptAggregates[$dept->id] ?? 0;
            $percentage = $totalDeptCount > 0 ? round(($cnt / $totalDeptCount) * 100, 1) : 0;
            return [
                'id' => $dept->id,
                'code' => $dept->code,
                'name' => $dept->name,
                'count' => $cnt,
                'percentage' => $percentage,
            ];
        })->sortByDesc('count')->values()->toArray();

        // 5. Priority Upcoming Meetings
        $upcomingMeetings = Meeting::where('meeting_date_start', '>=', $today)
            ->where('status', 'Terjadwal')
            ->orderBy('meeting_date_start')
            ->orderBy('start_time')
            ->limit(4)
            ->get(['id', 'title', 'meeting_type', 'meeting_date_start', 'meeting_date_end', 'start_time', 'location', 'confidentiality', 'status']);

        // 6. Recent Audit Trail Activities
        $recentActivities = ActivityLog::with('user:id,name,role')
            ->latest('created_at')
            ->limit(6)
            ->get();

        return Inertia::render('Dashboard', [
            'filters' => [
                'year' => $selectedYear ? (string) $selectedYear : '',
                'month' => $selectedMonth ? (string) $selectedMonth : '',
                'department_id' => $selectedDept ? (string) $selectedDept : '',
            ],
            'availableYears' => $availableYears,
            'departments' => $departments,
            'stats' => [
                'total_letters' => $totalLetters,
                'incoming_letters' => $totalIncoming,
                'outgoing_letters' => $totalOutgoing,
                'cc_letters' => $totalCc,
                'active_dispositions' => $activeDispositions,
                'controlled_documents' => $controlledDocuments,
                'upcoming_meetings' => $upcomingMeetingsCount,
            ],
            'monthlyMovements' => $monthlyMovements,
            'departmentDistribution' => $departmentDistribution,
            'upcomingMeetings' => $upcomingMeetings,
            'recentActivities' => $recentActivities,
        ]);
    }
}
