<?php

/**
 * Organization Contest Design / list of Circuit awards
 *
 */

use App\Models\Contest;
use App\Models\ContestAward;
use App\Models\Organization;
/**
 * Organization Contest Design / list of Circuit awards
 *
 */

use App\Models\Contest;
use App\Models\ContestAward;
use App\Models\Organization;
use Livewire\Volt\Component;

new class () extends Component {
    //
    public Contest $contest;
    public Organization $organization;
    public array $contestAwardsSet;
    //
    public function mount(Contest $contest)
    {
        // 1st: you can:create?
        $this->authorize('create', [ContestAward::class, $contest]);
        //
        $this->contest = $contest;
        $this->organization = $contest->organization;
        // Collection
        $contestAwardsSet = ContestAward::where('contest_id', $this->contest->id)
            ->whereNull('section_id') //        global
            ->orderBy('is_award', 'desc') //    first true
            ->orderBy('section_code', 'asc') // 
            ->get();
        // array 
        $this->contestAwardsSet = $contestAwardsSet->toArray();
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="fyk text-2xl font-medium text-gray-900">
            {{ __('Circuit Awards List') }}
        </h2>
        <hr class="mb-4" />
        <x-yapcp.organization.design.circuit-nav :circuit="$contest" active="awards" />
        <hr class="mb-2" />
        <livewire:organization.design.circuit-award.award-nav :contest="$contest" />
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

                @if (!$contestAwardsSet)
                <!-- An empty set -->
                <h3>
                    {{ __('Add first Award to your Circuit') }}
                </h3>
                <x-yapcp.inline-link 
                    txt="Add Award"
                    url="{{ route('organization.design.circuit-award.add', ['contest' => $contest]) }}" />

                @else
                <!-- Not empty set -->
                <x-yapcp.inline-link 
                    txt="Add Another Award"
                    url="{{ route('organization.design.circuit-award.add', ['contest' => $contest]) }}" />
                
                <div class="my-4 border">
                    <div class="fyk text-2xl mb-4">
                        {{ __("Circuit Awards") }}
                    </div>
                    <ul>
                    @foreach ($contestAwardsSet as $contestAward)
                        <li class="font-mono my-2 px-4 py-2">
                            {{ ($contestAward['is_award'] == 'true') ? '🏆' : '📜' }}
                            {{ $contestAward['award_code'] }} 
                            {{ $contestAward['award_name'] }}<br />
                            <x-yapcp.inline-link
                                txt="Modify"
                                url="{{ route('organization.design.circuit-award.modify', ['contest_award' => $contestAward['id']]) }}" />
                            <x-yapcp.inline-link
                                txt="Remove"
                                url="{{ route('organization.design.circuit-award.remove', ['contest_award' => $contestAward['id']]) }}" />
                        </li>
                    @endforeach
                    </ul>
                </div>

                <hr class="my-4" />

                <p class="text-sm">
                    {{ __("Legend: 🏆 / primary prize, 📜 / secondary prize")}}
                </p>
                @endif
            </div>
        </div>
    </div>
    <!-- -->
    <x-footer-app />
</div>
