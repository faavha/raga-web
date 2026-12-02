<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('race_targets', function (Blueprint $table) { $table->json('course')->nullable(); }); }
    public function down(): void { Schema::table('race_targets', function (Blueprint $table) { $table->dropColumn('course'); }); }
};
