<?php

/**
 * no seeder for contest catalog page
 */

namespace Database\Seeders;

use App\Models\ContestCatalogPage;
use Illuminate\Database\Seeder;

class ContestCatalogPageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ContestCatalogPage::factory()->create();
    }
}
