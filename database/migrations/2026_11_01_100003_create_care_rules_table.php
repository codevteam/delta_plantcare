<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plant_id')->constrained()->cascadeOnDelete();
            $table->string('task_type');
            $table->string('season')->default('all_year');
            $table->unsignedSmallInteger('interval_days')->nullable();
            $table->foreignId('fertilizer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('instruction')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sync_version')->default(1);
            $table->timestamps();
            $table->index(['user_id', 'plant_id', 'task_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_rules');
    }
};
