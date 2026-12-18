<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('name')->nullable()->change();
            $table->string('client')->nullable()->change();
            $table->decimal('budget', 15, 2)->nullable()->default(0)->change();
        });

        Schema::table('sites', function (Blueprint $table): void {
            $table->string('name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('name')->nullable(false)->change();
            $table->string('client')->nullable(false)->change();
            $table->decimal('budget', 15, 2)->nullable(false)->default(0)->change();
        });

        Schema::table('sites', function (Blueprint $table): void {
            $table->string('name')->nullable(false)->change();
        });
    }
};
