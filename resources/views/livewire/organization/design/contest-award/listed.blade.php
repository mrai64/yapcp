<?php

/**
 * Organization Contest Design / list of Contest and ContestSection awards
 *
 */

use App\Actions\Yapcp\ApplyAwardFromSectionToSectionAction;
use App\Actions\Yapcp\ApplyAwardFromContestToContestAction;
use App\Models\Contest;
use App\Models\ContestAward;
use App\Models\ContestSection;
use App\Models\Organization;
use Livewire\Volt\Component;

new class () extends Component {
    //
    public Contest $contest;
    public Organization $organization;
    public array $contestAwardsSet;
    //
    public $contestWithData;
    public ?ContestSection $firstSectionWithAward = null;
    public ?Contest $firstContestWithAward = null;
    //
    public function mount(Contest $contest)
    {
        // 1st: you can:create?
        $this->authorize('create', [ContestAward::class, $contest]);
        //
        $this->contest = $contest;
        $this->organization = $contest->organization;
        // Collection
        $this->loadCircuitData();
        $this->loadContestData();
        $this->loadAwardsSet();
    }

    protected function loadCircuitData(): void
    {
        $this->firstContestWithAward = null;

        if ($this->contest->circuit_id === null) {
            return;
        }

        $this->firstContestWithAward = Contest::query()
            ->where('circuit_id', $this->contest->circuit_id)
            ->whereKeyNot($this->contest->id)
            ->whereHas('contestAwards')
            ->orderBy('id')
            ->first();
    }

    protected function loadAwardsSet(): void
    {
        $contestAwardsSet = ContestAward::where('contest_id', $this->contest->id)
            ->orderBy('section_code', 'asc')
            ->orderBy('is_award', 'desc')
            ->orderBy('award_code', 'asc')
            ->get();

        $this->contestAwardsSet = $contestAwardsSet->groupBy(function ($item) {
            return $item->section_code ?? '..';
        })->toArray();
    }

    protected function loadContestData(): void
    {
        // contest > contestSections > contestAwards
        $this->contestWithData = Contest::with(['contestSections.contestAwards'])
            ->find($this->contest->id);
        $this->firstSectionWithAward = $this->contestWithData
            ?->contestSections
            ->first(fn (ContestSection $section):bool => $section->contestAwards->isNotEmpty());
    }
    // act copy
    public function applyAwardFromFirstSection(string $toSectionId): void
    {
        $this->loadContestData();
        //
        if ($this->firstSectionWithAward === null) {
            return;
        }
        // pick toSectionId > toSection
        $toSection = $this->contestWithData
            ?->contestSections
            ->firstWhere('id', $toSectionId);
        // check
        if ($toSection === null || $toSection->is($this->firstSectionWithAward)) {
            return;
        }
        // do the job
        app(ApplyAwardFromSectionToSectionAction::class)->execute( $toSection, $this->firstSectionWithAward);
        //
        // $this->loadCircuitData();
        $this->loadContestData();
        $this->loadAwardsSet();
        // ad
        session()->flash('success', __('Awards copied from :section.', [
            'section' => trim($this->firstSectionWithAward->code.' '.$this->firstSectionWithAward->name_en),
        ]));
    }
    //
    public function applyAwardFromFirstContest(): void
    {
        $this->loadCircuitData();

        if ($this->firstContestWithAward === null) {
            return;
        }

        app(ApplyAwardFromContestToContestAction::class)
            ->execute($this->contest, $this->firstContestWithAward);

        $this->loadCircuitData();
        $this->loadContestData();
        $this->loadAwardsSet();

        session()->flash('success', __('Awards copied from :contest.', [
            'contest' => $this->firstContestWithAward?->name_en,
        ]));
    }

}; ?>

<div>
    <x-slot name="header">
        <h2 class="fyk text-2xl font-medium text-gray-900">
            {{ __('Contest Awards') }}
        </h2>
        <hr class="mb-4" />
        <x-yapcp.organization.design.contest-nav :contest="$contest" active="awards" />
        <hr class="mb-2" />
        <livewire:organization.design.contest-award.award-nav :contest="$contest" />
        <hr class="mb-2" />
        <x-yapcp.header-link 
            txt="Back to User dashboard" 
            url="{{ route('user.dashboard') }}" />
		<x-yapcp.header-link 
			txt="Organization dashboard" 
            url="{{ route('organization.dashboard', ['organization' => $organization]) }}" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                <!-- success -->
                @if (session('success'))
                <div class="fyk text-2xl float-end font-medium rounded-md px-4 py-2">
                    {{ session('success') }}
                </div>
                <hr />
                @endif

                <!-- errors list -->
                @if ($errors->any())
                <br />
                <div class="mb-4">
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li class="text-red-600">❌ {{ $error }} 👈</li>
                        @endforeach
                    </ul>
                </div>
                <br />
                @endif

                @if ($firstContestWithAward)
                    <x-secondary-button
                        class="mb-4"
                        wire:click="applyAwardFromFirstContest"
                        wire:loading.attr="disabled">
                        {{ __('Copy Awards from :contest', ['contest' => $firstContestWithAward->name_en]) }}
                    </x-secondary-button>
                @endif

                @if (!$contestAwardsSet)
                <!-- An empty set -->
                <h3>
                    {{ __('Add first Award to your Contest') }}
                </h3>
                <x-yapcp.inline-link 
                    txt="Add Award"
                    url="{{ route('organization.design.contest-award.add', ['contest' => $contest]) }}" />
                @else
                <!-- Not empty set -->
                <x-yapcp.inline-link 
                    txt="Add Another Award"
                    url="{{ route('organization.design.contest-award.add', ['contest' => $contest]) }}" />

                @if (!empty($contestAwardsSet['..']))
                    <div class="my-4 border p-4">
                        <div class="fyk text-2xl mb-4">
                            {{ __('Contest Awards') }}
                        </div>
                        <ul>
                            @foreach ($contestAwardsSet['..'] as $contestAward)
                                <li class="font-mono my-2 px-4 py-2">
                                    {{ $contestAward['is_award'] ? '🏆' : '🎖️' }}
                                    {{ $contestAward['award_code'] }}
                                    {{ $contestAward['award_name'] }}<br />
                                    <x-yapcp.inline-link
                                        txt="Modify"
                                        url="{{ route('organization.design.contest-award.modify', ['contest_award' => $contestAward['id']]) }}" />
                                    <x-yapcp.inline-link
                                        txt="Remove"
                                        url="{{ route('organization.design.contest-award.remove', ['contest_award' => $contestAward['id']]) }}" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @foreach ($contestWithData?->contestSections ?? [] as $section)
                    @php
                        $prizeSet = $contestAwardsSet[$section->code] ?? [];
                    @endphp
                    <div class="my-4 border p-4">
                        <div class="fyk text-2xl mb-4">
                            {{ __('Section Code: :code', ['code' => $section->code]) }}
                            @if ($section->name_en)
                                <span class="text-base font-normal text-gray-600">— {{ $section->name_en }}</span>
                            @endif
                        </div>

                        @if ($firstSectionWithAward && $section->isNot($firstSectionWithAward))
                            <x-secondary-button
                                class="mb-4"
                                wire:click="applyAwardFromFirstSection('{{ $section->id }}')"
                                wire:loading.attr="disabled">
                                {{ __('Copy Awards from :section', ['section' => trim($firstSectionWithAward->code.' '.$firstSectionWithAward->name_en)]) }}
                            </x-secondary-button>
                        @endif

                        @if (count($prizeSet) > 0)
                            <ul>
                                @foreach ($prizeSet as $contestAward)
                                    <li class="font-mono my-2 px-4 py-2">
                                        {{ $contestAward['is_award'] ? '🏆' : '🎖️' }}
                                        {{ $contestAward['award_code'] }}
                                        {{ $contestAward['award_name'] }}<br />
                                        <x-yapcp.inline-link
                                            txt="Modify"
                                            url="{{ route('organization.design.contest-award.modify', ['contest_award' => $contestAward['id']]) }}" />
                                        <x-yapcp.inline-link
                                            txt="Remove"
                                            url="{{ route('organization.design.contest-award.remove', ['contest_award' => $contestAward['id']]) }}" />
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm text-gray-500 italic px-4 py-2">
                                {{ __('No awards assigned to this section yet.') }}
                            </p>
                        @endif
                    </div>
                @endforeach

                <hr class="my-4" />

                <p class="text-sm">
                    {{ __("Legend: 🏆 / Prize valid for distinction, 📜 / prize in any case")}}
                </p>
                @endif
            </div>
        </div>
    </div>
    <!-- -->
    <x-footer-app />
</div>
