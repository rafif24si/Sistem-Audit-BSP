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
        Schema::table('meetings', function (Blueprint $table) {
            $table->time('start_time')->nullable()->change();
            $table->string('location')->nullable()->change();
            $table->json('invitees')->nullable()->change();
            $table->boolean('is_past_archive')->default(false)->after('attachment_path');
            $table->string('minutes_attachment_path', 255)->nullable()->after('is_past_archive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('meetings')->whereNull('start_time')->update(['start_time' => '09:00:00']);
        DB::table('meetings')->whereNull('location')->update(['location' => '-']);
        DB::table('meetings')->whereNull('invitees')->update(['invitees' => '[]']);

        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn(['minutes_attachment_path', 'is_past_archive']);
            $table->time('start_time')->nullable(false)->change();
            $table->string('location')->nullable(false)->change();
            $table->json('invitees')->nullable(false)->change();
        });
    }
};
