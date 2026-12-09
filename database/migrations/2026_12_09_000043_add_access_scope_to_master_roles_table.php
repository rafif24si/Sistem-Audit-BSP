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
        if (! Schema::hasColumn('master_roles', 'access_scope')) {
            Schema::table('master_roles', function (Blueprint $table) {
                $table->string('access_scope', 30)->default('internal')->after('description');
            });
        }

        // Tetapkan lingkup akses default: auditee -> department_only, lainnya -> internal
        DB::table('master_roles')
            ->where('code', 'auditee')
            ->update(['access_scope' => 'department_only']);

        DB::table('master_roles')
            ->where('code', '!=', 'auditee')
            ->update(['access_scope' => 'internal']);

        // Hanya super_admin yang dikunci sebagai peran sistem permanen;
        // peran lain (termasuk manager_spi, auditor, auditee) bebas dikelola CRUD selama tidak dipakai akun aktif.
        DB::table('master_roles')
            ->where('code', '!=', 'super_admin')
            ->update(['is_system' => false]);

        DB::table('master_roles')
            ->where('code', 'super_admin')
            ->update(['is_system' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('master_roles')
            ->whereIn('code', ['super_admin', 'manager_spi', 'auditor', 'auditee'])
            ->update(['is_system' => true]);

        if (Schema::hasColumn('master_roles', 'access_scope')) {
            Schema::table('master_roles', function (Blueprint $table) {
                $table->dropColumn('access_scope');
            });
        }
    }
};
