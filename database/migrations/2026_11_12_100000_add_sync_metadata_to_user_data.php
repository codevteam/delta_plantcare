<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** @var list<string> */
    private array $userTables = [
        'plants', 'fertilizers', 'care_rules', 'care_tasks', 'user_settings',
    ];

    public function up(): void
    {
        foreach ($this->userTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->uuid('client_uuid')->nullable();
                $table->timestamp('client_updated_at')->nullable();
                $table->unique('client_uuid', $tableName.'_client_uuid_unique');
            });
        }

        foreach (['care_rules', 'care_tasks'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        Schema::table('fertilizer_plant', function (Blueprint $table): void {
            $table->uuid('client_uuid')->nullable();
            $table->timestamp('client_updated_at')->nullable();
            $table->softDeletes();
            $table->unique('client_uuid', 'fertilizer_plant_client_uuid_unique');
        });

        $this->backfillRecords();
    }

    public function down(): void
    {
        Schema::table('fertilizer_plant', function (Blueprint $table): void {
            $table->dropUnique('fertilizer_plant_client_uuid_unique');
            $table->dropSoftDeletes();
            $table->dropColumn(['client_uuid', 'client_updated_at']);
        });

        foreach (['care_rules', 'care_tasks'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }

        foreach ($this->userTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropUnique($tableName.'_client_uuid_unique');
                $table->dropColumn(['client_uuid', 'client_updated_at']);
            });
        }
    }

    private function backfillRecords(): void
    {
        foreach ($this->userTables as $tableName) {
            DB::table($tableName)->select(['id', 'created_at', 'updated_at'])->orderBy('id')->eachById(function (object $record) use ($tableName): void {
                DB::table($tableName)->where('id', $record->id)->update([
                    'client_uuid' => (string) Str::uuid(),
                    'client_updated_at' => $record->updated_at ?? $record->created_at ?? now(),
                ]);
            });
        }

        DB::table('fertilizer_plant')->get()->each(function (object $record): void {
            DB::table('fertilizer_plant')
                ->where('plant_id', $record->plant_id)
                ->where('fertilizer_id', $record->fertilizer_id)
                ->update([
                    'client_uuid' => (string) Str::uuid(),
                    'client_updated_at' => $record->updated_at ?? $record->created_at ?? now(),
                ]);
        });
    }
};
