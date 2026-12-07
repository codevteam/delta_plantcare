<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $profiles = [
            'dry' => [
                'notes' => 'گیاهی کم‌آب‌خواه و مناسب گلدان؛ بین دو آبیاری اجازه دهید بخش بالایی خاک کاملاً خشک شود و آب اضافی از زهکش خارج شود.',
                'watering_interval_days' => 14, 'watering_interval_warm' => 14, 'watering_interval_cold' => 30,
                'light' => 'روشن تا آفتاب ملایم؛ از آفتاب شدید ظهر و سرمای ناگهانی محافظت شود', 'humidity' => 'کم تا متوسط؛ مه‌پاشی مداوم لازم نیست',
                'soil' => 'خاک سبک و بسیار زهکش‌دار، ترجیحاً مخلوط کاکتوس با پرلیت یا شن', 'fertilizer' => 'کود مخصوص کاکتوس یا کود کامل رقیق در فصل رشد، طبق برچسب',
                'pet_safety' => 'بسته به گونه می‌تواند سمی یا محرک باشد؛ پیش از قرار دادن کنار حیوان خانگی بررسی شود', 'source_url' => 'https://www.rhs.org.uk/plants/sansevieria/growing-guide',
            ],
            'tropical' => [
                'notes' => 'گیاهی گرمسیری؛ نور روشن و غیرمستقیم، بستر هواخور و رطوبت پایدار برای رشد بهتر لازم دارد. از آبیاری غرقابی و باد سرد پرهیز کنید.',
                'watering_interval_days' => 7, 'watering_interval_warm' => 7, 'watering_interval_cold' => 14,
                'light' => 'روشن و غیرمستقیم؛ آفتاب مستقیم می‌تواند برگ را بسوزاند', 'humidity' => 'متوسط تا زیاد؛ جریان هوا حفظ شود',
                'soil' => 'خاک غنی و هواخور با زهکشی خوب؛ ترکیب خاک گلدان، پوست درخت و پرلیت', 'fertilizer' => 'کود کامل متعادل رقیق در فصل رشد و طبق برچسب',
                'pet_safety' => 'برخی گونه‌ها در صورت خوردن برای کودک و حیوان خانگی مضرند؛ نام علمی را بررسی کنید', 'source_url' => 'https://www.rhs.org.uk/plants/epipremnum',
            ],
            'outdoor' => [
                'notes' => 'گیاهی مناسب فضای باز یا پنجرهٔ پرنور؛ نیاز آبی با دما، باد، اندازهٔ گلدان و نوع خاک تغییر می‌کند. قبل از آبیاری رطوبت خاک را بررسی کنید.',
                'watering_interval_days' => 4, 'watering_interval_warm' => 3, 'watering_interval_cold' => 10,
                'light' => 'نور زیاد تا آفتاب مستقیم ملایم، با سازگاری تدریجی', 'humidity' => 'متوسط و وابسته به شرایط محیط',
                'soil' => 'خاک حاصلخیز با زهکشی مناسب و pH متناسب با گونه', 'fertilizer' => 'کود کامل متعادل در فصل رشد، بر اساس نیاز گیاه و آزمون خاک',
                'pet_safety' => 'ایمنی گونه‌محور است؛ از خوردن برگ و میوهٔ ناشناخته جلوگیری شود', 'source_url' => 'https://extension.umn.edu/garden-and-home/houseplants',
            ],
        ];

        $dryWords = ['آلوئه', 'افوربیا', 'خرفه', 'زاموفیلیا', 'سانسوریا', 'ساکولنت', 'کاکتوس', 'لیندا', 'یوکا', 'نخل دم'];
        $outdoorWords = ['اکالیپتوس', 'جعفری', 'تاج‌خروس', 'خزامی', 'رزماری', 'ریحان', 'نعناع', 'نهال', 'آفتابگردان', 'گل رز', 'لاله', 'سنبل', 'شمعدانی', 'فلفل', 'گازانیا', 'گل کاغذی', 'گل همیشه', 'گل نرگس', 'هویج', 'کرفس', 'ویولا', 'یاس'];
        $scientificNames = [
            'آلوئه‌ورا' => 'Aloe vera', 'آنتوریوم' => 'Anthurium andraeanum', 'برگ انجیری مینیاتوری' => 'Rhaphidophora tetrasperma', 'بگونیا' => 'Begonia',
            'بامبو خوش‌شانس' => 'Dracaena sanderiana', 'پپرومیا' => 'Peperomia obtusifolia', 'پاپیتال' => 'Hedera helix', 'پالم اریکا' => 'Dypsis lutescens',
            'پالم شامادورا' => 'Chamaedorea elegans', 'پالم کنتیا' => 'Howea forsteriana', 'ترادسکانتیا' => 'Tradescantia zebrina', 'دراسنا کامپکت' => 'Dracaena deremensis',
            'دراسنا پرچمی' => 'Dracaena fragrans', 'دراسنا مارگیناتا' => 'Dracaena marginata', 'فیکوس لیراتا' => 'Ficus lyrata', 'فیکوس بنجامین' => 'Ficus benjamina',
            'فیلودندرون' => 'Philodendron hederaceum', 'کالاتیا' => 'Calathea', 'کروتون' => 'Codiaeum variegatum', 'گندمی' => 'Chlorophytum comosum',
            'گل قاشقی' => 'Peperomia obtusifolia', 'گل چمچه‌ای' => 'Spathiphyllum wallisii', 'مونسترا آدانسونی' => 'Monstera adansonii', 'مریم‌گلی' => 'Salvia officinalis',
            'ونوس حشره‌خوار' => 'Dionaea muscipula', 'یوکا' => 'Yucca elephantipes', 'آفتابگردان' => 'Helianthus annuus', 'ریحان' => 'Ocimum basilicum',
        ];

        DB::table('catalog_plants')->where('notes', 'like', 'راهنمای اولیه%')->orderBy('id')->eachById(function ($plant) use ($profiles, $dryWords, $outdoorWords, $scientificNames, $now) {
            $profile = collect($dryWords)->contains(fn ($word) => str_contains($plant->name, $word)) ? $profiles['dry'] : (collect($outdoorWords)->contains(fn ($word) => str_contains($plant->name, $word)) ? $profiles['outdoor'] : $profiles['tropical']);
            DB::table('catalog_plants')->where('id', $plant->id)->update($profile + ['scientific_name' => $scientificNames[$plant->name] ?? 'گونهٔ ثبت‌شده؛ نام علمی را با برچسب نهال یا منبع گیاه تطبیق دهید', 'updated_at' => $now]);
        });

        DB::table('catalog_fertilizers')->whereNull('source_url')->update([
            'use_period' => 'فصل رشد یا زمان نیاز واقعی گیاه؛ در زمستان و نور کم مصرف کاهش یابد',
            'suitable_for' => 'گیاهان گلدانی و باغی مطابق ترکیب و برچسب محصول',
            'frequency' => 'فقط طبق برچسب سازنده و ترجیحاً بر اساس آزمون خاک؛ از بیش‌مصرفی پرهیز شود',
            'source_url' => 'https://extension.usu.edu/yardandgarden/research/selecting-and-using-inorganic-fertilizers',
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('catalog_plants')->where('scientific_name', 'like', 'گونهٔ ثبت‌شده%')->update(['scientific_name' => null, 'notes' => 'راهنمای اولیه؛ نیاز نوری، رطوبت خاک و شرایط واقعی گیاه را بررسی کنید.', 'watering_interval_days' => 7, 'watering_interval_warm' => null, 'watering_interval_cold' => null, 'light' => null, 'humidity' => null, 'soil' => null, 'fertilizer' => null, 'pet_safety' => null, 'source_url' => null]);
    }
};
