<?php

/**
 * Action required from organization when in a
 * Contest Design a Jury in a ContestSection
 * must be copied from an existing ContestSection jury.
 *
 */

namespace App\Actions\Yapcp;

use App\Models\ContestJury;
use App\Models\ContestSection;
use App\Models\UserRole;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApplyJuryFromJuryAction
{
    /**
     * Copy all jury members from one ContestSection to another ContestSection
     * within the same contest, skipping jurors already registered in the target section.
     */
    public function execute(ContestSection $toSection, ContestSection $fromSection): ContestSection
    {
        // sections must be in the same Contest
        if ($toSection->contest_id !== $fromSection->contest_id) {
            throw new InvalidArgumentException('Both sections must belong to the same contest.');
        }
        // when they are the same
        if ($toSection->is($fromSection)) {
            return $toSection;
        }
        // pick
        $fromJuries = ContestJury::query()
            ->where('section_id', $fromSection->id)
            ->get();
        // don't copy empty jury
        if ($fromJuries->isEmpty()) {
            return $toSection;
        }

        return DB::transaction(function () use ($toSection, $fromJuries): ContestSection {
            $contest = $toSection->contest;

            $existingJuriesByUserId = ContestJury::withTrashed()
                ->where('section_id', $toSection->id)
                ->get()
                ->keyBy('user_id');

            foreach ($fromJuries as $fromJury) {
                $existingJury = $existingJuriesByUserId->get($fromJury->user_id);

                if ($existingJury !== null) {
                    if (! $existingJury->trashed()) {
                        continue;
                    }

                    $existingJury->restore();
                    $existingJury->update([
                        'contest_id' => $toSection->contest_id,
                        'is_president' => $fromJury->is_president,
                        'qualify' => $fromJury->qualify,
                    ]);
                } else {
                    ContestJury::create([
                        'contest_id' => $toSection->contest_id,
                        'section_id' => $toSection->id,
                        'user_id' => $fromJury->user_id,
                        'is_president' => $fromJury->is_president,
                        'qualify' => $fromJury->qualify,
                    ]);
                }

                $this->ensureJurorRole(
                    userId: $fromJury->user_id,
                    contestId: $toSection->contest_id,
                    roleOpening: $contest->day_3_jury_opening,
                    roleClosing: $contest->day_4_jury_closing,
                );
            }

            return $toSection->load('contestJuries');
        });
    }

    /**
     * Ensure the user has an active juror role for the contest without duplicating existing roles.
     */
    private function ensureJurorRole(
        string $userId,
        string $contestId,
        CarbonInterface $roleOpening,
        CarbonInterface $roleClosing,
    ): void {
        $existingRole = UserRole::query()
            ->where('user_id', $userId)
            ->where('role', UserRole::JUROR)
            ->where('contest_id', $contestId)
            ->first();

        if ($existingRole === null) {
            UserRole::create([
                'user_id' => $userId,
                'role' => UserRole::JUROR,
                'organization_id' => null,
                'contest_id' => $contestId,
                'federation_id' => null,
                'role_opening' => $roleOpening, // datetime
                'role_closing' => $roleClosing, // datetime
            ]);

            return;
        }

        if ($existingRole->role_closing->lt($roleClosing)) {
            $existingRole->update([
                'role_opening' => $roleOpening,
                'role_closing' => $roleClosing,
            ]);
        }
    }
}
