<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_exercises', function (Blueprint $table) {
            $table->char('id', 32)->primary();
            $table->char('archive_key', 32)->unique();
            $table->unsignedBigInteger('started');
            $table->string('village');
            $table->char('checksum', 64);
            $table->text('basis');
            $table->string('state');
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('reviewer')->nullable();
            $table->string('role')->nullable();
            $table->string('decided_at')->nullable();
        });
        Schema::create('risk_exercise_outbox', function (Blueprint $table) {
            $table->id();
            $table->char('exercise', 32);
            $table->foreign('exercise')->references('id')->on('risk_exercises');
            $table->string('channel', 32);
            $table->string('status');
            $table->unsignedInteger('attempts')->default(0);
            $table->unique(['exercise', 'channel']);
        });
        Schema::create('risk_exercise_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message')->constrained('risk_exercise_outbox');
            $table->unsignedInteger('attempt');
            $table->string('status');
            $table->string('reason')->nullable();
            $table->string('recorded_at');
            $table->unique(['message', 'attempt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_exercise_events');
        Schema::dropIfExists('risk_exercise_outbox');
        Schema::dropIfExists('risk_exercises');
    }
};
