<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_fertilizers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('composition')->nullable();
            $table->text('application_notes')->nullable();
            $table->text('safety_notes')->nullable();
            $table->string('use_period')->nullable();
            $table->text('suitable_for')->nullable();
            $table->string('frequency')->nullable();
            $table->string('source_url')->nullable();
            $table->timestamps();
        });

        Schema::create('catalog_plants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('scientific_name')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('watering_interval_days')->default(7);
            $table->unsignedSmallInteger('watering_interval_warm')->nullable();
            $table->unsignedSmallInteger('watering_interval_cold')->nullable();
            $table->string('light')->nullable();
            $table->string('humidity')->nullable();
            $table->text('soil')->nullable();
            $table->text('fertilizer')->nullable();
            $table->text('pet_safety')->nullable();
            $table->string('source_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_plants');
        Schema::dropIfExists('catalog_fertilizers');
    }
};
