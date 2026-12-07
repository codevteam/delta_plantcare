<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'item_type', 'composition', 'ph', 'drainage', 'notes', 'source_url'])]
class CatalogSoil extends Model
{
    public $timestamps = false;

    public function getNameAttribute($value): string
    {
        return [
            'خاک برگ' => 'بستر برگ‌پوسیده',
            'خاک کاکتوس' => 'بستر کاکتوس',
        ][$value] ?? $value;
    }
}
