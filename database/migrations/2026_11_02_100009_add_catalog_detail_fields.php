<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['use_period' => 'string', 'suitable_for' => 'text', 'frequency' => 'string', 'source_url' => 'string'] as $column => $type) {
            if (! Schema::hasColumn('catalog_fertilizers', $column)) {
                Schema::table('catalog_fertilizers', fn (Blueprint $table) => $table->{$type}($column)->nullable());
            }
        }
        foreach (['watering_interval_warm' => 'unsignedSmallInteger', 'watering_interval_cold' => 'unsignedSmallInteger', 'light' => 'string', 'humidity' => 'string', 'soil' => 'text', 'fertilizer' => 'text', 'pet_safety' => 'text', 'source_url' => 'string'] as $column => $type) {
            if (! Schema::hasColumn('catalog_plants', $column)) {
                Schema::table('catalog_plants', fn (Blueprint $table) => $table->{$type}($column)->nullable());
            }
        }
    }

    public function down(): void
    {
        Schema::table('catalog_plants', fn (Blueprint $table) => $table->dropColumn(['watering_interval_warm', 'watering_interval_cold', 'light', 'humidity', 'soil', 'fertilizer', 'pet_safety', 'source_url']));
        Schema::table('catalog_fertilizers', fn (Blueprint $table) => $table->dropColumn(['use_period', 'suitable_for', 'frequency', 'source_url']));
    }
};
