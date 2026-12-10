<?php

namespace App\Http\Controllers;

use App\Http\Requests\DispositionInstructionRequest;
use App\Models\DispositionInstruction;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DispositionInstructionController extends Controller
{
    /**
     * Display a listing of disposition instructions.
     */
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master instruksi disposisi.');
        }

        $search = $request->input('search');

        $query = DispositionInstruction::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $instructions = $query->orderBy('order_index')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('MasterData/DispositionInstructions/Index', [
            'instructions' => $instructions,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly created disposition instruction.
     */
    public function store(DispositionInstructionRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak menambah data master.');
        }

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $data['order_index'] = $data['order_index'] ?? 0;

        $trashed = DispositionInstruction::onlyTrashed()->where('name', $data['name'])->first();
        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $instruction = $trashed;
        } else {
            $instruction = DispositionInstruction::create($data);
        }

        ActivityLogger::log(
            'CREATE_DISPOSITION_INSTRUCTION',
            "Menambahkan master instruksi disposisi: '{$instruction->name}'"
        );

        return redirect()->route('disposition-instructions.index')
            ->with('success', "Instruksi disposisi '{$instruction->name}' berhasil ditambahkan.");
    }

    /**
     * Update the specified disposition instruction.
     */
    public function update(DispositionInstructionRequest $request, DispositionInstruction $dispositionInstruction): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak memperbarui data master.');
        }

        $data = $request->validated();
        if (isset($data['name']) && $data['name'] !== $dispositionInstruction->name) {
            if (DispositionInstruction::onlyTrashed()->where('name', $data['name'])->exists()) {
                return back()->withErrors([
                    'name' => "Nama instruksi '{$data['name']}' sudah tercatat dalam arsip data master yang dihapus.",
                ]);
            }
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $oldName = $dispositionInstruction->name;
        $dispositionInstruction->update($data);

        ActivityLogger::log(
            'UPDATE_DISPOSITION_INSTRUCTION',
            "Memperbarui master instruksi disposisi: '{$oldName}' -> '{$dispositionInstruction->name}'"
        );

        return redirect()->route('disposition-instructions.index')
            ->with('success', "Instruksi disposisi '{$dispositionInstruction->name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified disposition instruction (Soft Delete).
     */
    public function destroy(DispositionInstruction $dispositionInstruction): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak menghapus data master.');
        }

        $dispCount = \App\Models\Disposition::where('instruction', $dispositionInstruction->name)->count();
        if ($dispCount > 0) {
            return redirect()->back()
                ->with('error', "Instruksi disposisi '{$dispositionInstruction->name}' tidak dapat dihapus karena masih digunakan pada {$dispCount} lembar disposisi aktif.");
        }

        $name = $dispositionInstruction->name;
        $dispositionInstruction->delete();

        ActivityLogger::log(
            'DELETE_DISPOSITION_INSTRUCTION',
            "Menghapus master instruksi disposisi: '{$name}'"
        );

        return redirect()->route('disposition-instructions.index')
            ->with('success', "Instruksi disposisi '{$name}' berhasil dipindahkan ke arsip sampah.");
    }
}

