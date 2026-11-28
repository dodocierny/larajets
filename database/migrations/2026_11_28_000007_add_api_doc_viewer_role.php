<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const string GUARD = 'sanctum';
    private const string ROLE = 'api-doc-viewer';

    public function up(): void
    {
        $now = now();

        DB::table('roles')->insert([
            'name' => self::ROLE,
            'guard_name' => self::GUARD,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('roles')->where('guard_name', self::GUARD)->where('name', self::ROLE)->delete();
    }
};
