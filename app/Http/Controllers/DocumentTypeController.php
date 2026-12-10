<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentTypeRequest;
use App\Models\DocumentType;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTypeController extends Controller
{
    /**
     * Display a listing of document types.
     */
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master tipe dokumen.');
        }

        $search = $request->input('search');

        $query = DocumentType::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $documentTypes = $query->orderBy('code')->paginate(10)->withQueryString();

        return Inertia::render('MasterData/DocumentTypes/Index', [
            'documentTypes' => $documentTypes,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly created document type.
     */
    public function store(DocumentTypeRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak menambah data master.');
        }

        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active', true);

        $trashed = DocumentType::onlyTrashed()->where('code', $data['code'])->first();
        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $documentType = $trashed;
        } else {
            $documentType = DocumentType::create($data);
        }

        ActivityLogger::log(
            'CREATE_DOCUMENT_TYPE',
            "Menambahkan master tipe dokumen: {$documentType->code} - {$documentType->name}"
        );

        return redirect()->route('document-types.index')
            ->with('success', "Tipe dokumen '{$documentType->code}' berhasil ditambahkan.");
    }

    /**
     * Update the specified document type.
     */
    public function update(DocumentTypeRequest $request, DocumentType $documentType): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak memperbarui data master.');
        }

        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        if ($data['code'] !== $documentType->code) {
            if (DocumentType::onlyTrashed()->where('code', $data['code'])->exists()) {
                return back()->withErrors([
                    'code' => "Kode tipe dokumen '{$data['code']}' sudah tercatat dalam arsip data master yang dihapus.",
                ]);
            }
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $documentType->update($data);

        ActivityLogger::log(
            'UPDATE_DOCUMENT_TYPE',
            "Memperbarui master tipe dokumen: {$documentType->code} - {$documentType->name}"
        );

        return redirect()->back()
            ->with('success', "Tipe dokumen '{$documentType->code}' berhasil diperbarui.");
    }

    /**
     * Remove the specified document type (soft delete).
     */
    public function destroy(DocumentType $documentType): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak menghapus data master.');
        }

        $docCount = \App\Models\MasterDocument::where('document_type_id', $documentType->id)->count();
        if ($docCount > 0) {
            return redirect()->back()
                ->with('error', "Tipe dokumen '{$documentType->code}' tidak dapat dihapus karena masih digunakan oleh {$docCount} dokumen master aktif.");
        }

        $code = $documentType->code;
        $name = $documentType->name;
        $documentType->delete();

        ActivityLogger::log(
            'DELETE_DOCUMENT_TYPE',
            "Menghapus (soft delete) master tipe dokumen: {$code} - {$name}"
        );

        return redirect()->back()
            ->with('success', "Tipe dokumen '{$code}' berhasil dihapus.");
    }
}

