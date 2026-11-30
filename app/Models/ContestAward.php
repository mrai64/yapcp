<?php

/**
 * ContestAward define the award list for section(s),
 * and contest, using a filled/empty section_code.
 *
 * id is pk, but "real" pk is composed by
 * contest_id, section_code, award_code, (and deleted_at because of SofDelete)
 *
 * is_award mean that some prize are A prize, i.e. valid for some federations distinctions, others are "simple" prize.
 *
 * 2025-12-05 Log
 * 2026-01-17 PSR-12
 *
 * related to Contest
 * related to ContestSection
 * related to ContestWork
 * related to UserContact
 * related to Work
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * @property string $id real pk si contest_id + award_code
 * @property string $contest_id fk: contests.id contest_sections.contest_id
 * @property string|null $section_id fk: contest_sections.id
 * @property string|null $section_code from: section.id->code | null for contest/circuit
 * @property string $award_code mut be unique in contest
 * @property string $award_name free
 * @property bool $is_award true - award/award prize, false - HM or other
 * @property string|null $winner_work_id
 * @property string|null $winner_user_id
 * @property string $winner_name winner not in previous cols
 * @property string|null $citation jury speech for minute or award show
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\Contest|null $contest
 * @property-read \App\Models\ContestSection|null $contestSection
 * @property-read \App\Models\ContestWork|null $contestWork
 * @property-read \App\Models\UserContact|null $userContact
 * @property-read \App\Models\UserWork|null $userWork
 * @method static \Database\Factories\ContestAwardFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereAwardCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereAwardName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereCitation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereContestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereIsAward($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereSectionCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereSectionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereWinnerName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereWinnerUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward whereWinnerWorkId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestAward withoutTrashed()
 * @mixin \Eloquent
 */
final class ContestAward extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    public const TABLENAME = 'contest_awards';

    // field list
    protected $fillable = [
        // id             pk uuid
        'contest_id', //  fk contests.id
        'section_id', //  null|fk contest_sections.id
        'section_code', //   contest_sections.code w/section_id
        'award_code', //     unique in contest sortable code first - major, last - minor
        'award_name', //     text
        'is_award', //       Prize <> HM
        'winner_work_id', // nullable
        'winner_user_id', // nullable
        'winner_name', //    nullable
        'citation', //    nullable
        // created_at        reserved
        // updated_at        reserved
        // deleted_at        reserved
    ];

    // generate id only when uuid is miss
    public function newUniqueId(): string
    {
        return (string) Str::uuid7();
    }

    protected function casts()
    {
        return [
            'id'             => 'string',
            'contest_id'     => 'string',
            'section_id'     => 'string',
            'section_code'   => 'string',
            'award_code'     => 'string',
            'award_name'     => 'string',
            'is_award'       => 'boolean',
            'winner_work_id' => 'string',
            'winner_user_id' => 'string',
            'winner_name'    => 'string',
            'citation'       => 'string',
            'created_at'   => 'datetime',
            'updated_at'   => 'datetime',
            'deleted_at'   => 'datetime',
        ];
    }

    // VALIDATORS

    public static function checkIsAward(ContestAward $award): bool
    {
        return (bool) $award->is_award;
    }

    // GETTERS

    // RELATIONS

    // contest_awards.contest_id > contests.id
    public function contest(): BelongsTo
    {
        $contest = $this->belongsTo(Contest::class);
        // Log
        return $contest;
    }

    // contest_awards.section_id > contest_sections.id
    // was: section()
    public function contestSection(): BelongsTo
    {
        return $this->belongsTo(ContestSection::class, 'section_id', 'id');
    }

    // contest_awards.winner_work_id > contest_works.id
    public function contestWork(): BelongsTo
    {
        $work = $this->belongsTo(
            related: ContestWork::class,
            foreignKey: 'winner_work_id', // contest_awards.winner_work_id
            ownerKey: 'id' //                contest_works.id
        );
        // Log
        return $work;
    }

    // contest_awards.winner_user_id > user_contacts.user_id
    public function userContact(): BelongsTo
    {
        $userContact = $this->belongsTo(
            UserContact::class, //  ext class
            'winner_user_id', //    int contest_awards.winner_user_id
            'id' //                 ext user_contacts.id
        );
        return $userContact;
    }

    // contest_awards.winner_work_id > contest_works.id > contest_works.user_work_id > user_works.id
    public function userWork(): HasOneThrough
    {
        return $this->hasOneThrough(
            UserWork::class,
            ContestWork::class,
            'id',             // Foreign key su ContestWork (contest_works.id)
            'id',             // Foreign key su UserWork (user_works.id)
            'winner_work_id', // Local key su ContestAward (contest_awards.winner_work_id)
            'user_work_id'    // Local key su ContestWork (contest_works.user_work_id)
        );
    }


    // contest_awards.id 1:1 contest_catalog_page.contest_award_id
    public function contestCatalogPage(): HasOne
    {
        return $this->hasOne(ContestCatalogPage::class);
    }
}
