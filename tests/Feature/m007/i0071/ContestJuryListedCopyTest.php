<?php

use App\Models\Contest;
use App\Models\ContestJury;
use App\Models\ContestSection;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserRole;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->organization = Organization::factory()->create();
    $this->contest = Contest::factory()->create([
        'organization_id' => $this->organization->id,
        'day_3_jury_opening' => now()->addDays(2),
        'day_4_jury_closing' => now()->addDays(10),
    ]);

    $this->member = User::factory()->create();
    UserRole::create([
        'user_id' => $this->member->id,
        'role' => 'member',
        'organization_id' => $this->organization->id,
        'role_opening' => now()->subDays(5),
        'role_closing' => now()->addDays(20),
    ]);
    $this->actingAs($this->member);
});

it('sets firstSectionWithJury to null and hides the copy action when no section has jurors', function (): void {
    $sectionA = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'A',
        'name_en' => 'Open Color',
    ]);
    $sectionB = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'B',
        'name_en' => 'Open Monochrome',
    ]);

    Livewire::test('organization.design.contest-jury.listed', ['contest' => $this->contest])
        ->assertSet('firstSectionWithJury', null)
        ->assertSee($sectionA->name_en)
        ->assertSee($sectionB->name_en)
        ->assertDontSee('Copy jury from');
});

it('finds the first section with jurors and exposes it for copying into other sections', function (): void {
    $emptyFirstSection = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'A',
        'name_en' => 'Open Color',
    ]);
    $firstFilledSection = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'B',
        'name_en' => 'Open Monochrome',
    ]);
    $anotherEmptySection = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'C',
        'name_en' => 'Nature',
    ]);

    $juror = User::factory()->create([
        'name' => 'Rossi, Mario',
    ]);

    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $firstFilledSection->id,
        'user_id' => $juror->id,
        'is_president' => true,
        'qualify' => 'EFIAP/g',
    ]);

    $component = Livewire::test('organization.design.contest-jury.listed', ['contest' => $this->contest])
        ->assertSet('firstSectionWithJury.id', $firstFilledSection->id)
        ->assertSee('Copy jury from B Open Monochrome')
        ->assertSeeHtml("applyJuryFromFirstSection('{$emptyFirstSection->id}')")
        ->assertSeeHtml("applyJuryFromFirstSection('{$anotherEmptySection->id}')")
        ->assertDontSeeHtml("applyJuryFromFirstSection('{$firstFilledSection->id}')");

    $component->call('applyJuryFromFirstSection', $anotherEmptySection->id)
        ->assertSee('Jury copied from B Open Monochrome.');

    $this->assertDatabaseHas('contest_juries', [
        'contest_id' => $this->contest->id,
        'section_id' => $anotherEmptySection->id,
        'user_id' => $juror->id,
        'is_president' => true,
        'qualify' => 'EFIAP/g',
    ]);
});

it('ignores requests targeting sections outside the contest', function (): void {
    $sourceSection = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'A',
        'name_en' => 'Open Color',
    ]);
    $juror = User::factory()->create();
    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $sourceSection->id,
        'user_id' => $juror->id,
        'is_president' => false,
        'qualify' => 'AFIAP',
    ]);

    $otherContest = Contest::factory()->create([
        'organization_id' => $this->organization->id,
    ]);
    $otherSection = ContestSection::factory()->create([
        'contest_id' => $otherContest->id,
        'code' => 'Z',
        'name_en' => 'Other Contest Section',
    ]);

    Livewire::test('organization.design.contest-jury.listed', ['contest' => $this->contest])
        ->call('applyJuryFromFirstSection', $otherSection->id);

    $this->assertDatabaseMissing('contest_juries', [
        'section_id' => $otherSection->id,
        'user_id' => $juror->id,
    ]);
});
