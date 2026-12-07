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
        Schema::table('events', function (Blueprint $table) {
            $table->index(['status', 'start_at'], 'events_status_start_at_index');
            $table->index(['status', 'event_category_id'], 'events_status_category_index');
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'event_registrations_user_status_index');
            $table->index(['event_id', 'status'], 'event_registrations_event_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_status_start_at_index');
            $table->dropIndex('events_status_category_index');
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            $table->dropIndex('event_registrations_user_status_index');
            $table->dropIndex('event_registrations_event_status_index');
        });
    }
};
