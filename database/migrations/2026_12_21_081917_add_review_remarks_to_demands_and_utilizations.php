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
        Schema::table('demands', function (Blueprint $table) {
            $table->text('review_remarks')->nullable()->after('approved_at');
        });

        Schema::table('utilizations', function (Blueprint $table) {
            $table->text('review_remarks')->nullable()->after('approved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->dropColumn('review_remarks');
        });

        Schema::table('utilizations', function (Blueprint $table) {
            $table->dropColumn('review_remarks');
        });
    }
};
