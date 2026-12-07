<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $names = [
        'خاک برگ' => 'بستر برگ‌پوسیده',
        'خاک کاکتوس' => 'بستر کاکتوس',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('catalog_soils')) {
            return;
        }

        foreach ($this->names as $oldName => $newName) {
            DB::table('catalog_soils')->where('name', $oldName)->update(['name' => $newName]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('catalog_soils')) {
            return;
        }

        foreach ($this->names as $oldName => $newName) {
            DB::table('catalog_soils')->where('name', $newName)->update(['name' => $oldName]);
        }
    }
};
