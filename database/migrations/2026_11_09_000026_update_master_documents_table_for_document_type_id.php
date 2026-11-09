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
        // 1. Add document_type_id column (nullable first)
        Schema::table('master_documents', function (Blueprint $table) {
            $table->foreignId('document_type_id')
                ->nullable()
                ->after('department_id')
                ->constrained('document_types')
                ->cascadeOnDelete();
        });

        // 2. Ensure initial document types exist
        $types = [
            ['code' => 'SOP', 'name' => 'Standar Operasional Prosedur', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'MAN', 'name' => 'Manual Sistem Manajemen', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'WI', 'name' => 'Work Instruction / Instruksi Kerja', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'FORM', 'name' => 'Formulir / Format Standar', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ];

        foreach ($types as $type) {
            $existing = DB::table('document_types')->where('code', $type['code'])->first();
            if (! $existing) {
                DB::table('document_types')->insert($type);
            }
        }

        // 3. Migrate existing data from document_type column to document_type_id
        $allTypes = DB::table('document_types')->pluck('id', 'code');
        foreach ($allTypes as $code => $id) {
            DB::table('master_documents')
                ->where('document_type', $code)
                ->update(['document_type_id' => $id]);
        }

        // 4. Drop the old document_type column
        Schema::table('master_documents', function (Blueprint $table) {
            if (Schema::hasColumn('master_documents', 'document_type')) {
                $table->dropColumn('document_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_documents', function (Blueprint $table) {
            $table->enum('document_type', ['MAN', 'SOP', 'WI', 'FORM'])->nullable()->after('department_id');
        });

        $types = DB::table('document_types')->pluck('code', 'id');
        foreach ($types as $id => $code) {
            DB::table('master_documents')
                ->where('document_type_id', $id)
                ->update(['document_type' => $code]);
        }

        Schema::table('master_documents', function (Blueprint $table) {
            $table->dropForeign(['document_type_id']);
            $table->dropColumn('document_type_id');
        });
    }
};

