<?php

/**
 * Contest Works reunite all works participating to all section of all contests,
 * and register a is_admit Y/N result. Prizes and HM are in contest Awards.
 *
 * related to Contest
 * related to ContestSection
 * related to Country
 * related to userContact
 * related to Work
 * related to ContestWaiting
 * related to ContestVote
 * related to ContestAward
 *
 * 2025-10-21 Added portfolio_sequence, 0..255
 * 2026-01-21 PSR-12
 */

namespace App\Models;

use App\Models\ContestSection;
use App\Observers\ContestWorkObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $contest_id fk: contests.id
 * @property string $section_id fk: contest_sections.id
 * @property string $country_id fk: countries.id
 * @property string $user_id fk:user_contacts.id author
 * @property string $user_work_id fk: user_works.id
 * @property string $extension used to build file name
 * @property int $portfolio_sequence sequence also for portfolio
 * @property int $is_admit 0 = not admit, admit otherwise
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\UserContact|null $author
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ContestAward> $award
 * @property-read int|null $award_count
 * @property-read \App\Models\Contest|null $contest
 * @property-read \App\Models\ContestSection|null $contestSection
 * @property-read \App\Models\Country|null $country
 * @property-read \App\Models\ContestSection|null $section
 * @property-read \App\Models\UserContact|null $userContact
 * @property-read \App\Models\UserWork|null $userWork
 * @method static \Database\Factories\ContestWorkFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereContestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereCountryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereExtension($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereIsAdmit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork wherePortfolioSequence($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereSectionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork whereUserWorkId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContestWork withoutTrashed()
 * @mixin \Eloquent
 */

#[ObservedBy([ContestWorkObserver::class])]
class ContestWork extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    public const TABLENAME = 'contest_works';

    // field list fillable in factory
    protected $fillable = [
        'id', //              pk uuid
        'contest_id', //      fk contests.id
        'section_id', //      fk contest_sections.id
        'country_id', //      fk countries.id
        'user_id', //         fk user_contacts.user_id
        'user_work_id', //    fk works.id
        'extension', //       TODO file_format
        'portfolio_sequence', // 1..contest_sections.max_works
        'is_admit', //        0 false 1 true
        // created_at         reserved
        // updated_at         reserved
        // deleted_at         reserved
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
            'country_id' => 'string',
            'user_id' => 'string',
            'user_work_id' => 'string',
            'extension' => 'string',
            'portfolio_sequence' => 'int',
            'is_admit' => 'int',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    // GETTERS

    /**
     * Get a miniature file relate to full-size by a
     * '300_' filename prefix, if present. The same filename otherwise.
     *
     * @return string miniature|original
     *
     */
    public function miniature(?string $originalFileName = ''): string
    {
        Log::info('Component ' . __CLASS__ . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' called');
        // default for contest based on
        if ($originalFileName === '') {
            $originalFileName = $this->contest_id . '/' . $this->section_id
                . '/' . $this->user_work_id . '.' . $this->extension;
        }
        $lastSlashPos = strrpos($originalFileName, '/');
        $path = substr($originalFileName, 0, $lastSlashPos + 1);
        $miniatureFileName = '300_' . substr($originalFileName, $lastSlashPos + 1);

        if (Storage::disk('public')->exists('contests/' . $path . $miniatureFileName)) {
            Log::info('Component ' . __CLASS__ . ' f:' . __FUNCTION__ . ' l:' . __LINE__
                . ' miniature: ' . $path . $miniatureFileName . ' found');

            return $path . $miniatureFileName;
        }
        // otherwise
        return $originalFileName;
    }

    public static function renameMiniature(string $originalFileName): string
    {
        $lastSlashPos = strrpos($originalFileName, '/');
        $path = substr($originalFileName, 0, $lastSlashPos + 1);
        $miniatureFileName = '300_' . substr($originalFileName, $lastSlashPos + 1);
        return $path . $miniatureFileName;
    }

    public static function sectionWorksCounter(string $sectionId, string $userId): int
    {
        $count = self::where('user_id', $userId)
            ->where('section_id', $sectionId)
            ->count();
        return $count;
    }

    public static function userWorksCounter(string $contestId, string $workId): string
    {
        $participant = self::where('contest_id', $contestId)
            ->where('user_work_id', $workId)
            ->get('id');
        // log
        $participantId = (count($participant)) ? $participant[0]['id'] : '';
        // log
        return $participantId;
    }

    // CHECKER is_*

    /**
     * The user has reached contest_sections.max_works?
     */
    public static function sectionIsFull(string $sectionId, string $userId): bool
    {
        Log::info('Component ' . __CLASS__ . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' called');

        $section = ContestSection::find($sectionId);

        if (!$section) {
            return false; // O gestisci l'eccezione a seconda delle tue esigenze
        }

        $currentCount = self::sectionWorksCounter($sectionId, $userId);
        Log::info('Component ' . __CLASS__ . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' current: ' . $currentCount . ' vs. max: ' . $section->max_works);
        return $currentCount >= $section->max_works;
    }
    // TODO sectionIsUnder - check if user hasn't reached minimum to participate in a portfolio section with min_works > 0


    // RELATIONSHIP

    // contest_works.contest_id > contests.id
    public function contest()
    {
        $contest = $this->belongsTo(Contest::class);
        // log
        return $contest;
    }

    // contest_works.contest_section_id is contest_works.section_id
    // contest_works.section_id 1:1 contest_sections.id
    public function contestSection()
    {
        $section = $this->belongsTo(ContestSection::class, 'section_id', 'id');
        // log
        return $section;
    }
    public function section(): BelongsTo
    {
        return $this->belongsTo(
            ContestSection::class, //  ext class
            'section_id', //           int contest_works.section_id
            'id' //                    ext contest_sections.id
        );
    }

    // contest_works.country_id > user_contacts.country_id
    // contest_works.country_id > countries.id
    public function country()
    {
        $country = $this->belongsTo(
            Country::class, //  ext class
            'country_id', //    contest_works.country_id
            'id' //             countries.id
        );
        // log
        return $country;
    }

    // participant user
    // contest_works.user_id > user_contacts.user_id
    public function author(): BelongsTo
    {
        $userContact = $this->belongsTo(
            UserContact::class, //    ext class
            'user_id', //             int contest_work.user_id
            'id' //                   ext user_contacts.id
        );

        return $userContact;
    }

    // contest_works.id 1<N contest_awards.winner_work_id
    // can be a section award (section_id not null) + contest sponsor award (section_id null)
    public function contestAwards(): HasMany
    {
        return $this->hasMany(
            ContestAward::class, // ext class
            'winner_work_id', //    contest_awards.winner_work_id
            'id' //                 contest_works.id
        );
    }

    public function userContact(): BelongsTo
    {
        $contact = $this->belongsTo(
            UserContact::class, // ext class
            'user_id', //          int contest_works.user_id
            'id', //               ext user_contacts.id
        );

        return $contact;
    }

    // contest_works.work_id >> user_works.id
    public function userWork(): BelongsTo
    {
        $work = $this->belongsTo(
            UserWork::class, // ext class
            'user_work_id', //  int contest_works.user_work_id
            'id' //             ext user_works.id
        );

        return $work;
    }

    // contest_works.id 1<N contest_catalogue_pages.contest_work_id
    public function contestCatalogPages(): HasMany
    {
        return $this->hasMany(ContestCatalogPage::class);
    }
}
