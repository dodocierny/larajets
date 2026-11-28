<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->boolean('is_readonly')->default(false);
            $table->boolean('is_deactivated')->default(false);
            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('max_projects')->nullable();
            $table->unsignedInteger('max_tasks_per_project')->nullable();
            $table->unsignedInteger('max_storage_mb')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
