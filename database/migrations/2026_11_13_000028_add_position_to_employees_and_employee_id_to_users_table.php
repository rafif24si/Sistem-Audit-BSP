<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom position di tabel employees
        if (! Schema::hasColumn('employees', 'position')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('position')->nullable()->after('department_id');
            });
        }

        // 2. Tambah kolom employee_id di tabel users
        if (! Schema::hasColumn('users', 'employee_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('employee_id')->nullable()->after('id')->constrained('employees')->nullOnDelete();
            });
        }

        // 3. Sinkronisasi data awal: Hubungkan record users yang ada ke tabel employees
        $users = DB::table('users')->whereNull('deleted_at')->get();
        foreach ($users as $user) {
            $existingEmployee = DB::table('employees')
                ->where('email', $user->email)
                ->whereNull('deleted_at')
                ->first();

            if ($existingEmployee) {
                // Update employee department jika belum diisi
                if (empty($existingEmployee->department_id) && ! empty($user->department_id)) {
                    DB::table('employees')->where('id', $existingEmployee->id)->update([
                        'department_id' => $user->department_id,
                        'updated_at' => now(),
                    ]);
                }
                $employeeId = $existingEmployee->id;
            } else {
                // Buat record employee baru untuk user ini
                $position = match ($user->role) {
                    'super_admin' => 'Administrator Sistem SPI',
                    'manager_spi' => 'Kepala / Manager SPI',
                    'auditor' => 'Auditor Internal',
                    'auditee' => 'Person in Charge (PIC) Auditee',
                    default => 'Staff',
                };

                $employeeId = DB::table('employees')->insertGetId([
                    'name' => $user->name,
                    'email' => $user->email,
                    'department_id' => $user->department_id,
                    'position' => $position,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Tautkan user ke employee_id
            DB::table('users')->where('id', $user->id)->update([
                'employee_id' => $employeeId,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'employee_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['employee_id']);
                $table->dropColumn('employee_id');
            });
        }

        if (Schema::hasColumn('employees', 'position')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('position');
            });
        }
    }
};

