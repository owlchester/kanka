<?php

namespace Database\Seeders;

use App\Enums\EntityTypeCode;
use App\Models\PostLayout;
use Illuminate\Database\Seeder;

// use App\Models\PostLayout;

class PostLayoutTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $layouts = ['abilities', 'assets', 'attributes', 'connection_map', 'inventory', 'character_orgs', 'quest_elements', 'location_characters', 'location_events', 'reminders', 'location_quests', 'children'];
        foreach ($layouts as $code) {
            $entity_type = null;
            if ($code == 'character_orgs') {
                $entity_type = EntityTypeCode::Character->id();
            } elseif ($code == 'quest_elements') {
                $entity_type = EntityTypeCode::Quest->id();
            } elseif (in_array($code, ['location_characters', 'location_events', 'location_quests'])) {
                $entity_type = EntityTypeCode::Location->id();
            }

            $layout = PostLayout::firstOrNew([
                'code' => $code,
            ]);
            if (! $layout->exists) {
                $layout->fill([
                    'code' => $code,
                    'entity_type_id' => $entity_type,
                ])->save();
            }
        }
    }
}
