<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    private const string SYSTEM_USER_ID = '00000000000000000000000001';

    private const array TABLES = ['users', 'companies', 'clients'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_system')->default(false)->after('is_superadmin');
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->char('created_by', 26)->nullable();
                $table->char('updated_by', 26)->nullable();
            });
        }

        DB::table('users')->insert([
            'id' => self::SYSTEM_USER_ID,
            'company_id' => null,
            'name' => 'System',
            'email' => 'system@larajets.internal',
            'password' => Hash::make(Str::random(64)),
            'locale' => 'en',
            'is_active' => true,
            'is_superadmin' => true,
            'is_system' => true,
            'created_by' => self::SYSTEM_USER_ID,
            'updated_by' => self::SYSTEM_USER_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::TABLES as $name) {
            DB::table($name)->update(['created_by' => self::SYSTEM_USER_ID, 'updated_by' => self::SYSTEM_USER_ID]);

            Schema::table($name, function (Blueprint $table): void {
                $table->char('created_by', 26)->nullable(false)->change();
                $table->char('updated_by', 26)->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['created_by', 'updated_by']);
            });
        }

        DB::table('users')->where('id', self::SYSTEM_USER_ID)->delete();

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_system');
        });
    }
};
