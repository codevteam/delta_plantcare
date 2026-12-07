<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'scientific_name', 'notes', 'watering_interval_days', 'watering_interval_warm', 'watering_interval_cold', 'light', 'humidity', 'soil', 'fertilizer', 'pet_safety', 'source_url'])]
class CatalogPlant extends Model
{
    protected $table = 'catalog_plants';

    protected function casts(): array
    {
        return ['watering_interval_days' => 'integer', 'watering_interval_warm' => 'integer', 'watering_interval_cold' => 'integer'];
    }
}
