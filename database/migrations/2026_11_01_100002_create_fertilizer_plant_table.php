<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fertilizer_plant', function (Blueprint $table) {
            $table->foreignId('plant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fertilizer_id')->constrained()->cascadeOnDelete();
            $table->text('usage_notes')->nullable();
            $table->string('dosage_text')->nullable();
            $table->timestamps();
            $table->unique(['plant_id', 'fertilizer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fertilizer_plant');
    }
};
