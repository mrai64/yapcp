<?php

/**
 * Used to apply into an empty contestJury a previuos filled contestJury
 *
 * @see https://github.com/mrai64/yapcp/issues/71
 *
 */

use App\Actions\Yapcp\ApplyJuryFromJuryAction;
use App\Models\Contest;
use App\Models\ContestJury;
use App\Models\ContestSection;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserRole;

beforeEach(function (): void {
    $this->organization = Organization::factory()->create();
    $this->contest = Contest::factory()->create([
        'organization_id' => $this->organization->id,
        'day_3_jury_opening' => now()->addDays(2),
        'day_4_jury_closing' => now()->addDays(10),
    ]);
    $this->fromSection = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'A',
        'name_en' => 'Open Color',
    ]);
    $this->toSection = ContestSection::factory()->create([
        'contest_id' => $this->contest->id,
        'code' => 'B',
        'name_en' => 'Open Monochrome',
    ]);
});

it('copies all jury members from one section to another in the same contest without duplicating user roles', function (): void {
    $president = User::factory()->create();
    $juror = User::factory()->create();

    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->fromSection->id,
        'user_id' => $president->id,
        'is_president' => true,
        'qualify' => 'EFIAP/g',
    ]);
    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->fromSection->id,
        'user_id' => $juror->id,
        'is_president' => false,
        'qualify' => 'AFIAP',
    ]);

    // Pre-existing role for the president, missing role for the second juror
    UserRole::create([
        'user_id' => $president->id,
        'role' => UserRole::JUROR,
        'contest_id' => $this->contest->id,
        'role_opening' => $this->contest->day_3_jury_opening,
        'role_closing' => $this->contest->day_4_jury_closing,
    ]);

    $result = app(ApplyJuryFromJuryAction::class)->execute($this->toSection, $this->fromSection);

    expect($result->id)->toBe($this->toSection->id);

    $this->assertDatabaseHas('contest_juries', [
        'contest_id' => $this->contest->id,
        'section_id' => $this->toSection->id,
        'user_id' => $president->id,
        'is_president' => true,
        'qualify' => 'EFIAP/g',
        'deleted_at' => null,
    ]);
    $this->assertDatabaseHas('contest_juries', [
        'contest_id' => $this->contest->id,
        'section_id' => $this->toSection->id,
        'user_id' => $juror->id,
        'is_president' => false,
        'qualify' => 'AFIAP',
        'deleted_at' => null,
    ]);

    expect(
        UserRole::query()
            ->where('user_id', $president->id)
            ->where('role', UserRole::JUROR)
            ->where('contest_id', $this->contest->id)
            ->count()
    )->toBe(1);

    expect(
        UserRole::query()
            ->where('user_id', $juror->id)
            ->where('role', UserRole::JUROR)
            ->where('contest_id', $this->contest->id)
            ->count()
    )->toBe(1);
});

it('skips jurors already registered in the target section without overwriting them', function (): void {
    $existingJuror = User::factory()->create();
    $newJuror = User::factory()->create();

    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->fromSection->id,
        'user_id' => $existingJuror->id,
        'is_president' => true,
        'qualify' => 'Source Qualify',
    ]);
    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->fromSection->id,
        'user_id' => $newJuror->id,
        'is_president' => false,
        'qualify' => 'New Juror Qualify',
    ]);

    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->toSection->id,
        'user_id' => $existingJuror->id,
        'is_president' => false,
        'qualify' => 'Existing Target Qualify',
    ]);

    app(ApplyJuryFromJuryAction::class)->execute($this->toSection, $this->fromSection);

    $this->assertDatabaseHas('contest_juries', [
        'section_id' => $this->toSection->id,
        'user_id' => $existingJuror->id,
        'is_president' => false,
        'qualify' => 'Existing Target Qualify',
    ]);
    $this->assertDatabaseHas('contest_juries', [
        'section_id' => $this->toSection->id,
        'user_id' => $newJuror->id,
        'is_president' => false,
        'qualify' => 'New Juror Qualify',
    ]);
    expect(ContestJury::where('section_id', $this->toSection->id)->count())->toBe(2);
});

it('does nothing and exits when all jurors are already registered or source section is empty', function (): void {
    $juror = User::factory()->create();

    // Empty source section
    app(ApplyJuryFromJuryAction::class)->execute($this->toSection, $this->fromSection);
    expect(ContestJury::where('section_id', $this->toSection->id)->count())->toBe(0);

    // Same juror already registered in both sections
    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->fromSection->id,
        'user_id' => $juror->id,
        'is_president' => true,
        'qualify' => 'Source Qualify',
    ]);
    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->toSection->id,
        'user_id' => $juror->id,
        'is_president' => false,
        'qualify' => 'Target Qualify',
    ]);

    app(ApplyJuryFromJuryAction::class)->execute($this->toSection, $this->fromSection);

    expect(ContestJury::where('section_id', $this->toSection->id)->count())->toBe(1);
    $this->assertDatabaseHas('contest_juries', [
        'section_id' => $this->toSection->id,
        'user_id' => $juror->id,
        'is_president' => false,
        'qualify' => 'Target Qualify',
    ]);
});

it('restores a soft-deleted juror in the target section when copying', function (): void {
    $juror = User::factory()->create();

    ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->fromSection->id,
        'user_id' => $juror->id,
        'is_president' => true,
        'qualify' => 'Restored President',
    ]);

    $trashedTarget = ContestJury::create([
        'contest_id' => $this->contest->id,
        'section_id' => $this->toSection->id,
        'user_id' => $juror->id,
        'is_president' => false,
        'qualify' => 'Old Qualify',
    ]);
    $trashedTarget->delete();

    app(ApplyJuryFromJuryAction::class)->execute($this->toSection, $this->fromSection);

    $this->assertDatabaseHas('contest_juries', [
        'id' => $trashedTarget->id,
        'section_id' => $this->toSection->id,
        'user_id' => $juror->id,
        'is_president' => true,
        'qualify' => 'Restored President',
        'deleted_at' => null,
    ]);
});

it('throws an InvalidArgumentException when sections belong to different contests', function (): void {
    $otherContest = Contest::factory()->create([
        'organization_id' => $this->organization->id,
    ]);
    $otherSection = ContestSection::factory()->create([
        'contest_id' => $otherContest->id,
        'code' => 'C',
        'name_en' => 'Nature',
    ]);

    expect(fn () => app(ApplyJuryFromJuryAction::class)->execute($this->toSection, $otherSection))
        ->toThrow(InvalidArgumentException::class);
});
