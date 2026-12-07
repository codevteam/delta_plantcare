<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_soils', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('item_type')->nullable();
            $table->string('composition')->nullable();
            $table->string('ph')->nullable();
            $table->string('drainage')->nullable();
            $table->text('notes')->nullable();
            $table->string('source_url')->nullable();
        });
        DB::table('catalog_soils')->insert([
            ['name' => 'خاک برگ', 'item_type' => 'آلی', 'composition' => 'برگ‌های پوسیده و مواد آلی', 'ph' => '۶ تا ۷', 'drainage' => 'متوسط', 'notes' => 'برای گیاهان آپارتمانی با نیاز عمومی'],
            ['name' => 'خاک کاکتوس', 'item_type' => 'سبک و معدنی', 'composition' => 'ماسه، پرلیت و مواد آلی کم', 'ph' => '۶ تا ۷', 'drainage' => 'سریع', 'notes' => 'برای گیاهان گوشتی و کاکتوس‌ها'],
            ['name' => 'کوکوپیت و پرلیت', 'item_type' => 'بدون خاک', 'composition' => 'کوکوپیت و پرلیت', 'ph' => '۵٫۵ تا ۶٫۵', 'drainage' => 'سریع', 'notes' => 'بستر سبک با نیاز به تغذیه مکمل'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_soils');
    }
};
