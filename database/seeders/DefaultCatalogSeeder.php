<?php

namespace Database\Seeders;

use App\Models\CatalogFertilizer;
use App\Models\CatalogPlant;
use Illuminate\Database\Seeder;

class DefaultCatalogSeeder extends Seeder
{
    public static function seedCatalog(): void
    {
        foreach ([
            ['name' => 'کود عمومی متعادل', 'composition' => 'NPK — طبق برچسب سازنده', 'application_notes' => 'فقط طبق دستور روی بسته‌بندی مصرف شود.', 'safety_notes' => 'دور از دسترس کودک و حیوان خانگی نگهداری شود.'],
            ['name' => 'کود مخصوص گیاهان سبز', 'composition' => 'NPK مخصوص گیاهان برگ‌دار', 'application_notes' => 'مقدار و فاصله مصرف را از برچسب وارد کنید.', 'safety_notes' => 'از حدس‌زدن دوز خودداری کنید.'],
            ['name' => 'کود کاکتوس و ساکولنت', 'composition' => 'ترکیب مخصوص کاکتوس و ساکولنت', 'application_notes' => 'برنامه مصرف را با شرایط واقعی گیاه تطبیق دهید.', 'safety_notes' => 'طبق برچسب سازنده مصرف شود.'],
        ] as $data) {
            CatalogFertilizer::firstOrCreate(['name' => $data['name']], $data);
        }

        foreach ([
            ['name' => 'پتوس', 'scientific_name' => 'Epipremnum aureum'],
            ['name' => 'سانسوریا', 'scientific_name' => 'Dracaena trifasciata'],
            ['name' => 'زاموفیلیا', 'scientific_name' => 'Zamioculcas zamiifolia'],
            ['name' => 'فیکوس الاستیکا', 'scientific_name' => 'Ficus elastica'],
            ['name' => 'برگ انجیری', 'scientific_name' => 'Monstera deliciosa'],
            ['name' => 'اسپاتی‌فیلوم', 'scientific_name' => 'Spathiphyllum'],
        ] as $data) {
            CatalogPlant::firstOrCreate(['name' => $data['name']], $data + ['notes' => 'نمونه آماده؛ شرایط واقعی گیاه و خاک را بررسی کنید.', 'watering_interval_days' => 7]);
        }
    }

    public function run(): void
    {
        self::seedCatalog();
    }
}
