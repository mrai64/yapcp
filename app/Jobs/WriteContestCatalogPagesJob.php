<?php

/**
 * Build a Catalog as a set of web pages filled with
 *   Contest, ContestWork, ContestAward, UserContact and other data.
 *
 */

namespace App\Jobs;

use App\Models\Contest;
use App\Models\ContestAward;
use App\Models\ContestCatalogPage;
use App\Models\ContestCatalogPagesLayoutSet;
use App\Models\ContestSection;
use App\Models\ContestWork;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WriteContestCatalogPagesJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 600; // 600 seconds 10 minutes

    protected string $appCssPath = 'resources/catalog/css';

    protected string $appJsPath = 'resources/catalog/js';

    protected int $pageNumber = 1;

    // implicit
    // protected Contest $contest;
    public function __construct(protected Contest $contest)
    {
        // $this->contest = $contest;
    }

    public function handle(): void
    {
        Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' started');

        $disk = Storage::disk('public');
        $catalogDir = "contests/{$this->contest->id}/catalog";
        $cssDir = "{$catalogDir}/css";
        $jsDir = "{$catalogDir}/js";
        $templateDir = "contests/{$this->contest->id}/_template";

        try {
            //
            // step zero
            $this->contest->loadMissing('organization');
            $this->ensureDirectoriesExist($disk, [$catalogDir, $cssDir, $jsDir, $templateDir]);
            $this->copyAssetsIfEmpty($disk, base_path($this->appCssPath), $cssDir);
            $this->copyAssetsIfEmpty($disk, base_path($this->appJsPath), $jsDir);
            $layoutSets = ContestCatalogPagesLayoutSet::query()->get(); // all
            $this->copyLayoutTemplatesIfEmpty($disk, $layoutSets, $templateDir);

            //
            // empty first empty last
            $this->writeBlankPage($disk, $layoutSets, $templateDir, $catalogDir);
            // cover
            $this->writeCompetitionCoverPage($disk, $layoutSets, $templateDir, $catalogDir);
            $this->writeBlankPage($disk, $layoutSets, $templateDir, $catalogDir);
            // for each section - loop
            $sections = $this->contest->contestSections()
                ->orderBy('code') // contest_sections.code
                ->get();
            foreach ($sections as $section) {
                Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' start section: ' . $section->code . ':' . $section->name_en);
                $this->writeSectionCoverPage($disk, $layoutSets, $templateDir, $catalogDir, $section);
                //
                // pick all admit - awarded and not
                $admittedWorks = ContestWork::query()
                    ->where('contest_works.contest_id', $this->contest->id)
                    ->where('contest_works.section_id', $section->id)
                    ->where('contest_works.is_admit', '>', 0)
                    ->join('user_contacts', 'contest_works.user_id', '=', 'user_contacts.id')
                    ->select('contest_works.*')
                    ->with(['userWork', 'userContact.country', 'contestAwards'])
                    ->orderBy('user_contacts.country_id')
                    ->orderBy('user_contacts.last_name')
                    ->orderBy('user_contacts.first_name')
                    ->orderBy('user_contacts.id')
                    ->orderBy('contest_works.id')
                    ->get();
                //
                // section is_admit with no prize
                foreach ($admittedWorks as $work) {
                    // template choice
                    // template apply
                    $this->writeAdmittedPage($disk, $layoutSets, $templateDir, $catalogDir, $work);
                    # code...
                } // foreach admitted work
                $this->writeBlankPage($disk, $layoutSets, $templateDir, $catalogDir);
                $this->writeSectionCoverPage($disk, $layoutSets, $templateDir, $catalogDir, $section, 'Awards');
                //
                // section awards, reverse award_code
                $sectionAwarded = ContestAward::query()
                    ->where('section_id', $section->id)
                    ->where('contest_id', $this->contest->id)
                    ->orderByDesc('award_code')
                    ->get();
                foreach ($sectionAwarded as $sectionAward) {
                    $this->writeAwardWorkPage($disk, $layoutSets, $templateDir, $catalogDir, $sectionAward);
                }
                $this->writeBlankPage($disk, $layoutSets, $templateDir, $catalogDir);
            } // foreach section
            // cover
            $this->writeCompetitionCoverPage($disk, $layoutSets, $templateDir, $catalogDir, 'Awards');
            // contest awards
            $contestAwarded = ContestAward::query()
                ->whereNull('section_id')
                ->where('contest_id', $this->contest->id)
                ->orderByDesc('award_code')
                ->get();
            foreach ($contestAwarded as $contestAward) {
                if ($contestAward->winner_work_id) {
                    $this->writeAwardWorkPage($disk, $layoutSets, $templateDir, $catalogDir, $contestAward);
                } else {
                    $this->writeAwardNamePage($disk, $layoutSets, $templateDir, $catalogDir, $contestAward);
                }
            }
            $this->writeBlankPage($disk, $layoutSets, $templateDir, $catalogDir);
            //
            // index page
            $this->writeViewerIndexPage($disk, $layoutSets, $templateDir, $catalogDir);
            //
            // Contest Catalog link
            $indexPageUrl = Storage::disk('public')->url("contests/{$work->contest_id}/catalog/index.html");
            $indexPageUrl = str_ireplace('http://', 'https://', $indexPageUrl);
            $this->contest->url_4_catalogue          = $indexPageUrl;
            $this->contest->save();
            //
        } catch (\Throwable $e) {
            Log::error(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . " Error for contest_id: {$this->contest->id}");
            Log::error(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . " Error msg:" . $e->getMessage(), [
                'file'     => $e->getFile(),
                'line'     => $e->getLine(),
                'code'     => $e->getCode(),
                'class'    => $e::class,
                'previous' => $e->getPrevious()?->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ .  ' Good end');
    }

    /**
     * @param  list<string>  $directories
     */
    protected function ensureDirectoriesExist(FilesystemAdapter $disk, array $directories): void
    {
        foreach ($directories as $directory) {
            if (! $disk->directoryExists($directory) && ! $disk->makeDirectory($directory)) {
                throw new \RuntimeException("Unable to create directory: {$directory}");
            }
        }
    }

    protected function copyAssetsIfEmpty(FilesystemAdapter $disk, string $sourceDir, string $targetDir): void
    {
        if ($disk->files($targetDir) !== []) {
            return;
        }

        if (! File::isDirectory($sourceDir)) {
            throw new \RuntimeException("Source directory missing: {$sourceDir}");
        }

        foreach (File::files($sourceDir) as $file) {
            $disk->put(
                "{$targetDir}/{$file->getFilename()}",
                File::get($file->getPathname())
            );
        }
    }

    /**
     * @param  Collection<int, ContestCatalogPagesLayoutSet>  $layoutSets
     */
    protected function copyLayoutTemplatesIfEmpty(FilesystemAdapter $disk, Collection $layoutSets, string $templateDir): void
    {
        if ($disk->files($templateDir) !== []) {
            return;
        }

        foreach ($layoutSets as $layoutSet) {
            $sourcePath = $this->resolveTemplateSourcePath($layoutSet->template_file_path);

            if (! File::exists($sourcePath)) {
                Log::warning(class_basename($this) . " missing template file for layout '{$layoutSet->layout_type}': {$sourcePath}");

                continue;
            }

            $disk->put(
                "{$templateDir}/" . basename($sourcePath),
                File::get($sourcePath)
            );
        }
    }

    /**
     * @param  Collection<int, ContestCatalogPagesLayoutSet>  $layoutSets
     */
    protected function writeBlankPage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir
    ): void {
        $blankLayout = $layoutSets->firstWhere('layout_type', 'blank');
        $blankFilename = basename($blankLayout?->template_file_path ?: 'blank.part.html');
        $blankHtml = $this->readContestTemplate($disk, "{$templateDir}/{$blankFilename}");

        $this->writeCatalogPage(
            disk: $disk,
            layoutSets: $layoutSets,
            templateDir: $templateDir,
            catalogDir: $catalogDir,
            contentHtml: $blankHtml,
            pageAttributes: [
                'layout_type' => $blankLayout?->layout_type ?? 'blank',
                'title' => $blankLayout?->title_en ?? 'Empty Page - separator',
            ],
            // autoincrement assign pageNumber: 1,
        );
    }

    /**
     * Contest Cover
     *
     * @param FilesystemAdapter $disk
     * @param Collection $layoutSets
     * @param string $templateDir
     * @param string $catalogDir
     * @return void
     */
    protected function writeCompetitionCoverPage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir,
        ?string $award = null
    ): void {
        $coverLayout = $layoutSets->firstWhere('layout_type', 'competition-cover');
        $coverFilename = basename($coverLayout?->template_file_path ?: 'competition-cover.part.html');
        $coverTemplate = $this->readContestTemplate($disk, "{$templateDir}/{$coverFilename}");
        $isAward = (! is_null($award));
        $imageSide = 'right'; // left, right, background

        $organization = $this->contest->organization;
        $hasMark = filled($this->contest->contest_mark);
        $subtitle = filled($this->contest->name_local) && $this->contest->name_local !== $this->contest->name_en
            ? $this->contest->name_local
            : null;
        $year = $this->contest->day_1_opening?->format('Y') ?? $this->contest->day_7_catalogues?->format('Y');

        // cleaning coverTemplate if
        if (! $hasMark) {
            $coverTemplate = str_ireplace('<img class="cover__logo" src="[[ logoUrl ]]" alt="[[ logoAlt ]]" />', "", $coverTemplate);
        }
        // image
        $coverTemplate = str_ireplace(
            '<img class="cover__image" src="[[ imageUrl ]]" alt="[[ imageAlt ]]" />',
            '',
            $coverTemplate
        );
        // background Image - based on default templates
        if ($imageSide !== 'background') {
            $coverTemplate = str_ireplace(
                '    <img
        class="cover__background"
        src="[[ backgroundImageUrl ]]"
        alt=""
        aria-hidden="true"
    />
    <div class="cover__scrim"></div>',
                '',
                $coverTemplate
            );
        } else {
            $coverTemplate = str_ireplace(
                '    <div class="cover__image-wrap">
        <img class="cover__image" src="[[ imageUrl ]]" alt="[[ imageAlt ]]" />
    </div>
',
                '',
                $coverTemplate
            );
        }


        $coverHtml = $this->renderTemplatePlaceholders($coverTemplate, [
            'position' => 'left',
            'imageSide' => $imageSide,
            'logo' => $hasMark ? e($this->contest->contest_mark) : null,
            'logoAlt' => $hasMark ? e($organization?->name ?: $this->contest->name_en ?: 'Logo') : null,
            'eyebrow' => filled($this->contest->federation_list) ? e(trim($this->contest->federation_list)) : null,
            'title' => $this->contest->name_en . (($isAward) ? ' | ' . $award : ''),
            'subtitle' => $subtitle !== null ? e($subtitle) : null,
            'year' => $year,
            'organizer' => filled($organization?->name) ? e($organization->name) : null,
            'footer' => filled($organization?->website) ? e($organization->website) : null,
        ]);

        $this->writeCatalogPage(
            disk: $disk,
            layoutSets: $layoutSets,
            templateDir: $templateDir,
            catalogDir: $catalogDir,
            contentHtml: $coverHtml,
            pageAttributes: [
                'layout_type' => $coverLayout?->layout_type ?? 'competition-cover',
                'country_id' => $this->contest->country_id,
                'author_name' => $organization?->name,
                'title' => $this->contest->name_en ?: ($coverLayout?->title_en ?? 'Cover Page'),
                'subtitle' => $subtitle,
                'image_path' => $hasMark ? $this->contest->contest_mark : null,
            ]
        );
    }

    /**
     * Write a SectionCover Page
     *
     * @param FilesystemAdapter $disk
     * @param Collection $layoutSets
     * @param string $templateDir
     * @param string $catalogDir
     * @param ContestSection $section
     * @param integer|null $pageNumber
     * @return void
     */
    protected function writeSectionCoverPage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir,
        ContestSection $section,
        ?string $awards = null
    ): void {
        // layout
        $baseLayout = $layoutSets->firstWhere('layout_type', 'section-cover');
        $baseFilename = basename($baseLayout?->template_file_path ?: 'section-cover.part.html');
        $baseHtml = $this->readContestTemplate($disk, "{$templateDir}/{$baseFilename}");
        $awardCover = $awards ?? '';
        Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' start section: ' . $section->code . ':' . $section->name_en);

        $contestMarkUrl = $this->contest?->contest_mark;
        $organizationMarkUrl = ''; // $this->contest->organization->
        $organizationMarkAlt = '';
        if ($organizationMarkUrl === '') {
            $baseHtml = str_ireplace(
                '        <img class="cover__logo" src="[[ logoUrl ]]" alt="[[ logoAlt ]]" />',
                '',
                $baseHtml
            );
        }

        // imageSide: left, right, background
        $imageSide = 'right';
        if ($imageSide !== 'background') {
            $baseHtml = str_ireplace(
                '    <img
        class="cover__background"
        src="[[ backgroundImageUrl ]]"
        alt=""
        aria-hidden="true"
    />
    <div class="cover__scrim"></div>',
                '<!-- contest cover image -->',
                $baseHtml
            );
        } else {
            $baseHtml = str_ireplace(
                '    <div class="cover__image-wrap">
        <img class="cover__image" src="[[ imageUrl ]]" alt="[[ imageAlt ]]" />
    </div>',
                '<!-- contest cover image -->',
                $baseHtml
            );
        }
        if (is_null($contestMarkUrl) || ($contestMarkUrl === '')) {
            $baseHtml = str_ireplace(
                '<img class="cover__image" src="[[ imageUrl ]]" alt="[[ imageAlt ]]" />',
                '<!-- contest cover image -->',
                $baseHtml
            );
        }

        $renderedHtml = $this->renderTemplatePlaceholders(
            template: $baseHtml,
            replacements: [
                'locale' => e($this->contest->lang_local ?: app()->getLocale()),
                'title' => e($this->contest->name_en ?: 'Catalogo fotografico'),
                'catalogId' => $this->contest->id,
                // 'content' => $contentHtml,
                // template section-cover ask for
                'position' => 'left', //                      1. position ( 'left' | 'center' | 'right') fallback: 'left'
                'imageSide' => $imageSide, //                 2. imageSide ( ' right' | 'left' | 'background' ) fallback: right
                'backgroundImageUrl' => $contestMarkUrl, //   3. image (url pointing to contest logo, contest cover image )
                'imageUrl' => $contestMarkUrl, //             3. image (url pointing to contest logo, contest cover image )
                'imageAlt' => '', //
                'logoUrl' => $organizationMarkUrl, //         4. logo (url pointing to organization mark )
                'logoAlt' => $organizationMarkAlt, //         5. logoAlt (text explaining logo )
                'eyebrow' => $section->synopsis, //           6. eyebrow (letteralmente sopracciglio, ma qui accompagna il logo)
                'sectionLabel' => $section->code, //          7. sectionLabel (questo potrebbe essere un codice della sezione )
                'sectionTitle' => $section->name_en . (($awardCover !== '') ? ' | ' . $awardCover : ''),
                'sectionSubtitle' => $section->name_local, // 9. sectionSubtitle (legato al precedente)
                'contestTitle' => $this->contest->name_en,
                'organizer' => $this->contest->organization->name,

                'footer' => '',
            ]
        );
        Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' __');

        $this->writeCatalogPage(
            disk: $disk,
            layoutSets: $layoutSets,
            templateDir: $templateDir,
            catalogDir: $catalogDir,
            contentHtml: $renderedHtml,
            pageAttributes: [
                // model ask for
                'layout_type' => $baseLayout?->layout_type ?? 'section-cover',
                'contest_section_id' => $section->id,
                // contest_work_id
                // contest_award_id
                // country_id
                // author_name
                'title' => $section->code . ' / ' . $section->name_en,
                // subtitle
                // image_path
                // description
                //
            ]
        );
    }


    /**
     * Write ContestCatalogPage
     *
     * @param FilesystemAdapter $disk
     * @param Collection $layoutSets
     * @param string $templateDir
     * @param string $catalogDir
     * @param string $contentHtml
     * @param array $pageAttributes
     * @param integer|null $pageNumber
     * @return void
     */
    protected function writeCatalogPage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir,
        string $contentHtml,
        array $pageAttributes,
        ?int $pageNumber = null
    ): void {
        $baseLayout = $layoutSets->firstWhere('layout_type', '_base');
        $baseFilename = basename($baseLayout?->template_file_path ?: '_base.part.html');
        $baseHtml = $this->readContestTemplate($disk, "{$templateDir}/{$baseFilename}");
        $resolvedPage = $pageNumber ?? $this->pageNumber++;
        Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' page:' . $resolvedPage);

        $renderedHtml = $this->renderTemplatePlaceholders($baseHtml, [
            'locale' => e($this->contest->lang_local ?: app()->getLocale()),
            'title' => e($this->contest->name_en ?: 'Catalogo fotografico'),
            'catalogId' => $this->contest->id,
            'content' => $contentHtml,
        ]);

        $disk->put("{$catalogDir}/{$resolvedPage}.html", $renderedHtml);

        $catalogPage = ContestCatalogPage::withTrashed()->firstOrNew([
            'contest_id' => $this->contest->id,
            'page' => $resolvedPage,
        ]);

        $catalogPage->fill(array_merge([
            'contest_section_id' => null,
            'contest_work_id' => null,
            'contest_award_id' => null,
            'country_id' => null,
            'author_name' => null,
            'title' => null,
            'subtitle' => null,
            'image_path' => null,
            'description' => null,
        ], $pageAttributes));
        $catalogPage->deleted_at = null;
        $catalogPage->save();
    }

    /**
     * image admit page
     *
     * @param FilesystemAdapter $disk
     * @param Collection $layoutSets
     * @param string $templateDir
     * @param string $catalogDir
     * @param ContestWork $work
     * @param string|null $position
     * @return void
     */
    protected function writeAdmittedPage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir,
        ContestWork $work,
        ?string $position = null
    ): void {

        // position default
        $position = in_array($position ?? 'centered', ['left', 'centered', 'right'], true)
            ? ($position ?? 'centered')
            : 'centered';

        switch ($position) {
            case 'left':
                $imageLayout = $layoutSets->firstWhere('layout_type', 'image-left-caption');
                break;

            case 'right':
                $imageLayout = $layoutSets->firstWhere('layout_type', 'image-right-caption');
                break;

            default:
                // image, alt, author, caption, metadata
                $imageLayout = $layoutSets->firstWhere('layout_type', 'image-centered');
                break;
        }

        $imageTemplate = basename($imageLayout?->template_file_path ?: 'blank.part.html');
        $imageHtml = $this->readContestTemplate($disk, "{$templateDir}/{$imageTemplate}");

        $imageUrl = Storage::disk('public')->url("contests/{$work->contest_id}/{$work->section_id}/{$work->id}.{$work->extension}");
        $imageUrl = str_ireplace('http://', 'https://', $imageUrl);

        $renderedImageHtml = $this->renderTemplatePlaceholders(
            template: $imageHtml,
            replacements: [
                'imageUrl'    => $imageUrl,
                'imageTitle'  => $work->userWork->title_en ?? '...',
                // country flag, space, lastname, firstname / city
                'author'      => $work->userContact->country->flag_code . ' &nbsp; ' . $work->userContact->last_name
                    . ' ' . $work->userContact->first_name . ' / ' . $work->userContact->city,
                'caption'     => 'caption',
                'metadata'    => 'metadata',
            ]
        );

        $this->writeCatalogPage(
            disk: $disk,
            layoutSets: $layoutSets,
            templateDir: $templateDir,
            catalogDir: $catalogDir,
            contentHtml: $renderedImageHtml,
            pageAttributes: [
                // model ask for
                'layout_type'        => $imageLayout?->layout_type ?? 'blank',
                'contest_section_id' => $work->section_id,
                'contest_work_id'    => $work->id,
                'contest_award_id'   => $work->contestAwards->first()?->id,
                'country_id'         => $work->country_id,
                'author_name'        => $work->userContact->last_name . ', ' . $work->userContact->first_name . ' / ' . $work->userContact->city,
                // was: 'title'              => $imageLayout?->title_en ?? '...',
                'title'              => $work->userWork->title_en ?? '...',
                'subtitle'           => '',
                // was: 'image_path'         => $imageTemplate,
                'image_path'         => $imageUrl,
                'description'        => $work->contestAwards->first()?->citation ?? '',

                'author'      => $work->userContact->country->flag_code . ' ' . $work->userContact->last_name . ' ' . $work->userContact->first_name . ' / ' . $work->userContact->city,
                'alt' => '',
                'caption'     => 'caption',
                'metadata'    => 'metadata',
            ],
            // autoincrement assign pageNumber: 1,
        );
    }

    /**
     * Award Page - work
     *
     * @param FilesystemAdapter $disk
     * @param Collection $layoutSets
     * @param string $templateDir
     * @param string $catalogDir
     * @param ContestAward $award
     * @return void
     */
    protected function writeAwardWorkPage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir,
        ContestAward $award
    ): void {
        Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' award:' . $award->award_code . ' ' . $award->award_name);
        $awardWorkLayout = $layoutSets->firstWhere('layout_type', 'winner_work');
        $awardWorkTemplate = basename($awardWorkLayout?->template_file_path ?: 'winner_work.part.html');
        $awardWorkHtml     = $this->readContestTemplate($disk, "{$templateDir}/{$awardWorkTemplate}");
        $awardWork = $award->contestWork;
        $awardWinner = $award->contestWork->userContact;
        // imageUrl
        $awardUrl = Storage::disk('public')->url("contests/{$awardWork->contest_id}/{$awardWork->section_id}/{$awardWork->id}.{$awardWork->extension}");
        $awardUrl = str_ireplace('http://', 'https://', $awardUrl);
        // se manca la citazione
        if (is_null($award->citation)) {
            $awardWorkHtml = str_ireplace('<p class="caption__text">[[ citation ]]</p>', '', $awardWorkHtml);
        }
        //
        $renderedAwardWorkHtml = $this->renderTemplatePlaceholders(
            template: $awardWorkHtml,
            replacements: [
                'awardUrl'      => $awardUrl,
                'awardName'     => $award->award_name,
                'author'        => $awardWinner->country->flag_code . ' &nbsp; '
                    . $awardWinner->last_name . ', ' . $awardWinner->first_name
                    . ' / ' . $awardWinner->city,
                'awardTitle'         => $awardWork->userWork->title_en,
                'citation'      => $award?->citation,
                'metadata'      => 'metadata',
            ]
        );
        //
        $this->writeCatalogPage(
            disk: $disk,
            layoutSets: $layoutSets,
            templateDir: $templateDir,
            catalogDir: $catalogDir,
            contentHtml: $renderedAwardWorkHtml,
            pageAttributes: [
                // model ask for
                'layout_type'   => $awardWorkLayout?->layout_type ?? 'winner_work',
                'contest_section_id' => $awardWork->section_id,
                'contest_work_id' => $awardWork->id,
                'contest_award_id' => $award->id,
                'country_id'    => $awardWinner->country->id,
                'author_name'   => $awardWinner->last_name . ', ' . $awardWinner->first_name,
                'title'         => $awardWork->userWork->title_en,
                'subtitle'      => $award->award_name,
                'image_path'    => $awardUrl,
                'description'   => $award->citation ?? '',
                //
                // see template winner_work.part.html
                'awardUrl'      => $awardUrl,
                'awardName'     => $award->award_name,
                'author'        => $awardWinner->country->flag_code . ' &nbsp; '
                    . $awardWinner->last_name . ', ' . $awardWinner->first_name
                    . ' / ' . $awardWinner->city,
                'citation'      => $award->citation ?? '',
                'metadata'      => 'metadata',
            ],
            // autoincrement assign pageNumber: 1,
        );
    }

    /**
     * Award Page - name
     *
     * @param FilesystemAdapter $disk
     * @param Collection $layoutSets
     * @param string $templateDir
     * @param string $catalogDir
     * @param ContestAward $award
     * @return void
     */
    protected function writeAwardNamePage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir,
        ContestAward $award
    ): void {
        Log::info(class_basename($this) . ' f:' . __FUNCTION__ . ' l:' . __LINE__ . ' award:' . $award->award_code . ' ' . $award->award_name);
        $awardWorkLayout = $layoutSets->firstWhere('layout_type', 'winner_name');
        $awardWorkTemplate = basename($awardWorkLayout?->template_file_path ?: 'winner_name.part.html');
        $awardWorkHtml     = $this->readContestTemplate($disk, "{$templateDir}/{$awardWorkTemplate}");
        if ($award->winner_user_id) {
            $awardWinner = $award->winner_user_id->userContact;
            $awardWinnerName = $awardWinner->country->flag_code . ' &nbsp; '
                    . $awardWinner->last_name . ', ' . $awardWinner->first_name
                    . ' / ' . $awardWinner->city;
        } else {
            $awardWinnerName = $award->winner_name;
        }
        // se manca la citazione
        if (is_null($award->citation)) {
            $awardWorkHtml = str_ireplace('<p class="caption__text">[[ citation ]]</p>', '', $awardWorkHtml);
        }
        //
        $renderedAwardWorkHtml = $this->renderTemplatePlaceholders(
            template: $awardWorkHtml,
            replacements: [
                'awardName'     => $award->award_name,
                'awardWinner'   => $awardWinnerName,
                'citation'      => nl2br($award?->citation),
            ]
        );
        //
        $this->writeCatalogPage(
            disk: $disk,
            layoutSets: $layoutSets,
            templateDir: $templateDir,
            catalogDir: $catalogDir,
            contentHtml: $renderedAwardWorkHtml,
            pageAttributes: [
                // model ask for
                'layout_type'   => $awardWorkLayout?->layout_type ?? 'winner_name',
                'contest_section_id' => $award->section_id,
                // contest_work_id
                'contest_award_id' => $award->id,
                // country_id
                'author_name'   => $awardWinnerName,
                'title'         => $award->award_name,
                // subtitle
                // image_path
                'description'   => $award->citation ?? '',
                //
                // see template winner_name.part.html
                'awardName'     => $award->award_name,
                'author'        => $awardWinnerName,
                'citation'      => $award?->citation,
            ],
        );
    }

    /**
     * @param  Collection<int, ContestCatalogPagesLayoutSet>  $layoutSets
     */
    protected function writeViewerIndexPage(
        FilesystemAdapter $disk,
        Collection $layoutSets,
        string $templateDir,
        string $catalogDir
    ): void {
        $viewerLayout = $layoutSets->firstWhere('layout_type', '_viewer');
        $viewerFilename = basename($viewerLayout?->template_file_path ?: '_viewer.part.html');
        $viewerTemplate = $this->readContestTemplate($disk, "{$templateDir}/{$viewerFilename}");

        $viewerHtml = $this->renderTemplatePlaceholders($viewerTemplate, [
            'locale' => e($this->contest->lang_local ?: app()->getLocale()),
            'title' => e($this->contest->name_en ?: 'Catalogo fotografico'),
            'viewerCss' => 'css/viewer.css',
            'viewerJs' => 'js/catalog-viewer.js',
        ]);
        $pages = array_map(
            static fn (int $page): string => "{$page}.html",
            range(1, $this->pageNumber - 1)
        );

        $disk->put(
            "{$catalogDir}/index.html",
            Blade::render($viewerHtml, ['pages' => $pages])
        );
    }

    protected function readContestTemplate(FilesystemAdapter $disk, string $path): string
    {
        if (! $disk->exists($path)) {
            throw new \RuntimeException("Template missing in contest folder: {$path}");
        }

        return $disk->get($path);
    }

    protected function resolveTemplateSourcePath(string $templateFilePath): string
    {
        if (File::exists($templateFilePath)) {
            return $templateFilePath;
        }

        return base_path($templateFilePath);
    }

    /**
     * Replace remaining '[[ value ]]' as '<!-- value -->'
     *
     * @param  array<string, string|null>  $replacements
     */
    protected function renderTemplatePlaceholders(string $template, array $replacements): string
    {
        return (string) preg_replace_callback(
            '/\[\[\s*([a-zA-Z0-9_]+)\s*\]\]/',
            function (array $matches) use ($replacements): string {
                $key = $matches[1];

                if (! isset($replacements[$key]) || $replacements[$key] === '') {
                    return str_replace(['[[', ']]'], ['<!--', '-->'], $matches[0]);
                }

                return $replacements[$key];
            },
            $template
        );
    }
}
