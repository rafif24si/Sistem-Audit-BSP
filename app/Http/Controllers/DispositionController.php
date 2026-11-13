<?php

namespace App\Http\Controllers;

use App\Http\Requests\DispositionCompletionRequest;
use App\Http\Requests\DispositionRequest;
use App\Models\Disposition;
use App\Models\DispositionInstruction;
use App\Models\Letter;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DispositionController extends Controller
{
    /**
     * Display a listing of dispositions.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        if ($user->role === 'auditee') {
            $tab = 'received';
        } else {
            $defaultTab = (in_array($user->role, ['super_admin', 'manager_spi']) || $user->is_pjs || $user->hasPermission('dispositions.manage')) ? 'all' : 'received';
            $tab = $request->input('tab', $defaultTab);
        }

        $search = $request->input('search');
        $urgency = $request->input('urgency');
        $status = $request->input('status');
        $year = $request->input('year');

        $query = Disposition::with(['letter', 'sender', 'recipient']);

        if ($year) {
            $query->where(function ($q) use ($year) {
                $q->whereHas('letter', function ($lq) use ($year) {
                    $lq->where('letter_number', 'like', "%/{$year}")
                       ->orWhereRaw("SUBSTRING_INDEX(TRIM(letter_number), '/', -1) = ?", [$year])
                       ->orWhere(function ($fallback) use ($year) {
                           $fallback->where('letter_number', 'not like', '%/%')
                                    ->whereYear('letter_date', $year);
                       });
                })
                ->orWhere(function ($fallback) use ($year) {
                    $fallback->whereDoesntHave('letter')
                             ->whereYear('due_date', $year);
                });
            });
        }

        if ($user->role === 'auditee' || $tab === 'received') {
            $query->where('to_user_id', $user->id);
        } elseif ($tab === 'given') {
            if ($user->role === 'super_admin') {
                // Super Admin dapat melihat seluruh disposisi yang pernah diterbitkan
            } elseif ($user->role === 'manager_spi' || $user->is_pjs_active) {
                // Mendukung mutasi karyawan: Manager SPI / PJS baru dapat melihat seluruh riwayat
                // disposisi yang pernah diterbitkan oleh posisi Manager SPI (termasuk pejabat lama)
                $query->where(function ($q) use ($user) {
                    $q->where('from_user_id', $user->id)
                        ->orWhereHas('sender', function ($sq) {
                            $sq->withTrashed()->where('role', 'manager_spi');
                        });
                });
            } else {
                $query->where('from_user_id', $user->id);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('letter', function ($lq) use ($search) {
                    $lq->where('subject', 'like', "%{$search}%")
                        ->orWhere('letter_number', 'like', "%{$search}%");
                })
                ->orWhereHas('recipient', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('sender', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhere('completion_notes', 'like', "%{$search}%");
            });
        }

        if ($urgency) {
            $query->where('urgency', $urgency);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $dispositions = $query->orderByDesc('due_date')->orderByDesc('id')->paginate(10)->withQueryString();

        // Get letters that can receive dispositions (both internal and external, incoming and outgoing)
        $incomingLetters = Letter::orderByDesc('letter_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'letter_number', 'subject', 'sender', 'scope', 'direction', 'letter_date']);

        // Get potential disposition recipients
        $staffUsers = User::with('department')
            ->whereIn('role', ['manager_spi', 'auditor', 'auditee'])
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'department_id']);

        // Pluck distinct available years from the last 4 digits of associated letter numbers
        $dispQuery = Disposition::with('letter');
        if ($user->role === 'auditee' || $tab === 'received') {
            $dispQuery->where('to_user_id', $user->id);
        } elseif ($tab === 'given' && $user->role !== 'super_admin') {
            if ($user->role === 'manager_spi' || $user->is_pjs_active) {
                $dispQuery->where(function ($q) use ($user) {
                    $q->where('from_user_id', $user->id)
                        ->orWhereHas('sender', function ($sq) {
                            $sq->withTrashed()->where('role', 'manager_spi');
                        });
                });
            } else {
                $dispQuery->where('from_user_id', $user->id);
            }
        }

        $availableYears = $dispQuery->get()
            ->map(function ($disp) {
                $num = $disp->letter?->letter_number;
                if ($num && preg_match('~/(\d{4})\s*$~', trim($num), $m)) {
                    return (int) $m[1];
                }
                if ($disp->letter?->letter_date) {
                    return (int) Carbon::parse($disp->letter->letter_date)->year;
                }
                if ($disp->due_date) {
                    return (int) Carbon::parse($disp->due_date)->year;
                }
                return null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();

        $dispositionInstructions = DispositionInstruction::where('is_active', true)
            ->orderBy('order_index')
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        return Inertia::render('Dispositions/Index', [
            'dispositions' => $dispositions,
            'incomingLetters' => $incomingLetters,
            'staffUsers' => $staffUsers,
            'dispositionInstructions' => $dispositionInstructions,
            'availableYears' => $availableYears,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'urgency' => $urgency,
                'status' => $status,
                'year' => $year,
            ],
        ]);
    }

    /**
     * Store a newly created disposition.
     */
    public function store(DispositionRequest $request): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user?->role, ['super_admin', 'manager_spi']) && ! $user?->is_pjs && ! $user?->hasPermission('dispositions.manage')) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak memberikan lembar disposisi.');
        }

        $data = $request->validated();
        $data['from_user_id'] = Auth::id();
        $data['status'] = 'pending';

        $disposition = Disposition::create($data);

        $letter = Letter::find($data['letter_id']);
        $recipient = User::find($data['to_user_id']);

        ActivityLogger::log(
            'CREATE_DISPOSITION',
            "Memberikan disposisi instruksi '{$disposition->instruction}' pada surat {$letter?->letter_number} kepada {$recipient?->name}"
        );

        return redirect()->route('dispositions.index')
            ->with('success', 'Lembar instruksi disposisi berhasil diterbitkan.');
    }

    /**
     * Update the specified disposition details.
     */
    public function update(DispositionRequest $request, Disposition $disposition): RedirectResponse
    {
        if (! in_array(Auth::user()?->role, ['super_admin', 'manager_spi'])) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak memperbarui instruksi disposisi.');
        }

        $data = $request->validated();
        $disposition->update($data);

        ActivityLogger::log(
            'UPDATE_DISPOSITION',
            "Memperbarui arahan disposisi pada surat {$disposition->letter?->letter_number}"
        );

        return redirect()->back()
            ->with('success', 'Arahan lembar disposisi berhasil diperbarui.');
    }

    /**
     * Update disposition completion status and notes.
     */
    public function updateStatus(DispositionCompletionRequest $request, Disposition $disposition): RedirectResponse
    {
        $user = Auth::user();
        $isAssigned = $disposition->to_user_id === $user->id;
        $isPrivileged = in_array($user->role, ['super_admin', 'manager_spi']);

        if (! $isAssigned && ! $isPrivileged) {
            abort(403, 'Akses Ditolak: Anda hanya dapat menindaklanjuti lembar disposisi yang ditugaskan kepada Anda.');
        }

        $data = $request->validated();

        if ($data['status'] === 'completed' && ! $disposition->completed_at) {
            $data['completed_at'] = Carbon::now();
        } elseif ($data['status'] !== 'completed') {
            $data['completed_at'] = null;
        }

        $disposition->update($data);

        ActivityLogger::log(
            'UPDATE_DISPOSITION_STATUS',
            "Memperbarui status penyelesaian disposisi surat {$disposition->letter?->letter_number} menjadi {$data['status']}"
        );

        return redirect()->back()
            ->with('success', 'Status tindak lanjut disposisi berhasil diperbarui.');
    }

    /**
     * Remove the specified disposition (Soft Delete).
     */
    public function destroy(Disposition $disposition): RedirectResponse
    {
        if (! in_array(Auth::user()?->role, ['super_admin', 'manager_spi'])) {
            abort(403, 'Akses Ditolak: Hanya Manager SPI atau Super Admin yang berhak menghapus disposisi.');
        }

        $letterNum = $disposition->letter?->letter_number;
        $disposition->delete();

        ActivityLogger::log(
            'DELETE_DISPOSITION',
            "Menghapus (soft delete) lembar disposisi surat: {$letterNum}"
        );

        return redirect()->back()
            ->with('success', 'Lembar disposisi berhasil dihapus.');
    }
}
