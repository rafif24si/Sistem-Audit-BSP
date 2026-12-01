<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->json('minutes_point_titles')->nullable()->after('minutes_decisions');
            $table->json('additional_minutes_points')->nullable()->after('minutes_point_titles');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn([
                'minutes_point_titles',
                'additional_minutes_points',
            ]);
        });
    }
};
