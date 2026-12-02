<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('race_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->date('race_date');
            $table->decimal('distance_km', 8, 2);
            $table->unsignedInteger('target_minutes')->nullable();
            $table->unsignedInteger('cutoff_minutes')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('race_targets'); }
};
