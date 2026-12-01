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
        DB::table('permissions')
            ->where('name', 'read_confidential_minutes')
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $now = now();

        if (! DB::table('permissions')->where('name', 'read_confidential_minutes')->exists()) {
            DB::table('permissions')->insert([
                'name' => 'read_confidential_minutes',
                'label' => 'Akses Rapat & Notulen Berklasifikasi Rahasia',
                'module' => 'confidential_access',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
