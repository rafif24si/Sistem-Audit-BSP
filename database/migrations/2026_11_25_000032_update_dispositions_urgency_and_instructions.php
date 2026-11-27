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
        // 1. Perluas ENUM terlebih dahulu agar konversi Kilat -> Rahasia bebas error SQL
        DB::statement("ALTER TABLE dispositions MODIFY COLUMN urgency ENUM('Biasa', 'Segera', 'Kilat', 'Rahasia') NOT NULL DEFAULT 'Biasa'");

        // 2. Konversi seluruh data lama bernilai 'Kilat' menjadi 'Rahasia'
        DB::table('dispositions')->where('urgency', 'Kilat')->update(['urgency' => 'Rahasia']);

        // 3. Kunci ENUM final ke 3 sifat resmi: Biasa, Segera, Rahasia
        DB::statement("ALTER TABLE dispositions MODIFY COLUMN urgency ENUM('Biasa', 'Segera', 'Rahasia') NOT NULL DEFAULT 'Biasa'");

        // 4. Pastikan 6 instruksi baku resmi Dewan Komisaris aktif di tabel disposition_instructions
        $renameMap = [
            'Ditindaklanjuti' => 'Untuk Ditindaklanjuti',
            'Dibalas' => 'Untuk Dibalas',
            'Dikoordinasikan' => 'Untuk Dikoordinasikan',
        ];

        foreach ($renameMap as $oldName => $newName) {
            $oldExists = DB::table('disposition_instructions')->where('name', $oldName)->first();
            $newExists = DB::table('disposition_instructions')->where('name', $newName)->first();
            if ($oldExists && ! $newExists) {
                DB::table('disposition_instructions')
                    ->where('id', $oldExists->id)
                    ->update(['name' => $newName, 'is_active' => true, 'deleted_at' => null, 'updated_at' => now()]);
            }
        }

        $standardInstructions = [
            ['name' => 'Untuk Ditindaklanjuti', 'description' => 'Segera eksekusi dan laporkan hasil tindak lanjutnya.', 'order_index' => 1],
            ['name' => 'Untuk Diketahui', 'description' => 'Sebagai informasi dan pemantauan unit terkait.', 'order_index' => 2],
            ['name' => 'Untuk Dibalas', 'description' => 'Siapkan konsep surat balasan resmi.', 'order_index' => 3],
            ['name' => 'Untuk Dikoordinasikan', 'description' => 'Koordinasikan dengan divisi/komite/pihak terkait.', 'order_index' => 4],
            ['name' => 'Dipelajari', 'description' => 'Kaji substansi dokumen dan siapkan telaah/masukan.', 'order_index' => 5],
            ['name' => 'Diarsipkan', 'description' => 'Simpan sebagai arsip resmi Sekretariat Dewan Komisaris.', 'order_index' => 6],
        ];

        foreach ($standardInstructions as $inst) {
            $existing = DB::table('disposition_instructions')->where('name', $inst['name'])->first();
            if ($existing) {
                DB::table('disposition_instructions')
                    ->where('id', $existing->id)
                    ->update([
                        'description' => $existing->description ?: $inst['description'],
                        'order_index' => $inst['order_index'],
                        'is_active' => true,
                        'deleted_at' => null,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('disposition_instructions')->insert([
                    'name' => $inst['name'],
                    'description' => $inst['description'],
                    'order_index' => $inst['order_index'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE dispositions MODIFY COLUMN urgency ENUM('Biasa', 'Segera', 'Kilat', 'Rahasia') NOT NULL DEFAULT 'Biasa'");
        DB::table('dispositions')->where('urgency', 'Rahasia')->update(['urgency' => 'Kilat']);
        DB::statement("ALTER TABLE dispositions MODIFY COLUMN urgency ENUM('Biasa', 'Segera', 'Kilat') NOT NULL DEFAULT 'Biasa'");
    }
};
