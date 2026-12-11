<?php

/**
 * To copy from contest to contest the contestAward set,
 * exchanging contest_id in record
 *
 */

namespace App\Actions\Yapcp;

use App\Models\Contest;
use App\Models\ContestAward;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApplyAwardFromContestToContestAction
{
    /**
     * Copy all contest award from one contest to another contest
     *   within the same circuit
     */
    public function execute(Contest $toContest, Contest $fromContest): Contest
    {
        // contest must be in the same circuit
        if ($toContest->circuit_id === null || $fromContest->circuit_id === null) {
            throw new InvalidArgumentException('Both contests must belong to the same circuit.');
        }
        if ($toContest->circuit_id !== $fromContest->circuit_id) {
            throw new InvalidArgumentException('Both contests must belong to the same circuit.');
        }
        // not the same contest
        if ($toContest->is($fromContest)) {
            return $toContest;
        }
        //
        $fromAwards = ContestAward::query()
            ->where('contest_id', $fromContest->contest_id)
            ->whereNotNull('section_id')
            ->get();
        //
        if ($fromAwards->isEmpty()) {
            return $toContest;
        }
        //
        return DB::transaction(function () use ($toContest, $fromAwards): Contest {
            //
            $existingAwardsByAwardCode = ContestAward::withTrashed()
                ->where('contest_id', $toContest->id)
                ->whereNotNull('section_id')
                ->get()
                ->KeyBy('award_code');
            //
            foreach ($fromAwards as $fromAward) {
                $existingAward = $existingAwardsByAwardCode->get($fromAward->award_code);
                if ($existingAward !== null) {
                    // found
                    if (! $existingAward->trashed()) {
                        continue; // do nothing, really nothing
                    }
                    // found thrashed
                    $existingAward->restore();
                    $existingAward->update([
                        'contest_id'     => $toContest->contest_id,
                        'section_id'     => $fromAward->section_id,
                        'award_code'     => $fromAward->award_code,
                        'section_code'   => $fromAward->section_code,
                        'award_name'     => $fromAward->award_name,
                        'is_award'       => $fromAward->is_award,
                        // winner_work_id
                        // winner_user_id
                        // winner_name
                        // citation
                        // created_at
                        // updated_at
                        // deleted_at
                    ]);
                } else {
                    // missing
                    ContestAward::create([
                        'contest_id'     => $toContest->contest_id,
                        'section_id'     => $fromAward->section_id,
                        'award_code'     => $fromAward->award_code,
                        'section_code'   => $fromAward->section_code,
                        'award_name'     => $fromAward->award_name,
                        'is_award'       => $fromAward->is_award,
                        // winner_work_id
                        // winner_user_id
                        // winner_name
                        // citation
                        // created_at
                        // updated_at
                        // deleted_at
                    ]);
                }
            }
            return $toContest->load('contestAwards');
        });
    }
}
