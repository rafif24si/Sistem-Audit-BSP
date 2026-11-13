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
        Schema::create('disposition_instructions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->integer('order_index')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Ubah kolom instruction di tabel dispositions dari enum menjadi varchar agar dinamis
        Schema::table('dispositions', function (Blueprint $table) {
            $table->string('instruction', 100)->change();
        });

        // Seed data master instruksi disposisi standar awal
        $defaultInstructions = [
            [
                'name' => 'Ditindaklanjuti',
                'description' => 'Instruksi untuk segera mengeksekusi tindak lanjut sesuai arahan.',
                'order_index' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Untuk Diketahui',
                'description' => 'Sebagai informasi dan pemahaman konteks kerja pengawasan.',
                'order_index' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Dibalas',
                'description' => 'Instruksi untuk menyiapkan surat atau tanggapan balasan.',
                'order_index' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Dikoordinasikan',
                'description' => 'Instruksi koordinasi lintas departemen atau pihak eksternal terkait.',
                'order_index' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Dipelajari',
                'description' => 'Instruksi pengkajian mendalam terhadap isi dan urgensi dokumen.',
                'order_index' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Diarsipkan',
                'description' => 'Dokumen disimpan sebagai referensi arsip audit.',
                'order_index' => 6,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('disposition_instructions')->insert($defaultInstructions);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disposition_instructions');

        Schema::table('dispositions', function (Blueprint $table) {
            $table->enum('instruction', [
                'Untuk Diketahui',
                'Ditindaklanjuti',
                'Dibalas',
                'Dikoordinasikan',
                'DipelaJari',
                'Diarsipkan',
            ])->change();
        });
    }
};

