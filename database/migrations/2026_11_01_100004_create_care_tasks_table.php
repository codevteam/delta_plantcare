<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('care_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('task_type');
            $table->foreignId('fertilizer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('due_date');
            $table->string('status')->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('generation_key')->nullable();
            $table->unsignedInteger('sync_version')->default(1);
            $table->timestamps();
            $table->unique(['user_id', 'generation_key']);
            $table->index(['user_id', 'due_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_tasks');
    }
};
