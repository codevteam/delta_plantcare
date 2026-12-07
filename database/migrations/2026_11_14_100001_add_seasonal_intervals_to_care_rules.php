<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_rules', function (Blueprint $table) {
            $table->unsignedSmallInteger('interval_days_warm')->nullable()->after('season');
            $table->unsignedSmallInteger('interval_days_cold')->nullable()->after('interval_days_warm');
        });
    }

    public function down(): void
    {
        Schema::table('care_rules', function (Blueprint $table) {
            $table->dropColumn(['interval_days_warm', 'interval_days_cold']);
        });
    }
};
