<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('speaker_name')->nullable();
            $table->text('speaker_bio')->nullable();
            $table->string('track')->nullable();
            $table->string('room')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('capacity')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'starts_at']);
        });

        Schema::create('user_session_picks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_session_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'event_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_session_picks');
        Schema::dropIfExists('event_sessions');
    }
};
