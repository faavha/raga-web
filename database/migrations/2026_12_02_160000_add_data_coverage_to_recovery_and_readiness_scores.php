<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['recovery_scores', 'readiness_scores'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->decimal('data_coverage', 8, 6)->nullable();
                $table->string('coverage_status', 20)->nullable();
                $table->unsignedTinyInteger('interpretable_score')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['recovery_scores', 'readiness_scores'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['data_coverage', 'coverage_status', 'interpretable_score']);
            });
        }
    }
};
