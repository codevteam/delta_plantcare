<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $fertilizers = [
            ['name' => 'کود عمومی متعادل', 'composition' => 'NPK — طبق برچسب سازنده', 'application_notes' => 'فقط طبق دستور روی بسته‌بندی مصرف شود.', 'safety_notes' => 'دور از دسترس کودک و حیوان خانگی نگهداری شود.'],
            ['name' => 'کود مخصوص گیاهان سبز', 'composition' => 'NPK مخصوص گیاهان برگ‌دار', 'application_notes' => 'مقدار و فاصله مصرف را از برچسب وارد کنید.', 'safety_notes' => 'از حدس‌زدن دوز خودداری کنید.'],
            ['name' => 'کود کاکتوس و ساکولنت', 'composition' => 'ترکیب مخصوص کاکتوس و ساکولنت', 'application_notes' => 'برنامه مصرف را با شرایط واقعی گیاه تطبیق دهید.', 'safety_notes' => 'طبق برچسب سازنده مصرف شود.'],
        ];
        foreach ($fertilizers as $fertilizer) {
            DB::table('catalog_fertilizers')->updateOrInsert(['name' => $fertilizer['name']], $fertilizer + ['created_at' => $now, 'updated_at' => $now]);
        }

        $plants = [
            ['name' => 'پتوس', 'scientific_name' => 'Epipremnum aureum'], ['name' => 'سانسوریا', 'scientific_name' => 'Dracaena trifasciata'],
            ['name' => 'زاموفیلیا', 'scientific_name' => 'Zamioculcas zamiifolia'], ['name' => 'فیکوس الاستیکا', 'scientific_name' => 'Ficus elastica'],
            ['name' => 'برگ انجیری', 'scientific_name' => 'Monstera deliciosa'], ['name' => 'اسپاتی‌فیلوم', 'scientific_name' => 'Spathiphyllum'],
        ];
        foreach ($plants as $plant) {
            DB::table('catalog_plants')->updateOrInsert(['name' => $plant['name']], $plant + ['notes' => 'نمونه آماده؛ شرایط واقعی گیاه و خاک را بررسی کنید.', 'watering_interval_days' => 7, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        DB::table('catalog_fertilizers')->whereIn('name', ['کود عمومی متعادل', 'کود مخصوص گیاهان سبز', 'کود کاکتوس و ساکولنت'])->delete();
        DB::table('catalog_plants')->whereIn('name', ['پتوس', 'سانسوریا', 'زاموفیلیا', 'فیکوس الاستیکا', 'برگ انجیری', 'اسپاتی‌فیلوم'])->delete();
    }
};
