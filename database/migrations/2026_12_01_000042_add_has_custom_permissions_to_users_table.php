<?php

use App\Models\User;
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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('has_custom_permissions')->default(false)->after('is_pjs');
        });

        // Sinkronisasi preset izin awal untuk seluruh akun eksisting apabila tabel permissions sudah terisi
        $permissionIdByName = DB::table('permissions')
            ->where('module', '!=', 'master_data')
            ->pluck('id', 'name')
            ->all();

        if (empty($permissionIdByName)) {
            return;
        }

        $now = now();
        $users = DB::table('users')->where('role', '!=', 'super_admin')->get(['id', 'role']);

        foreach ($users as $user) {
            $existingIds = DB::table('user_permissions')
                ->where('user_id', $user->id)
                ->pluck('permission_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $presetNames = User::defaultPermissionsForRole((string) $user->role);
            $presetIds = [];
            foreach ($presetNames as $name) {
                if (isset($permissionIdByName[$name])) {
                    $presetIds[] = (int) $permissionIdByName[$name];
                }
            }

            $mergedIds = array_values(array_unique(array_merge($existingIds, $presetIds)));

            foreach ($mergedIds as $permId) {
                if (! in_array($permId, $existingIds, true)) {
                    DB::table('user_permissions')->insert([
                        'user_id' => $user->id,
                        'permission_id' => $permId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            DB::table('users')
                ->where('id', $user->id)
                ->update(['has_custom_permissions' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('has_custom_permissions');
        });
    }
};
