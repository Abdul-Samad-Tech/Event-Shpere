<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('onboarded_at')->nullable()->after('google_id');
            $table->json('interest_category_ids')->nullable()->after('onboarded_at');
            $table->string('preferred_bucket', 16)->nullable()->after('interest_category_ids');
        });

        DB::table('users')->whereNull('onboarded_at')->update([
            'onboarded_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['onboarded_at', 'interest_category_ids', 'preferred_bucket']);
        });
    }
};
