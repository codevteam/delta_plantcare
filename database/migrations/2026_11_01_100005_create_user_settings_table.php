<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('locale')->default('fa');
            $table->string('calendar_type')->default('solar_hijri');
            $table->string('week_start')->default('saturday');
            $table->json('warm_months')->nullable();
            $table->json('cold_months')->nullable();
            $table->string('timezone')->default('Asia/Tehran');
            $table->unsignedSmallInteger('schedule_horizon_days')->default(90);
            $table->unsignedInteger('sync_version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
