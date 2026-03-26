<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Catalog;

class CatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $catalogs = [
            [
                'group' => 'assign_status',
                'key' => 'NEW',
                'value' => 'New',
                'description' => 'New assignment created',
                'sort_order' => 1,
            ],
            [
                'group' => 'assign_status',
                'key' => 'ASSIGNED',
                'value' => 'Assigned',
                'description' => 'Assignment assigned to driver',
                'sort_order' => 2,
            ],
            [
                'group' => 'assign_status',
                'key' => 'DELIVERED',
                'value' => 'Delivered',
                'description' => 'Assignment successfully delivered',
                'sort_order' => 3,
            ],
            [
                'group' => 'assign_status',
                'key' => 'RETURNED',
                'value' => 'Returned',
                'description' => 'Assignment returned or failed delivery',
                'sort_order' => 4,
            ],
        ];

        foreach ($catalogs as $catalog) {
            Catalog::updateOrCreate(
                ['group' => $catalog['group'], 'key' => $catalog['key']],
                $catalog
            );
        }
    }
}
