<?php

/**
 * Organization dashboard
 *
 * access granted to alla organization members and admin
 *
 * TODO contest query are related to link in progress
 *
 */

use App\Jobs\WriteContestCatalogPagesJob;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\Organization;
use App\Models\UserContact;
use App\Models\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Batch;
use Livewire\Volt\Component;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;


new class extends Component {

    public Organization $organization;
    public UserContact $userContact;
    public $organizationMembersList;

    public $designContestsSet;
    public $beforeJuryContestsSet;
    public $juryWorkContestsSet;
    public $afterJuryContestsSet;
    public $afterRevelationDay;
    public $pastContestsSet;

    public function mount(Organization $organization)
    {
        $this->organization = $organization;
        $this->userContact = Auth::user()->contact;

        $now = now();

        $this->organizationMembersList = UserContact::query()
        ->with(['userRoles' => function ($query) use ($now) {
            $query->where('role_opening', '<=', $now)
                   ->where('organization_id', $this->organization->id)
                   ->where('role_closing', '>=', $now);
        }])
        ->whereHas('userRoles', function (Builder $query) use ($now) {
            $query->where('role_opening', '<=', $now)
                   ->where('organization_id', $this->organization->id)
                   ->where('role_closing', '>=', $now);
            })
            ->orderBy('user_contacts.last_name', 'asc')
            ->orderBy('first_name', 'asc')
            ->get();

        // 1. contest in design have now < day_1_opening
        $this->designContestsSet = Contest::query()
            ->where('organization_id', $organization->id)
            ->where('day_1_opening', '>', $now)
            ->orderBy('day_1_opening', 'desc')
            ->get();
        // 2. contest check before jury 
        $this->beforeJuryContestsSet = Contest::query()
            ->where('organization_id', $organization->id)
            ->where('day_1_opening', '<=', $now)
            ->where('day_3_jury_opening', '>', $now)
            ->orderBy('day_1_opening', 'desc')
            ->get();
        // 3. contest Jury window
        $this->juryWorkContestsSet = Contest::query()
            ->where('organization_id', $organization->id)
            ->where('day_3_jury_opening', '<=', $now)
            ->where('day_4_jury_closing', '>=', $now)
            ->orderBy('day_1_opening')
            ->get();
        // 4. past jury
        $this->afterJuryContestsSet = Contest::query()
            ->where('organization_id', $organization->id)
            ->where('day_4_jury_closing', '<=', $now)
            ->where('day_8_closing', '>=', $now)
            ->orderBy('day_1_opening')
            ->get();
        // 5. past Revelation Day
        $this->afterRevelationDay = Contest::query()
            ->where('organization_id', $organization->id)
            ->where('day_5_revelations', '<=', $now)
            ->where('day_8_closing', '>=', $now)
            ->orderBy('day_1_opening')
            ->get();
        // 6. past contest have now > day_8_closing
        $this->pastContestsSet = Contest::query()
            ->where('organization_id', $organization->id)
            ->where('day_8_closing', '<', $now)
            ->orderBy('day_1_opening')
            ->get();
    }

    /**
     * For every contestParticipant start a job
     * to notify result
     *
     * @param string $contestId
     * @return void
     */
    public function revelationResults(string $contestId): void
    {
        $contest = Contest::findOrFail($contestId);
        $contestParticipants = ContestParticipant::where('contest_id', $contestId)
            ->get();

        $batch = Bus::batch([])->then(function (Batch $batch) {
            // log
        })->dispatch();
        //
        foreach($contestParticipants as $contestParticipant) {
            if ($contestParticipant->userContact) {
                $batch->add(new SendJuryResultJob($contest, $contestParticipant->userContact));
            }
        }

        session()->flash('success', __("Started Job for Result Notification"));

    }

    /**
     * For the contest develop a minimal cotalog
     *
     * @param string $contestId
     * @return void
     */
    public function writeCatalog(string $contestId): void
    {
        $contest = Contest::findOrFail($contestId);
        $batch = Bus::batch([])->then(function (Batch $batch) {
            // log
        })->dispatch();

        //
        $batch->add(new WriteContestCatalogPagesJob($contest));

        session()->flash('success', __("Started Job for Write Catalog"));

    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="fyk font-semibold text-2xl text-gray-800 leading-tight fyk">
            {{ __(':name Dashboard' , ['name' => $organization->name] ) }}
        </h2>
        <hr class="mb-4" />
        <x-yapcp.header-link 
            txt="Back to User dashboard" 
            url="{{ route('user.dashboard') }}" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                <!-- success -->
                @if (session('success'))
                <div class="fyk text-2xl float-end font-medium rounded-md px-4 py-2">
                    ✅ {{ session('success') }}
                </div>
                @endif

                <!-- errors list -->
                @if ($errors->any())
                <div>
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li class="text-red-600">❌ {{ $error }} 👈</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Members") }}
                </h3>
                <x-yapcp.inline-link 
                    txt="Members list" 
                    url="{{ route('organization.user.listed', ['organization' => $organization]) }}" />
                <x-yapcp.inline-link 
                    txt="Add new Member" 
                    url="{{ route('organization.user.add', ['organization' => $organization]) }}" />
                <dl class="space-y-6">
                    @foreach ($organizationMembersList as $organizationMember)
                    <div class="sm:col-span-1 mb-4">
                        <dt class="mt-1 text-lg text-gray-900 font-semibold">
                            {{ $organizationMember->last_name }}, {{ $organizationMember->first_name }}
                        </dt>
                        @foreach ($organizationMember->userRoles as $userRole)
                        <dd class="text-sm font-medium text-gray-500">
                            {{ $userRole->role }}, {{ __('upto') }} {{ $userRole->role_closing->format('Y-m-d') }}
                        </dd>
                        @endforeach
                    </div>
                    @endforeach
                </dl>

                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Contests") }}
                </h3>
                <x-yapcp.inline-link 
                    txt="Contests List" 
                    url="{{ route('organization.contest.listed', ['organization' => $organization]) }}" />
                <x-yapcp.inline-link 
                    txt="Design new Contest" 
                    url="{{ route('organization.design.contest.make', ['organization' => $organization]) }}" />
                <x-yapcp.inline-link 
                    txt="Design new Circuit" 
                    url="{{ route('organization.design.circuit.make', ['organization' => $organization]) }}" />

                @if ($designContestsSet->isNotEmpty())
                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Future Contests | Circuits") }}
                </h3>
                    @foreach ($designContestsSet as $contest)
                    @if ($contest->is_circuit)
                    <x-yapcp.inline-link 
                        txt="{{ ($contest->name_en) ? $contest->name_en : $contest->id }}" 
                        url="{{ route('organization.design.circuit.modify-name', ['contest' => $contest]) }}" />
                    @else
                    <x-yapcp.inline-link 
                        txt="{{ ($contest->name_en) ? $contest->name_en : $contest->id }}" 
                        url="{{ route('organization.design.contest.modify-name', ['contest' => $contest]) }}" />
                    @endif
                    @endforeach
                @else
                <h3 class="fyk text-xl font-bold mb-4">
                    {{ __("Future Contest, no") }}
                </h3>
                @endif

                @if ($beforeJuryContestsSet->isNotEmpty())
                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Manage Contests / Before Jury") }}
                </h3>
                    @foreach ($beforeJuryContestsSet as $contest)
                <div class="fyk text-2xl font-bold mb-4">
                    {{ $contest->name_en }}
                </div>
                <x-yapcp.inline-link 
                    txt="{{ __('Participant Status') }}" 
                    url="{{ route('organization.contest-participant.listed', ['contest' => $contest]) }}" />
                <x-yapcp.inline-link 
                    txt="{{ __('Applied Works Review') }}" 
                    url="{{ route('organization.contest-work.listed', ['contest' => $contest]) }}" />
                <x-yapcp.inline-link 
                    txt="{{ __('No more waiting Works') }}" 
                    url="{{ route('organization.contest-waiting.resolve', ['contest' => $contest]) }}" />
                    @endforeach
                @endif

                @if ($juryWorkContestsSet->isNotEmpty())
                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Manage Contests / During Jurors work") }}
                </h3>
                    @foreach ($juryWorkContestsSet as $contest)
                    <div class="fyk text-2xl">
                        {{ $contest-> name_en}}
                        <br />
                        &nbsp;&nbsp;&nbsp;&nbsp;
                        <x-yapcp.inline-link 
                            txt="Jury Dashboard" 
                            url="{{ route('organization.contest-jury.juror-board', ['contest' => $contest] ) }}" />
                        <x-yapcp.inline-link 
                            txt="📥 Results NOTIFY" 
                            wire:click="revelationResults('{{$contest->id}}')"
                            url="#" />
                    </div>
                    @endforeach
                @endif

                @if ($afterJuryContestsSet->isNotEmpty())
                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Manage Contests / After Jury work") }}
                </h3>
                    @foreach ($afterJuryContestsSet as $contest)
                    <x-yapcp.inline-link 
                        txt="{{ $contest->name_en }}" 
                        url="{{ route('organization.design.contest.modify-name', ['contest' => $contest]) }}" />
                    @endforeach
                @endif

                @if ($afterRevelationDay->isNotEmpty())
                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Manage Contests / After Revelation Day") }}
                </h3>
                    @foreach ($afterRevelationDay as $contest)
                    <x-yapcp.inline-link 
                        txt="Write Catalog"
                        wire:click="writeCatalog('{{$contest->id}}')"
                        url="#" />
                    @endforeach
                @endif

                @if ($pastContestsSet->isNotEmpty())
                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Closed Contests") }}
                </h3>
                    @foreach ($pastContestsSet as $contest)
                <x-yapcp.inline-link 
                    txt="{{ $contest->name_en }}" 
                    url="{{ route('organization.design.contest.modify-name', ['contest' => $contest]) }}" />
                    @endforeach
                @endif

                <h3 class="fyk text-2xl font-bold mb-4">
                    {{ __("Organization") }}
                </h3>
                <x-yapcp.inline-link 
                    txt="Update Org Infos" 
                    url="{{ route('organization.modify', ['organization' => $organization]) }}" />

            </div>
        </div>
    </div>
    <!-- -->
    <x-footer-app />
</div>
