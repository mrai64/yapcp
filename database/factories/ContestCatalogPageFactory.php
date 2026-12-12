<?php

/**
 * no factory for contest catalog page
 *
 */

namespace Database\Factories;

use App\Models\Contest;
use App\Models\ContestAward;
use App\Models\ContestSection;
use App\Models\ContestCatalogPage;
use App\Models\ContestCatalogPagesLayoutSet;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContestCatalogPage>
 */
class ContestCatalogPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var Contest $contest */
        $contest = Contest::inRandomOrder()->first() ?? Contest::factory()->create();
        /** @var ContestSection $section */
        $section = $contest->contestSections()->inRandomOrder()->first()
            ?? ContestSection::factory()->create(['contest_id' => $contest->id]);
        /** @var ContestAward $award */
        $award = $contest->contestAwards()->inRandomOrder()->first()
            ?? ContestAward::factory()->create(['contest_id' => $contest->id]);
        /** @var ContestCatalogPagesLayoutSet $layoutType */
        $layoutType = ContestCatalogPagesLayoutSet::factory()->create();
        /** @var Country $countryId */
        $countryId = Country::inRandomOrder()->first() ?? Country::factory()->create();
        // payload
        // country_id   char 3
        // author_name  varchar 255
        // title        varchar 255
        // subtitle     varchar 255
        // image_path   varchar 255
        // description  test
        return [
            // id
            'contest_id'          => $contest->id,
            'contest_section_id'  => $section->id,
            'contest-work_id'     => fake()->uuid(),
            'contest_award_id'    => $award->id,
            'page'                => fake()->randomNumber(999, false),
            'layout_type'         => $layoutType->layout_type,
            'country_id'          => $countryId->id,
            'author_name'         => fake()->firstName() . ', ' . fake()->lastName(),
            'title'               => fake()->sentence(8, true),
            'subtitle'            => fake()->sentence(8, true),
            'image_path'          => fake()->filePath(),
            'description'         => fake()->sentence(22, true),
            // created_at
            // updated_at
            // deleted_at
        ];
    }
}
