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
        DB::statement("ALTER TABLE letters MODIFY COLUMN direction ENUM('incoming', 'outgoing', 'cc') NOT NULL DEFAULT 'incoming'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('letters')->where('direction', 'cc')->update(['direction' => 'incoming']);
        DB::statement("ALTER TABLE letters MODIFY COLUMN direction ENUM('incoming', 'outgoing') NOT NULL DEFAULT 'incoming'");
    }
};
