<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fertilizers', function (Blueprint $table): void {
            $table->string('category')->default('fertilizer')->after('user_id');
            $table->string('item_type')->nullable()->after('name');
            $table->string('ph')->nullable()->after('composition');
            $table->string('drainage')->nullable()->after('ph');
            $table->text('notes')->nullable()->after('safety_notes');
            $table->index(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('fertilizers', function (Blueprint $table): void {
            $table->dropIndex(['fertilizers_user_id_category_index']);
            $table->dropColumn(['category', 'item_type', 'ph', 'drainage', 'notes']);
        });
    }
};
