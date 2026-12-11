<?php

/**
 * Copy contest awards from one contest to another within the same circuit.
 */

namespace App\Actions\Yapcp;

use App\Models\Contest;
use App\Models\ContestAward;
use App\Models\ContestSection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApplyAwardFromContestToContestAction
{
    /**
     * Copy all awards from one contest to another within the same circuit.
     */
    public function execute(Contest $toContest, Contest $fromContest): Contest
    {
        if (
            $toContest->circuit_id === null
            || $fromContest->circuit_id === null
            || $toContest->circuit_id !== $fromContest->circuit_id
        ) {
            throw new InvalidArgumentException('Both contests must belong to the same circuit.');
        }

        if ($toContest->is($fromContest)) {
            return $toContest;
        }

        $fromAwards = ContestAward::query()
            ->where('contest_id', $fromContest->id)
            ->get();

        if ($fromAwards->isEmpty()) {
            return $toContest;
        }

        $toSectionsByCode = ContestSection::query()
            ->where('contest_id', $toContest->id)
            ->get()
            ->keyBy('code');

        return DB::transaction(function () use ($toContest, $fromAwards, $toSectionsByCode): Contest {
            $existingAwardsByAwardCode = ContestAward::withTrashed()
                ->where('contest_id', $toContest->id)
                ->get()
                ->keyBy('award_code');

            foreach ($fromAwards as $fromAward) {
                $sectionId = null;
                if ($fromAward->section_id !== null) {
                    $toSection = $toSectionsByCode->get($fromAward->section_code);
                    if ($toSection === null) {
                        throw new InvalidArgumentException(
                            "The target contest does not have section {$fromAward->section_code}."
                        );
                    }
                    $sectionId = $toSection->id;
                }

                $attributes = [
                    'contest_id' => $toContest->id,
                    'section_id' => $sectionId,
                    'section_code' => $fromAward->section_code,
                    'award_code' => $fromAward->award_code,
                    'award_name' => $fromAward->award_name,
                    'is_award' => $fromAward->is_award,
                ];

                $existingAward = $existingAwardsByAwardCode->get($fromAward->award_code);
                if ($existingAward !== null) {
                    if (! $existingAward->trashed()) {
                        continue;
                    }

                    $existingAward->restore();
                    $existingAward->update($attributes);
                    continue;
                }

                ContestAward::create($attributes);
            }

            return $toContest->load('contestAwards');
        });
    }
}
