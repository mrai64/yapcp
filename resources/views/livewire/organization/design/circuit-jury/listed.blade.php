<?php

/**
 * Organization Contest Design / ContestJury list for Circuit
 * Unlike competition juries, the jury for the Circuit is -or may also be- ‘general’, not tied to a specific theme or section
 *
 */

use App\Models\Contest;
use App\Models\ContestJury;
use App\Models\Organization;
use Livewire\Volt\Component;

new class () extends Component {

    public Contest $contest;
    public Organization $organization;
    public $circuitWithData; // general
    public $contestWithData; // section
    public bool $noSections;
    //
    public function mount(Contest $contest)
    {
        $this->contest = $contest;
        $this->organization = $contest->organization;

        // eager loading
        $this->circuitWithData = ContestJury::where('contest_id', $contest->id)
            ->general()
            ->with('userContact.country')
            ->get();
        // contest > contestSections > contestJuries > userContact
        $this->contestWithData = Contest::with(['contestSections.contestJuries.userContact'])
            ->find($contest->id);
    }
    // that's all, folks!
}; ?>

<div>
    <x-slot name="header">
        <h2 class="fyk text-2xl font-medium text-gray-900">
            {{ __('Jury for Circuit') }}
        </h2>
        <hr class="mb-4" />
        <x-yapcp.organization.design.circuit-nav :circuit="$contest" active="juries" />
        <hr class="mb-2" />
        <livewire:organization.design.circuit-jury.jury-nav :contest="$contest" />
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
                <div class="mb-4">
                    <br />
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li class="text-red-600">❌ {{ $error }} 👈</li>
                        @endforeach
                    </ul>
                    <br />
                </div>
                @endif

                @if ($circuitWithData->isEmpty())
                <h3 class="fyk text-2xl font-medium text-gray-900">
                    {{ __('Add first member of General Circuit Jury') }}
                </h3>
                <x-yapcp.inline-link 
                    txt="Add General Juror"
                    url="{{ route('organization.design.circuit-jury.add1', ['contest' => $contest]) }}" />
                @else
                <h3 class="fyk text-2xl font-medium text-gray-900">
                    {{ __('General Circuit Jury') }}
                </h3>
                    @foreach ($circuitWithData as $juror)
                <dd class="w-auto inline-float">
                    {{ ($juror->is_president) ? __("Jury President") : __("Juror") }} 
                    {{ __("From") }}
                    {{ $juror->userContact->country->flag_code }} 
                    {{ $juror->userContact->country->country }} <br>
                    {{ $juror->userContact->last_name }}, 
                    {{ $juror->userContact->first_name }}<br>
                    {{ ($juror->qualify) ? $juror->qualify : 'Juror' }}<br>
                    <x-yapcp.inline-link
                        txt="Modify" 
                        url="{{ route('organization.design.circuit-jury.modify', ['contest_jury' => $juror]) }}" />
                    <x-yapcp.inline-link
                        txt="Remove" 
                        url="{{ route('organization.design.circuit-jury.remove', ['contest_jury' => $juror]) }}" />
                </dd>
                    @endforeach
                @endif

                @if ($contestWithData->contestSections->isEmpty())
                <h3 class="fyk text-2xl font-medium text-gray-900 mt-4">
                    {{ __('Add first Section n theme to your Circuit') }}
                </h3>
                    @foreach ($contestWithData->contestSection as $section)
                <x-yapcp.inline-link 
                    txt="Add Juror for " . {{ $section->code }} . ' ' . {{$section->name_en}}  
                    url="{{ route('organization.design.circuit-jury.add1', ['contest' => $contest, 'contest_section' => $section]) }}" />
                    @endforeach
                @else
                <h3 class="fyk text-2xl font-medium text-gray-900 mt-4">
                    {{ __('Section n themes Jurors List') }}
                </h3>
                <dl>
                    @foreach ($contestWithData->contestSections as $section)
                    <div class="mb-4 w-half">
                        <dt class="fyk text-2xl font-medium text-gray-900">
                            {{ $section->code ?? ''}}
                            {{ $section->name_en ?? 'Circuit'}}
                        </dt>
                        <x-yapcp.inline-link 
                            txt="Add Section Juror for" 
                            url="{{ route('organization.design.circuit-jury.add1', ['contest' => $contest, 'contest_section' => $section]) }}" />
                        @if ($section->contestJuries->isEmpty())
                        <dd>
                            {{ __('❌ No jurors for that section - theme, add ASAP')}}
                        </dd>
                        @else
                            @foreach ($section->contestJuries as $juror)
                        <dd class="w-auto inline-float">
                            {{ ($juror->is_president) ? __("Jury President") : __("Juror") }} 
                            {{ __("From") }}
                            {{ $juror->userContact->country->flag_code }} 
                            {{ $juror->userContact->country->country }} <br>
                            {{ $juror->userContact->last_name }}, 
                            {{ $juror->userContact->first_name }}<br>
                            {{ ($juror->qualify) ? $juror->qualify : 'Juror' }}<br>
                            <x-yapcp.inline-link
                                txt="Modify" 
                                url="{{ route('organization.design.circuit-jury.modify', ['contest_jury' => $juror]) }}" />
                            <x-yapcp.inline-link
                                txt="Remove" 
                                url="{{ route('organization.design.circuit-jury.remove', ['contest_jury' => $juror]) }}" />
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
