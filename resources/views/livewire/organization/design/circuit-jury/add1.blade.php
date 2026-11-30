<?php

/**
 * Organization Contest design / add a juror to ContestJury
 * 1st of 3 - ask and check email, if present in platform:
 * - miss > 2nd of 3
 * - present > 3rd of 3 (skip 2nd)
 *
 * Note: that's CIRCUIT 
 */

use App\Models\Contest;
use App\Models\ContestSection;
use App\Models\Organization;
use App\Models\UserContact;
use Livewire\Attributes\Session;
use Livewire\Volt\Component;

new class extends Component {
    public Contest $contest;
    public ContestSection $contestSection;
    public Organization $organization;
    public bool $isGeneral = false;
    // form fields
    public string $contestJurorEmail;

    public function mount(Contest $contest, ?ContestSection $contest_section = null)
    {
        $this->contest = $contest;
        $this->organization = $this->contest->organization;
        if ($contest_section) {
            $this->isGeneral = false;
            $this->contestSection = $contest_section;
        } else {
            $this->isGeneral = true;
        }
        
        // clean
        session()->forget('contest_juror_id');
        session()->forget('contest_juror_email');
    }

    public function rules()
    {
        return [
            'contestJurorEmail' => 'required|email|max:255',
        ];

    }

    public function checkEmail()
    {
        $validated = $this->validate();
        session()->put('contest_juror_email', $validated['contestJurorEmail']);

        $userContact = UserContact::where('email', $validated['contestJurorEmail'])
            ->first();
        if ($userContact) {
            session()->put('contest_juror_id', $userContact->id);
            // know, skip add2, land to add3 - add Juror
            return redirect()
                ->route('organization.design.circuit-jury.add3', ['contest' => $this->contest, 'contest_section' => $this->contestSection ?? '' ])
                ->with('success', __('Juror found then added to contest, enjoy!'));
        } else {
            // unknow, who is? - land to add2
            return redirect()
                ->route('organization.design.circuit-jury.add2', ['contest' => $this->contest, 'contest_section' => $this->contestSection ?? '' ])
                ->with('success', __("Juror email not found; New. Who is?"));
        }

    }


}; ?>

<div>
    <x-slot name="header">
        <h2 class="fyk text-2xl font-medium text-gray-900">
            {{ __('Add Contest Juror / 1st of 3') }}
        </h2>
        <hr class="mb-4" />
        <x-yapcp.organization.design.contest-nav :contest="$contest" active="juries" />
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

                <!--  -->
                <p class="fyk text-2xl font-medium text-gray-900">
                    {{ __('We ask first the juror email, to check if this email address is already registered in yaPCP platform') }}
                </p>
                <form wire:submit="checkEmail">
                    @csrf

                    <!-- contestSectionNameEn -->
                    <div class="mb-4">
                        <x-input-label for="contestJurorEmail" :value="__('Juror email')" />
                        <x-text-input wire:model="contestJurorEmail" id="contestJurorEmail" name="contestJurorEmail" 
                            class="block mt-1 w-full" type="email" required />
                        <x-input-error for="contestJurorEmail" class="mt-2" />
                    </div>

                    <br style="clear:both;" />

                    <x-button class="mt-2 ms-4">
                        {{ __('Check if present') }}
                    </x-button>
                </form>
                <!--/ -->

            </div>
        </div>
    </div>
    <!-- -->
    <x-footer-app />
</div>
