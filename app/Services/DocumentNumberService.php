<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Letter;
use App\Models\MasterDocument;
use Carbon\Carbon;

class DocumentNumberService
{
    /**
     * Convert integer month to Roman numeral.
     */
    public static function getRomanMonth(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        return $map[$month] ?? 'I';
    }

    /**
     * Generate Outgoing Letter Number according to Komisaris PT BSP rules:
     * - Standard Outgoing: [No.Urut]/KOM-BSP/[Kode Jenis]/[Bulan Romawi]/[Tahun] (e.g., 001/KOM-BSP/ST/X/2026)
     * - Audit / Evaluation Report (LHA): [No.Urut]/LHA-KOM/[Bulan Romawi]/[Tahun]
     */
    public static function generateLetterNumber(string $letterTypeCode, ?Carbon $date = null): string
    {
        $date = $date ?? Carbon::now();
        $year = $date->year;
        $romanMonth = self::getRomanMonth($date->month);
        $code = strtoupper($letterTypeCode ?: 'UM');
        $isLha = in_array($code, ['LHA', 'LAP'], true);

        $seq = Letter::withTrashed()
            ->whereYear('letter_date', $year)
            ->where('direction', 'outgoing')
            ->count() + 1;

        do {
            $sequence = str_pad($seq, 3, '0', STR_PAD_LEFT);
            $candidate = $isLha
                ? "{$sequence}/LHA-KOM/{$romanMonth}/{$year}"
                : "{$sequence}/KOM-BSP/{$code}/{$romanMonth}/{$year}";
            $seq++;
        } while (Letter::withTrashed()->where('letter_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Generate Master Document Number:
     * Format: [Kode Dept]-BSP/[Tipe]/[No.Urut] (e.g. QHSE-BSP/SOP/001)
     */
    public static function generateMasterDocumentNumber(int $departmentId, int|string $documentType): string
    {
        $department = Department::find($departmentId);
        $deptCode = $department ? $department->code : 'KOM';

        $docType = null;
        if (is_numeric($documentType)) {
            $docType = \App\Models\DocumentType::find((int) $documentType);
        } else {
            $docType = \App\Models\DocumentType::where('code', $documentType)->first();
        }

        $typeCode = $docType ? $docType->code : strtoupper((string) $documentType);
        $typeId = $docType ? $docType->id : null;

        $query = MasterDocument::withTrashed()->where('department_id', $departmentId);
        if ($typeId) {
            $query->where('document_type_id', $typeId);
        }

        $seq = $query->count() + 1;
        do {
            $sequence = str_pad($seq, 3, '0', STR_PAD_LEFT);
            $candidate = "{$deptCode}-BSP/{$typeCode}/{$sequence}";
            $seq++;
        } while (MasterDocument::withTrashed()->where('document_number', $candidate)->exists());

        return $candidate;
    }
}
