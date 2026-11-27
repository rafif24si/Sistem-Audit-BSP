<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('meeting_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->string('email');
            $table->string('name')->nullable();
            $table->enum('status', ['pending', 'attending', 'declined'])->default('pending');
            $table->string('token', 64)->unique();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['meeting_id', 'email']);
        });

        // Sinkronisasi awal peserta dari data meetings yang sudah ada
        $employeeMap = DB::table('employees')->pluck('name', 'email')->mapWithKeys(
            fn ($name, $email) => [strtolower(trim($email)) => $name]
        )->all();

        $meetings = DB::table('meetings')->whereNotNull('invitees')->get(['id', 'invitees']);
        foreach ($meetings as $meeting) {
            $invitees = json_decode($meeting->invitees, true);
            if (! is_array($invitees)) {
                continue;
            }
            $seen = [];
            foreach ($invitees as $raw) {
                $email = strtolower(trim((string) $raw));
                if (empty($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seen[$email])) {
                    continue;
                }
                $seen[$email] = true;
                DB::table('meeting_attendances')->insert([
                    'meeting_id' => $meeting->id,
                    'email' => $email,
                    'name' => $employeeMap[$email] ?? null,
                    'status' => 'pending',
                    'token' => Str::random(40),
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
        Schema::dropIfExists('meeting_attendances');
    }
};
