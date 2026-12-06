<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('habit_id')->constrained()->cascadeOnDelete();
            $table->date('check_date');
            $table->unsignedSmallInteger('count');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['habit_id', 'check_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_ins');
    }
};