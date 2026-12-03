<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $role = DB::table('roles')->where('name', 'administrador')->value('id');
        $resource = DB::table('resources')->where('name', 'audit.index')->value('id');
        if ($role && $resource) {
            DB::table('permissions')->insertOrIgnore([
                'role_id' => $role,
                'resource_id' => $resource,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')
            ->whereIn(
                'resource_id',
                DB::table('resources')->select('id')->where('name', 'audit.index'),
            )
            ->delete();
    }
};
