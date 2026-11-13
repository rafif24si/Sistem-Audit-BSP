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

        $availableYears = Letter::whereNotNull('letter_date')
            ->selectRaw('DISTINCT YEAR(letter_date) as year')
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all();

        $currentYear = (int) date('Y');
        if (! in_array($currentYear, $availableYears)) {
            $availableYears[] = $currentYear;
        }
        if ($yearInput && ! in_array((int) $yearInput, $availableYears)) {
            $availableYears[] = (int) $yearInput;
        }
        rsort($availableYears);
        $availableYears = array_values(array_unique($availableYears));

        $selectedYear = $yearInput ? (int) $yearInput : ($availableYears[0] ?? $currentYear);
        $selectedMonth = $monthInput ? (int) $monthInput : null;
        $selectedDept = $departmentId ? (int) $departmentId : null;

        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);

        // 2. Base Query for Filtered Letters
        $filteredLetters = Letter::whereYear('letter_date', $selectedYear);
        if ($selectedMonth) {
            $filteredLetters->whereMonth('letter_date', $selectedMonth);
        }
        if ($selectedDept) {
            $filteredLetters->where('recipient_department_id', $selectedDept);
        }

        $totalIncoming = (clone $filteredLetters)->where('direction', 'incoming')->count();
        $totalOutgoing = (clone $filteredLetters)->where('direction', 'outgoing')->count();
        $totalLetters = $totalIncoming + $totalOutgoing;

        // General System Stats
        $activeDispositions = Disposition::whereIn('status', ['pending', 'in_progress'])->count();
        $controlledDocuments = MasterDocument::where('control_status', 'TERKENDALI')->count();
        $upcomingMeetingsCount = Meeting::where('status', 'Terjadwal')->where('meeting_date_start', '>=', $today)->count();

        // 3. Monthly Movement Data (Jan - Des) for Selected Year
        $monthQuery = Letter::whereYear('letter_date', $selectedYear);
        if ($selectedDept) {
            $monthQuery->where('recipient_department_id', $selectedDept);
        }

        $monthAggregates = $monthQuery->selectRaw('MONTH(letter_date) as m, direction, COUNT(*) as count')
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
            $monthlyMovements[] = [
                'month' => $m,
                'month_name' => $monthsName[$m],
                'incoming' => (int) $inc,
                'outgoing' => (int) $out,
                'total' => (int) ($inc + $out),
            ];
        }

        // 4. Department Distribution Data
        $deptQuery = Letter::whereYear('letter_date', $selectedYear);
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
                'year' => $selectedYear,
                'month' => $selectedMonth,
                'department_id' => $selectedDept,
            ],
            'availableYears' => $availableYears,
            'departments' => $departments,
            'stats' => [
                'total_letters' => $totalLetters,
                'incoming_letters' => $totalIncoming,
                'outgoing_letters' => $totalOutgoing,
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
