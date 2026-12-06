<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('emoji', 16);
            $table->char('color', 7);
            $table->enum('goal_type', ['check', 'count']);
            $table->unsignedSmallInteger('target_count')->default(1);
            $table->string('unit', 20)->nullable();
            $table->enum('frequency_type', ['daily', 'weekdays', 'times_per_week']);
            $table->json('days_of_week')->nullable();
            $table->unsignedTinyInteger('times_per_week')->nullable();
            $table->time('reminder_time')->nullable();
            $table->date('start_date');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'archived_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habits');
    }
};