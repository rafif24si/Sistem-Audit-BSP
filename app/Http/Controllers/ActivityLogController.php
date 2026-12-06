<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    /**
     * Display a listing of system audit trail activity logs.
     */
    public function index(Request $request): Response
    {
        if (! Auth::user()?->hasPermission('read_activity_log')) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk melihat Log Aktivitas (Audit Trail).');
        }

        $search = $request->input('search');
        $action = $request->input('action');

        $query = ActivityLog::with('user:id,name,email,role');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($action) {
            $query->where('action', $action);
        }

        $logs = $query->latest('created_at')->paginate(15)->withQueryString();

        $dict = ActivityLog::actionDictionary();
        $actionTypes = ActivityLog::select('action')
            ->distinct()
            ->pluck('action')
            ->map(function ($action) use ($dict) {
                return [
                    'value' => $action,
                    'label' => $dict[$action] ?? ucwords(strtolower(str_replace('_', ' ', (string) $action))),
                ];
            });

        return Inertia::render('ActivityLogs/Index', [
            'logs' => $logs,
            'actionTypes' => $actionTypes,
            'filters' => [
                'search' => $search,
                'action' => $action,
            ],
        ]);
    }
}
