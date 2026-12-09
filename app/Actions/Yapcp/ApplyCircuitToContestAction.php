<?php

/**
 * Action required from organization Contest Design,
 * when an <added contest> is declared 'into a Circuit'
 * receive from circuit... a gift in values
 *
 */

namespace App\Actions\Yapcp;

use App\Models\Contest;
use App\Models\ContestSection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApplyCircuitToContestAction
{
    public function execute(Contest $toContest, Contest $fromCircuit): Contest
    {
        if (! $fromCircuit->isACircuit()) {
            // mmm wrong input?
            throw new InvalidArgumentException("2nd parm must be a Circuit");
        }

        //
        return DB::transaction(function () use ($toContest, $fromCircuit): Contest {
            // Model Contest
            $toContest->fill([
                'country_id' => $fromCircuit->country_id,
                'timezone_id' => $fromCircuit->timezone_id,
                // name_en
                // name_local
                // lang_local
                // organization_id
                'is_circuit' => false,
                'circuit_id' => $fromCircuit->id,
                // contest_mark
                'contact_info'        => $fromCircuit->contact_info,
                'award_ceremony_info' => $fromCircuit->award_ceremony_info,
                'fee_info'            => $fromCircuit->fee_info,
                'vote_rule'           => $fromCircuit->vote_rule,
                //
                'url_1_rule'               => $fromCircuit->url_1_rule,
                'url_2_concurrent_list'    => $fromCircuit->url_2_concurrent_list,
                'url_3_admit_n_award_list' => $fromCircuit->url_3_admit_n_award_list,
                'url_4_catalogue'          => $fromCircuit->url_4_catalogue,
                //
                //
                'day_1_opening'      => $fromCircuit->day_1_opening,
                'day_2_closing'      => $fromCircuit->day_2_closing,
                'day_3_jury_opening' => $fromCircuit->day_3_jury_opening,
                'day_4_jury_closing' => $fromCircuit->day_4_jury_closing,
                'day_5_revelations'  => $fromCircuit->day_5_revelations,
                'day_6_awards'       => $fromCircuit->day_6_awards,
                'day_7_catalogues'   => $fromCircuit->day_7_catalogues,
                'day_8_closing'      => $fromCircuit->day_8_closing,
            ]);
            $toContest->save();
            // Model ContestSection
            $fromContestSections = ContestSection::where('contest_id', $fromCircuit->id)
                ->get();
            foreach ($fromContestSections as $fromContestSection) {
                ContestSection::updateOrCreate(
                    [
                        'contest_id' => $toContest->id,
                        'code'       => $fromContestSection->code,
                    ],
                    [
                        'under_patronage'        => $fromContestSection->under_patronage,
                        'federation_section_id'  => $fromContestSection->federation_section_id,
                        'name_en'                => $fromContestSection->name_en,
                        'name_local'             => $fromContestSection->name_local,
                        'synopsis'               => $fromContestSection->synopsis,
                        'file_formats'           => $fromContestSection->file_formats,
                        'min_works'              => $fromContestSection->min_works,
                        'max_works'              => $fromContestSection->max_works,
                        'short_size_max'         => $fromContestSection->short_size_max,
                        'long_size_max'          => $fromContestSection->long_size_max ,
                        'file_size_max'          => $fromContestSection->file_size_max,
                        'monochromatic_required' => $fromContestSection->monochromatic_required,
                        'raw_required'           => $fromContestSection->raw_required,
                        'unique_prize'           => $fromContestSection->unique_prize,
                    ]
                );
            }
            //
            return $toContest;
        });
    }
}
