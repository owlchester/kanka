<?php

use App\Models\PresetType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('preset_types')->where('id', PresetType::RELATION)->exists()) {
            DB::table('preset_types')->insert([
                'id' => PresetType::RELATION,
                'code' => 'relation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('preset_types')
            ->where('id', PresetType::RELATION)
            ->where('code', 'relation')
            ->delete();
    }
};
