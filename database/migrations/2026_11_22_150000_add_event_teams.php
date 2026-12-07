<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->unsignedInteger('team_size_min')->nullable()->after('capacity');
            $table->unsignedInteger('team_size_max')->nullable()->after('team_size_min');
            $table->timestamp('team_deadline_at')->nullable()->after('team_size_max');
        });

        Schema::create('event_teams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->foreignId('leader_id')->constrained('users')->cascadeOnDelete();
            $table->string('invite_token', 64)->unique();
            $table->timestamp('invite_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('event_team_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->timestamp('joined_at');
            $table->timestamps();
            $table->unique(['event_team_id', 'user_id']);
            $table->unique(['event_id', 'user_id']);
        });

        Schema::table('event_registrations', function (Blueprint $table): void {
            $table->foreignId('team_id')->nullable()->after('user_id')->constrained('event_teams')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('team_id');
        });

        Schema::dropIfExists('event_team_members');
        Schema::dropIfExists('event_teams');

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['team_size_min', 'team_size_max', 'team_deadline_at']);
        });
    }
};
