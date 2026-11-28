<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const string GUARD = 'sanctum';
    private const array ROLES = ['company-admin', 'project-creator', 'user'];

    public function up(): void
    {
        $now = now();

        foreach (self::ROLES as $role) {
            DB::table('roles')->insert([
                'name' => $role,
                'guard_name' => self::GUARD,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('guard_name', self::GUARD)->whereIn('name', self::ROLES)->delete();
    }
};
