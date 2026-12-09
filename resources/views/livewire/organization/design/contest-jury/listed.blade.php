<?php

/**
 * Organization Contest Design / ContestJury list for every section the jury list
 */

use App\Actions\Yapcp\ApplyJuryFromJuryAction;
use App\Models\Contest;
use App\Models\ContestSection;
use App\Models\Organization;
use Livewire\Volt\Component;

new class extends Component
{
    public Contest $contest;

    public Organization $organization;

    public $contestWithData;

    public bool $noSections;

    public ?ContestSection $firstSectionWithJury = null;

    public function mount(Contest $contest): void
    {
        $this->contest = $contest;
        $this->organization = $contest->organization;

        $this->loadContestData();
    }

    public function applyJuryFromFirstSection(string $toSectionId): void
    {
        $this->loadContestData();

        if ($this->firstSectionWithJury === null) {
            return;
        }

        $toSection = $this->contestWithData
            ?->contestSections
            ->firstWhere('id', $toSectionId);

        if ($toSection === null || $toSection->is($this->firstSectionWithJury)) {
            return;
        }

        app(ApplyJuryFromJuryAction::class)->execute($toSection, $this->firstSectionWithJury);

        $this->loadContestData();

        session()->flash('success', __('Jury copied from :section.', [
            'section' => trim($this->firstSectionWithJury->code.' '.$this->firstSectionWithJury->name_en),
        ]));
    }

    protected function loadContestData(): void
    {
        // eager loading
        // contest > contestSections > contestJuries > userContact > country
        $this->contestWithData = Contest::with(['contestSections.contestJuries.userContact.country'])
            ->find($this->contest->id);

        $this->firstSectionWithJury = $this->contestWithData
            ?->contestSections
            ->first(fn (ContestSection $section): bool => $section->contestJuries->isNotEmpty());
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="fyk text-2xl font-medium text-gray-900">
            {{ __('Contest Jury/Juries') }}
        </h2>
        <hr class="mb-4" />
        <x-yapcp.organization.design.contest-nav :contest="$contest" active="juries" />
        <hr class="mb-2" />
        <livewire:organization.design.contest-jury.jury-nav :contest="$contest" />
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

                @if ($contestWithData->contestSections->isEmpty())
                <h3>
                    {{ __('Add first Section n theme to your Contest') }}
                </h3>
                <x-yapcp.inline-link 
                    txt="Add Section"
                    url="{{ route('organization.design.contest-section.add', ['contest' => $contest]) }}" />
                @else
                <h3>
                    {{ __('Section n themes Jurors List') }}
                </h3>
                <dl>
                    @foreach ($contestWithData->contestSections as $section)
                    <div wire:key="section-{{ $section->id }}" class="mb-4 w-half">
                        <dt class="fyk text-2xl font-medium text-gray-900">
                            {{ $section->code }}
                            {{ $section->name_en }}
                        </dt>
                        <div class="flex flex-wrap items-center gap-4">
                            <x-yapcp.inline-link 
                                txt="Add Juror" 
                                url="{{ route('organization.design.contest-jury.add1', ['contest_section' => $section]) }}" />
                            @if ($firstSectionWithJury && $section->isNot($firstSectionWithJury))
                            <x-secondary-button
                                class="mb-4"
                                wire:click="applyJuryFromFirstSection('{{ $section->id }}')"
                                wire:loading.attr="disabled">
                                {{ __('Copy jury from :section', ['section' => trim($firstSectionWithJury->code.' '.$firstSectionWithJury->name_en)]) }}
                            </x-secondary-button>
                            @endif
                        </div>
                        @if ($section->contestJuries->isEmpty())
                        <dd>
                            {{ __('❌ No jurors for that section - theme, add ASAP')}}
                        </dd>
                        @else
                            @foreach ($section->contestJuries as $juror)
                        <dd wire:key="juror-{{ $juror->id }}" class="w-auto inline-float">
                            {{ ($juror->is_president) ? __("Jury President") : __("Juror") }} 
                            {{ __("From") }}
                            {{ $juror->userContact?->country?->flag_code }} 
                            {{ $juror->userContact?->country?->country }} <br>
                            {{ $juror->userContact?->last_name }}, 
                            {{ $juror->userContact?->first_name }}<br>
                            {{ ($juror->qualify) ? $juror->qualify : 'Juror' }}<br>
                            <x-yapcp.inline-link
                                txt="Modify" 
                                url="{{ route('organization.design.contest-jury.modify', ['contest_jury' => $juror]) }}" />
                            <x-yapcp.inline-link
                                txt="Remove" 
                                url="{{ route('organization.design.contest-jury.remove', ['contest_jury' => $juror]) }}" />
                        </dd>
                        @endforeach
                        @endif
                    </div>
                    <hr class="my-4" />
                    @endforeach
                </dl>
                @endif
            </div>
        </div>
    </div>
    <!-- -->
    <x-footer-app />
</div>
