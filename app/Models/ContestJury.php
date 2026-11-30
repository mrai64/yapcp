<?php

/**
 * Contest Jury is - for every section
 * the list of juror
 * And in Circuit without section the jury of circuit
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\Serializer\Context\Normalizer\BackedEnumNormalizerContextBuilder;

/**
 * @property string $id reak pk section_id + juror user_id
 * @property string $contest_id fk: contests.id
 * @property string|null $section_id fk: contest_sections.id, null for general contest-circuit
 * @property string $user_id fk: user_contacts.id - juror
 * @property bool $is_president used to put first in juror list
 * @property string $qualify president of... professional ...
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\Contest|null $contest
 * @property-read \App\Models\ContestSection|null $contestSection
 * @property-read \App\Models\UserContact|null $userContact
 * @method static \Database\Factories\ContestJuryFactory factory($count = null, $state = [])
 * @method static Builder<static>|ContestJury forSection()
 * @method static Builder<static>|ContestJury general()
 * @method static Builder<static>|ContestJury newModelQuery()
 * @method static Builder<static>|ContestJury newQuery()
 * @method static Builder<static>|ContestJury onlyTrashed()
 * @method static Builder<static>|ContestJury query()
 * @method static Builder<static>|ContestJury whereContestId($value)
 * @method static Builder<static>|ContestJury whereCreatedAt($value)
 * @method static Builder<static>|ContestJury whereDeletedAt($value)
 * @method static Builder<static>|ContestJury whereId($value)
 * @method static Builder<static>|ContestJury whereIsPresident($value)
 * @method static Builder<static>|ContestJury whereQualify($value)
 * @method static Builder<static>|ContestJury whereSectionId($value)
 * @method static Builder<static>|ContestJury whereUpdatedAt($value)
 * @method static Builder<static>|ContestJury whereUserId($value)
 * @method static Builder<static>|ContestJury withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|ContestJury withoutTrashed()
 * @mixin \Eloquent
 */
class ContestJury extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    public const TABLENAME = 'contest_juries';

    protected $fillable = [
        'id', //               pk but contest_juries.id IS NOT juror user_id
        'contest_id', //       fk contest.id
        'section_id', //       fk contest_sections.id
        'user_id', //          fk user_contacts.user_id juror
        'is_president', //     boolean
        'qualify', //          free text
        // created_at          reserved
        // updated_at          reserved
        // deleted_at          reserved
    ];

    // generate id only when uuid is miss
    public function newUniqueId(): string
    {
        return (string) Str::uuid7();
    }

    protected function casts()
    {
        return [
            'id' => 'string',
            'contest_id' => 'string',
            'section_id' => 'string',
            'user_id' => 'string',
            'is_president' => 'boolean',
            'qualify'      => 'string',
            'created_at'   => 'datetime',
            'updated_at'   => 'datetime',
            'deleted_at'   => 'datetime',
        ];
    }

    // VALIDATORS

    // was: is_valid_is_president
    public static function checkIsPresident(ContestJury $juror): bool
    {
        return (bool) $juror->is_president;
    }

    // was: is_juror
    public static function checkIsJuror()
    {
        $check = self::where('user_id', Auth::id())->count();

        return $check > 0;
    }


    // GETTERS

    // was: juror_list_for_section
    public static function sectionJurorsArray(string $sectionId): array
    {
        // was $juryCollection = self::whereNull('deleted_at')
        //         ->where('section_id', $section_id)->get(['id', 'user_contact_id']);
        $juryCollection = self::select('user_contact_id')
            ->where('section_id', $sectionId)
            ->get();

        // was $jurorsArray = [];
        //     foreach ($juryCollection as $juror) {
        //         $jurorsArray[] = $juror->user_contact_id;
        //     }
        $jurorsArray = array_values(collect($juryCollection)->toArray());

        return $jurorsArray;
    }

    // was: count_juror
    public static function jurorCount(string $sectionId): int
    {
        $jurorCount = self::where('section_id', $sectionId)->count();
        return $jurorCount;
    }

    // RELATIONS

    // can also be contest_juries N>1 contest_sections N>1 contests
    // contest_juries N>1 contests
    public function contest(): BelongsTo
    {
        $contest = $this->belongsTo(
            related: Contest::class,
            foreignKey: 'contest_id',
            ownerKey: 'id'
        );
        return $contest;
    }

    // was: contest_section
    // contest_juries.section_id > contest_sections.id
    public function contestSection(): BelongsTo
    {
        $section = $this->belongsTo(
            related: ContestSection::class,
            foreignKey: 'section_id',
            ownerKey: 'id'
        );

        return $section;
    }

    // was: user_contact
    public function userContact(): BelongsTo
    {
        $contact = $this->belongsTo(
            related: UserContact::class, //   user_contacts
            foreignKey: 'user_id', //         contest_juries.user_contact_id
            ownerKey: 'id' //                 user_contacts.id
        );
        // Log
        return $contact;
    }

    // SCOPE

    /**
     * General jury - no section
     *
     */
    public function scopeGeneral(Builder $query): Builder
    {
        return $query->whereNull('section_id');
    }

    /**
     * Section Jury
     */
    public function scopeForSection(Builder $query): Builder
    {
        return $query->whereNotNull('section_id');
    }
}
