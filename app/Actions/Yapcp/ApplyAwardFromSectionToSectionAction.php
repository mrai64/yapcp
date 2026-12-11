<?php

/**
 * To copy from section to section the contestAward set, exchanging
 * section_code in award_code
 *
 */

namespace App\Actions\Yapcp;

use App\Models\ContestAward;
use App\Models\ContestSection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApplyAwardFromSectionToSectionAction
{
    /**
     * Copy all contest awards from one ContestSection to another ContesSection
     * within the same contest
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
        $fromAwards = ContestAward::query()
            ->where('section_id', $fromSection->id)
            ->get();
        // empty set
        if ($fromAwards->isEmpty()) {
            return $toSection;
        }
        // do
        return DB::transaction(function () use ($toSection, $fromAwards): ContestSection {
            $contest = $toSection->contest;
            $existingAwardsByAwardCode = ContestAward::withTrashed()
                ->where('section_id', $toSection->id)
                ->get()
                ->keyBy('award_code');
            // the loop
            foreach ($fromAwards as $fromAward) {
                $existingAward = $existingAwardsByAwardCode->get($fromAward->award_code);
                // found / not found
                if ($existingAward !== null) {
                    if (! $existingAward->trashed()) {
                        continue;
                    }
                    $existingAward->restore();
                    $existingAward->update([
                        'contest_id'            => $toSection->contest_id,
                        'section_id'            => $toSection->id,
                        'section_code'          => $toSection->code,
                        //
                        'award_code'            => str_ireplace($fromAward->section_code, $toSection->code, $fromAward->award_code),
                        'award_name'            => $fromAward->award_name,
                        'is_award'              => $fromAward->is_award,
                        // winner_work_id
                        // winner_user_id
                        // winner_name
                        // citation
                    ]);
                } else {
                    ContestAward::create([
                        'contest_id'            => $toSection->contest_id,
                        'section_id'            => $toSection->id,
                        'section_code'          => $toSection->code,
                        'award_code'            => str_ireplace($fromAward->section_code, $toSection->code, $fromAward->award_code),
                        'award_name'            => $fromAward->award_name,
                        'is_award'              => $fromAward->is_award,
                        // winner_work_id
                        // winner_user_id
                        // winner_name
                        // citation
                    ]);
                }
            }

            return $toSection->load('contestAwards');
        });
    }
}
