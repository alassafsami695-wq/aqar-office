<?php

namespace Database\Seeders;

use App\Models\PropertyType;
use Illuminate\Database\Seeder;

class PropertyTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['شقة', 'Apartment', 'apartment', 'building-office'],
            ['منزل / فيلا', 'House / Villa', 'house', 'home-modern'],
            ['أرض', 'Land', 'land', 'squares-2x2'],
            ['محل تجاري', 'Commercial Shop', 'commercial', 'shopping-bag'],
            ['مكتب', 'Office', 'office', 'briefcase'],
            ['مستودع', 'Warehouse', 'warehouse', 'archive-box'],
            ['مزرعة', 'Farm', 'farm', 'sun'],
            ['بناء / عمارة كاملة', 'Whole Building', 'building', 'building-library'],
            ['استوديو', 'Studio', 'studio', 'home'],
        ];

        foreach ($types as $i => [$ar, $en, $slug, $icon]) {
            PropertyType::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name_ar' => $ar,
                    'name_en' => $en,
                    'icon' => $icon,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
