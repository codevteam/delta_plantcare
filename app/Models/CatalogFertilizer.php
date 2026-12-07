<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'composition', 'application_notes', 'safety_notes', 'use_period', 'suitable_for', 'frequency', 'source_url'])]
class CatalogFertilizer extends Model
{
    protected $table = 'catalog_fertilizers';
}
