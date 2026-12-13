<?php

/**
 *
 * vendor/bin/pest tests/Feature/m007/i0465/ContestCatalogPageTest.php
 */

use App\Models\Contest;
use App\Models\ContestCatalogPage;
use App\Models\ContestCatalogPagesLayoutSet;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

it('creates a contest catalog page with its factory', function () {
    $page = ContestCatalogPage::factory()->create([
        'page' => 1, // default: 0, 1 = max() + 1
    ]);

    expect($page)
        ->toBeInstanceOf(ContestCatalogPage::class)
        ->and($page->contest_id)->not->toBeNull()
        ->and($page->layout_type)->not->toBeNull();

    $this->assertDatabaseHas(ContestCatalogPage::TABLENAME, [
        'id' => $page->id,
        'contest_id' => $page->contest_id,
        'page' => 1,
    ]);
});

it('loads the contest catalog page relations', function () {
    $contest = Contest::factory()->create();
    $layout = ContestCatalogPagesLayoutSet::factory()->create([
        'layout_type' => 'cover',
    ]);

    $page = ContestCatalogPage::factory()->create([
        'contest_id' => $contest->id,
        'layout_type' => $layout->layout_type,
        'page' => 1,
    ]);

    expect($page->contest->is($contest))->toBeTrue()
        ->and($page->layoutType->is($layout))->toBeTrue()
        ->and($contest->contestCatalogPages->contains($page))->toBeTrue();
});

it('does not allow catalog page operations by default', function () {
    $user = User::factory()->create();
    $page = ContestCatalogPage::factory()->create();

    expect(Gate::forUser($user)->allows('view', $page))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $page))->toBeFalse()
        ->and(Gate::forUser($user)->allows('delete', $page))->toBeFalse();
});

it('creates the required catalog page columns', function () {
    expect(Schema::hasTable(ContestCatalogPage::TABLENAME))->toBeTrue()
        ->and(Schema::hasColumns(ContestCatalogPage::TABLENAME, [
            'contest_id',
            'contest_section_id',
            'contest_work_id',
            'contest_award_id',
            'layout_type',
            'page',
        ]))->toBeTrue();
});

it('does not allow two pages with the same page number in a contest', function () {
    $contest = Contest::factory()->create();
    $layout = ContestCatalogPagesLayoutSet::factory()->create();

    ContestCatalogPage::factory()->create([
        'contest_id' => $contest->id,
        'layout_type' => $layout->layout_type,
        'page' => 3,
    ]);

    expect(fn () => ContestCatalogPage::factory()->create([
        'contest_id' => $contest->id,
        'layout_type' => $layout->layout_type,
        'page' => 3,
    ]))->toThrow(QueryException::class);
});
