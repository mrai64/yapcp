<?php

/**
 * Fill the model with the template pages from application
 *   these are copied into
 * [/storage/app/public/]contests/<contestId>/_template/
 * final product must be placed into
 * [/storage/app/public/]contests/<contestId>/catalog/
 */

namespace Database\Seeders;

use App\Models\ContestCatalogPagesLayoutSet;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ContestCatalogPagesLayoutSetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Empty / Gap / Separato page
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'blank',
                'template_file_path' => 'contests/_templates/blank.blade.php',
                'title_en' => 'Empty Page - separator',
                ]);
        // Contest Cover
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'competition-cover',
                'template_file_path' => 'contests/_templates/competition-cover.blade.php',
                'title_en' => 'Cover Page',
                ]);
        // Section theme Cover
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'section-cover',
                'template_file_path' => 'contests/_templates/section-cover.blade.php',
                'title_en' => 'Cover Page',
                ]);
        // Work layout / 1 - landscape centered - image only
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'image-centered',
                'template_file_path' => 'contests/_templates/image-centered.blade.php',
                'title_en' => 'Image Admit Page',
                ]);
        // Work layout / 2 - landscape centered - image top, caption bottom
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'image-top-caption',
                'template_file_path' => 'contests/_templates/image-top-caption.blade.php',
                'title_en' => 'Image Admit Page',
                ]);
        // Work layout / 3 - portrait left - image left, caption right
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'image-left-caption',
                'template_file_path' => 'contests/_templates/image-left-caption.blade.php',
                'title_en' => 'Image Admit Page',
                ]);
        // Winner panel for winner_work
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'winner_work',
                'template_file_path' => 'contests/_templates/winner_work.blade.php',
                'title_en' => 'Winner Image Page',
                ]);
        // Winner panel for winner_name (i.e. Best Group)
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'winner_name',
                'template_file_path' => 'contests/_templates/winner_name.blade.php',
                'title_en' => 'Winner Name Page',
                ]);
        // Panel for long text, minute, others
        ContestCatalogPagesLayoutSet::factory()
            ->create([
                'layout_type' => 'book_page',
                'template_file_path' => 'contests/_templates/book_page.blade.php',
                'title_en' => 'Book Text Page',
                ]);
    }
}
