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
        // 1. Buat tabel master_roles
        Schema::create('master_roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('order_index')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Ubah kolom role pada tabel users dari enum menjadi varchar agar dinamis
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 50)->default('auditor')->change();
        });

        // 3. Seed 4 peran utama sistem bawaan (system roles)
        DB::table('master_roles')->insert([
            [
                'code' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Akses penuh dan mutlak ke seluruh modul, data master, dan audit log.',
                'is_system' => true,
                'is_active' => true,
                'order_index' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'manager_spi',
                'name' => 'Manager SPI',
                'description' => 'Kepala pengawasan intern, persetujuan surat keluar, disposisi surat masuk, dan evaluasi KPI.',
                'is_system' => true,
                'is_active' => true,
                'order_index' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'auditor',
                'name' => 'Auditor / Staf SPI',
                'description' => 'Pelaksana audit, penyusun konsep surat, pencatat E-Notulen rapat, dan tindak lanjut disposisi.',
                'is_system' => true,
                'is_active' => true,
                'order_index' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'auditee',
                'name' => 'Auditee (PIC Dept)',
                'description' => 'Unit kerja / departemen terperiksa, pelaksana tindak lanjut temuan, dan pembaca risalah rapat terkait.',
                'is_system' => true,
                'is_active' => true,
                'order_index' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_roles');
    }
};
