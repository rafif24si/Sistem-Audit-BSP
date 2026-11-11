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
            $table->string('sub_agenda')->nullable()->after('title');
            $table->longText('minutes_attendees')->nullable()->after('invitees');
            $table->longText('minutes_basis')->nullable()->after('minutes_attendees');
            $table->longText('minutes_opening')->nullable()->after('minutes_basis');
            $table->longText('minutes_directions')->nullable()->after('minutes_opening');
            $table->longText('minutes_responses')->nullable()->after('minutes_directions');
            $table->longText('minutes_decisions')->nullable()->after('minutes_responses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn([
                'sub_agenda',
                'minutes_attendees',
                'minutes_basis',
                'minutes_opening',
                'minutes_directions',
                'minutes_responses',
                'minutes_decisions',
            ]);
        });
    }
};

