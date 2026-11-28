<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dateTime('registered_at')->nullable()->after('name');
        });

        DB::table('companies')->update(['registered_at' => DB::raw('COALESCE(created_at, UTC_TIMESTAMP())')]);

        Schema::table('companies', function (Blueprint $table): void {
            $table->dateTime('registered_at')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn('registered_at');
        });
    }
};
