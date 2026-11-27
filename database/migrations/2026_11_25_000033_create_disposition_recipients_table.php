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
        Schema::create('disposition_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposition_id')->constrained('dispositions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending');
            $table->text('completion_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['disposition_id', 'user_id']);
        });

        // Jadikan to_user_id nullable demi kompatibilitas mundur
        DB::statement('ALTER TABLE dispositions MODIFY COLUMN to_user_id BIGINT UNSIGNED NULL');

        // Migrasi data to_user_id lama ke tabel disposition_recipients
        $existingDispositions = DB::table('dispositions')
            ->whereNotNull('to_user_id')
            ->get(['id', 'to_user_id', 'status', 'completion_notes', 'completed_at', 'created_at', 'updated_at']);

        foreach ($existingDispositions as $disp) {
            $userExists = DB::table('users')->where('id', $disp->to_user_id)->exists();
            if ($userExists) {
                DB::table('disposition_recipients')->updateOrInsert(
                    [
                        'disposition_id' => $disp->id,
                        'user_id' => $disp->to_user_id,
                    ],
                    [
                        'status' => in_array($disp->status, ['pending', 'in_progress', 'completed']) ? $disp->status : 'pending',
                        'completion_notes' => $disp->completion_notes,
                        'completed_at' => $disp->completed_at,
                        'created_at' => $disp->created_at ?? now(),
                        'updated_at' => $disp->updated_at ?? now(),
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disposition_recipients');
    }
};
