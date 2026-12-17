<?php

use App\Jobs\WriteContestCatalogPagesJob;
use App\Models\Contest;
use App\Models\ContestCatalogPage;
use App\Models\ContestCatalogPagesLayoutSet;
use Illuminate\Support\Facades\Storage;

function seedLayoutSetsForCatalogJob(): void
{
    $layouts = [
        ['_base', 'resources/catalog/pages/_base.part.html', 'Outer 1 - build page'],
        ['_viewer', 'resources/catalog/pages/_viewer.part.html', 'Outer 2 - viewer page'],
        ['blank', 'resources/catalog/pages/blank.part.html', 'Empty Page - separator'],
        ['competition-cover', 'resources/catalog/pages/competition-cover.part.html', 'Cover Page'],
        ['section-cover', 'resources/catalog/pages/section-cover.part.html', 'Cover Page'],
        ['image-centered', 'resources/catalog/pages/image-centered.part.html', 'Image Admit Page'],
        ['image-left-caption', 'resources/catalog/pages/image-left-caption.part.html', 'Image Admit Page'],
        ['image-top-caption', 'resources/catalog/pages/image-top-caption.part.html', 'Image Admit Page'],
        ['book_page', 'resources/catalog/pages/book_page.part.html', 'Book Text Page'],
        ['winner_name', 'resources/catalog/pages/winner_name.part.html', 'Winner Name Page'],
        ['winner_work', 'resources/catalog/pages/winner_work.part.html', 'Winner Image Page'],
    ];

    foreach ($layouts as [$layoutType, $path, $title]) {
        ContestCatalogPagesLayoutSet::create([
            'layout_type' => $layoutType,
            'template_file_path' => $path,
            'title_en' => $title,
        ]);
    }
}

it('copies layout templates from ContestCatalogPagesLayoutSet and writes page 1.html and its DB record', function () {
    Storage::fake('public');
    seedLayoutSetsForCatalogJob();

    $contest = Contest::factory()->create([
        'name_en' => 'International Salon 2026',
        'lang_local' => 'it',
    ]);

    WriteContestCatalogPagesJob::dispatchSync($contest);

    $disk = Storage::disk('public');

    $disk->assertExists("contests/{$contest->id}/catalog/css/catalog.css");
    $disk->assertExists("contests/{$contest->id}/catalog/css/viewer.css");
    $disk->assertExists("contests/{$contest->id}/catalog/js/catalog-viewer.js");

    $disk->assertExists("contests/{$contest->id}/_template/_base.part.html");
    $disk->assertExists("contests/{$contest->id}/_template/_viewer.part.html");
    $disk->assertExists("contests/{$contest->id}/_template/blank.part.html");
    $disk->assertExists("contests/{$contest->id}/_template/competition-cover.part.html");
    $disk->assertExists("contests/{$contest->id}/_template/section-cover.part.html");
    $disk->assertExists("contests/{$contest->id}/_template/image-centered.part.html");
    $disk->assertExists("contests/{$contest->id}/_template/image-left-caption.part.html");
    $disk->assertExists("contests/{$contest->id}/_template/image-top-caption.part.html");

    expect($disk->exists("contests/{$contest->id}/_template/book_page.part.html"))->toBeFalse()
        ->and($disk->exists("contests/{$contest->id}/_template/winner_name.part.html"))->toBeFalse()
        ->and($disk->exists("contests/{$contest->id}/_template/winner_work.part.html"))->toBeFalse();

    $pagePath = "contests/{$contest->id}/catalog/1.html";
    $disk->assertExists($pagePath);

    $pageHtml = $disk->get($pagePath);
    expect($pageHtml)
        ->toContain('<html lang="it">')
        ->toContain('<title>International Salon 2026</title>')
        ->toContain("/storage/contests/{$contest->id}/catalog/css/catalog.css")
        ->toContain('<div class="blank-page" aria-label="Pagina vuota"></div>')
        ->not->toContain('[[ content ]]')
        ->not->toContain('[[ catalogId ]]');

    $this->assertDatabaseHas(ContestCatalogPage::TABLENAME, [
        'contest_id' => $contest->id,
        'page' => 1,
        'layout_type' => 'blank',
        'title' => 'Empty Page - separator',
        'deleted_at' => null,
    ]);
});

it('overwrites page 1.html and updates existing page 1 record without overwriting non-empty templates', function () {
    Storage::fake('public');
    seedLayoutSetsForCatalogJob();

    $contest = Contest::factory()->create([
        'name_en' => 'Updated Contest Title',
        'lang_local' => 'en',
    ]);

    $disk = Storage::disk('public');
    $disk->makeDirectory("contests/{$contest->id}/catalog/css");
    $disk->put("contests/{$contest->id}/catalog/css/catalog.css", '/* custom */');
    $disk->makeDirectory("contests/{$contest->id}/_template");
    $disk->put("contests/{$contest->id}/_template/_base.part.html", '<html lang="[[ locale ]]"><title>[[ title ]]</title><main>[[ content ]]</main></html>');
    $disk->put("contests/{$contest->id}/_template/blank.part.html", '<div class="custom-blank"></div>');
    $disk->put("contests/{$contest->id}/catalog/1.html", 'old content');

    $existingPage = ContestCatalogPage::create([
        'contest_id' => $contest->id,
        'page' => 1,
        'layout_type' => 'competition-cover',
        'title' => 'Old Title',
        'author_name' => 'Someone',
    ]);
    $existingPage->delete();

    WriteContestCatalogPagesJob::dispatchSync($contest);

    expect($disk->get("contests/{$contest->id}/catalog/css/catalog.css"))->toBe('/* custom */')
        ->and($disk->exists("contests/{$contest->id}/_template/section-cover.part.html"))->toBeFalse()
        ->and($disk->get("contests/{$contest->id}/catalog/1.html"))
        ->toBe('<html lang="en"><title>Updated Contest Title</title><main><div class="custom-blank"></div></main></html>');

    $this->assertDatabaseCount(ContestCatalogPage::TABLENAME, 1);
    $this->assertDatabaseHas(ContestCatalogPage::TABLENAME, [
        'id' => $existingPage->id,
        'contest_id' => $contest->id,
        'page' => 1,
        'layout_type' => 'blank',
        'title' => 'Empty Page - separator',
        'author_name' => null,
        'deleted_at' => null,
    ]);
});
