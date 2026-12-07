<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_badges', function (Blueprint $table): void {
            $table->timestamp('celebrated_at')->nullable()->after('awarded_at');
        });

        DB::table('user_badges')->whereNull('celebrated_at')->update([
            'celebrated_at' => DB::raw('awarded_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('user_badges', function (Blueprint $table): void {
            $table->dropColumn('celebrated_at');
        });
    }
};
