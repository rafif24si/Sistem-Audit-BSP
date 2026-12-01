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
        $now = now();

        // 1. Tambahkan izin granular terpisah untuk E-Notulen & Akses Rahasia
        $newPermissions = [
            ['name' => 'read_minutes', 'label' => 'Lihat & Unduh E-Notulen', 'module' => 'minutes'],
            ['name' => 'create_minutes', 'label' => 'Catat / Unggah Arsip Notulen Rapat Lalu', 'module' => 'minutes'],
            ['name' => 'update_minutes', 'label' => 'Isi & Perbarui Poin E-Notulen', 'module' => 'minutes'],
            ['name' => 'delete_minutes', 'label' => 'Hapus Arsip E-Notulen', 'module' => 'minutes'],
            ['name' => 'read_confidential_minutes', 'label' => 'Akses Rapat & Notulen Berklasifikasi Rahasia', 'module' => 'confidential_access'],
        ];

        foreach ($newPermissions as $perm) {
            $exists = DB::table('permissions')->where('name', $perm['name'])->exists();
            if (! $exists) {
                DB::table('permissions')->insert([
                    'name' => $perm['name'],
                    'label' => $perm['label'],
                    'module' => $perm['module'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('permissions')->where('name', $perm['name'])->update([
                    'label' => $perm['label'],
                    'module' => $perm['module'],
                    'updated_at' => $now,
                ]);
            }
        }

        // 2. Perbarui label izin Manajemen Rapat (terpisah dari E-Notulen) jika sudah ada di DB
        $labelUpdates = [
            'read_meeting' => 'Lihat Jadwal Manajemen Rapat',
            'create_meeting' => 'Jadwalkan Rapat Baru',
            'update_meeting' => 'Ubah Jadwal & Status Rapat',
            'delete_meeting' => 'Hapus Agenda Rapat',
        ];

        foreach ($labelUpdates as $name => $label) {
            DB::table('permissions')->where('name', $name)->update([
                'label' => $label,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('permissions')
            ->whereIn('name', [
                'read_minutes',
                'create_minutes',
                'update_minutes',
                'delete_minutes',
                'read_confidential_minutes',
            ])
            ->delete();
    }
};
