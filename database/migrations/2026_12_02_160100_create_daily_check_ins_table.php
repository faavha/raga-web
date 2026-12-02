<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('sleep_quality');
            $table->unsignedTinyInteger('energy');
            $table->unsignedTinyInteger('soreness');
            $table->unsignedTinyInteger('mood');
            $table->unsignedTinyInteger('motivation');
            $table->text('symptoms')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_check_ins');
    }
};
