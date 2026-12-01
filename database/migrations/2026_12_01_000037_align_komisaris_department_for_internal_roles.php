<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $spiDept = DB::table('departments')->where('code', 'SPI')->whereNull('deleted_at')->first();
        if (! $spiDept) {
            return;
        }

        $now = now();

        $ensureDept = static function (string $code, string $name) use ($now): int {
            $existing = DB::table('departments')->where('code', $code)->first();
            if ($existing) {
                if ($existing->deleted_at !== null) {
                    DB::table('departments')->where('id', $existing->id)->update([
                        'name' => $name,
                        'deleted_at' => null,
                        'updated_at' => $now,
                    ]);
                }

                return (int) $existing->id;
            }

            return (int) DB::table('departments')->insertGetId([
                'code' => $code,
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        };

        $komisarisId = $ensureDept('KOMISARIS', 'Sekretariat Dewan Komisaris');
        $ensureDept('KOMITE_AUDIT', 'Komite Audit');

        $internalRoles = ['super_admin', 'manager_spi', 'auditor', 'komite_audit'];

        $internalEmployeeIds = DB::table('users')
            ->whereIn('role', $internalRoles)
            ->whereNotNull('employee_id')
            ->pluck('employee_id')
            ->all();

        DB::table('users')
            ->whereIn('role', $internalRoles)
            ->where('department_id', $spiDept->id)
            ->update([
                'department_id' => $komisarisId,
                'updated_at' => $now,
            ]);

        if (! empty($internalEmployeeIds)) {
            DB::table('employees')
                ->whereIn('id', $internalEmployeeIds)
                ->where('department_id', $spiDept->id)
                ->update([
                    'department_id' => $komisarisId,
                    'updated_at' => $now,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op non-destruktif agar referensi data tidak rusak.
    }
};
