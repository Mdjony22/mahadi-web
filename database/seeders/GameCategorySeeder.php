<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GameCategory;
use App\Models\Game;
use Illuminate\Support\Facades\DB;

class GameCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'key' => 'hot',
                'name_en' => 'Hot',
                'name_bn' => 'হট গেম',
                'icon' => '<i class="fa-solid fa-fire text-rose-500"></i>',
                'sort_order' => 1,
                'display_mode' => 'games',
                'is_active' => true,
            ],
            [
                'key' => 'sports',
                'name_en' => 'Sports',
                'name_bn' => 'স্পোর্টস',
                'icon' => '<i class="fa-solid fa-futbol text-emerald-400"></i>',
                'sort_order' => 2,
                'display_mode' => 'games',
                'is_active' => true,
            ],
            [
                'key' => 'casino',
                'name_en' => 'Casino',
                'name_bn' => 'ক্যাসিনো',
                'icon' => '<i class="fa-solid fa-dice text-purple-400"></i>',
                'sort_order' => 3,
                'display_mode' => 'providers',
                'is_active' => true,
            ],
            [
                'key' => 'slots',
                'name_en' => 'Slots',
                'name_bn' => 'স্লট',
                'icon' => '<i class="fa-solid fa-gem text-amber-400"></i>',
                'sort_order' => 4,
                'display_mode' => 'providers',
                'is_active' => true,
            ],
            [
                'key' => 'crash',
                'name_en' => 'Crash',
                'name_bn' => 'ক্র্যাশ',
                'icon' => '<i class="fa-solid fa-rocket text-cyan-400"></i>',
                'sort_order' => 5,
                'display_mode' => 'games',
                'is_active' => true,
            ],
            [
                'key' => 'table',
                'name_en' => 'Table',
                'name_bn' => 'টেবিল গেম',
                'icon' => '<i class="fa-solid fa-trophy text-yellow-400"></i>',
                'sort_order' => 6,
                'display_mode' => 'providers',
                'is_active' => true,
            ],
            [
                'key' => 'fishing',
                'name_en' => 'Fishing',
                'name_bn' => 'ফিশিং',
                'icon' => '<i class="fa-solid fa-fish text-sky-400"></i>',
                'sort_order' => 7,
                'display_mode' => 'games',
                'is_active' => true,
            ],
            [
                'key' => 'arcade',
                'name_en' => 'Arcade',
                'name_bn' => 'আর্কেড',
                'icon' => '<i class="fa-solid fa-gamepad text-pink-400"></i>',
                'sort_order' => 8,
                'display_mode' => 'games',
                'is_active' => true,
            ],
            [
                'key' => 'lottery',
                'name_en' => 'Lottery',
                'name_bn' => 'লটারি',
                'icon' => '<i class="fa-solid fa-ticket text-orange-400"></i>',
                'sort_order' => 9,
                'display_mode' => 'games',
                'is_active' => true,
            ],
        ];

        // Track legacy mappings
        $legacyKeyMap = [
            'cricket' => 'sports',
            'slot' => 'slots',
            'table-games' => 'table',
            'live' => 'casino',
            'flash' => 'arcade',
        ];

        // 1. Create or update the 9 canonical categories
        $canonicalCatModels = [];
        foreach ($categories as $catData) {
            $cat = GameCategory::withTrashed()->updateOrCreate(
                ['key' => $catData['key']],
                [
                    'name_en' => $catData['name_en'],
                    'name_bn' => $catData['name_bn'],
                    'icon' => $catData['icon'],
                    'sort_order' => $catData['sort_order'],
                    'display_mode' => $catData['display_mode'],
                    'is_active' => true,
                    'deleted_at' => null,
                ]
            );
            $canonicalCatModels[$catData['key']] = $cat;
        }

        // 2. Remap games from legacy categories into the new canonical categories
        foreach ($legacyKeyMap as $oldKey => $newKey) {
            $oldCat = GameCategory::where('key', $oldKey)->first();
            if ($oldCat && isset($canonicalCatModels[$newKey])) {
                Game::where('game_category_id', $oldCat->id)->update([
                    'game_category_id' => $canonicalCatModels[$newKey]->id
                ]);
            }
        }

        // 3. Remove or deactivate any non-canonical categories
        $validKeys = array_column($categories, 'key');
        GameCategory::whereNotIn('key', $validKeys)->delete();
    }
}
