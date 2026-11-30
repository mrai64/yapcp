<?php

/**
 * Organization Contest Design / ContestJury list for Circuit.
 *
 * Unlike competition juries, the jury for a Circuit is general
 * (section_id is null), not tied to a specific theme or section.
 */

use App\Models\Contest;
use App\Models\ContestJury;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Volt\Component;

new class extends Component
{
    public Contest $contest;

    public Organization $organization;

    public function mount(Contest $contest): void
    {
        $this->contest = $contest->loadMissing('organization');
        $this->organization = $this->contest->organization;
    }

    /**
     * @return array{jurors: Collection<int, ContestJury>}
     */
    public function with(): array
    {
        return [
            'jurors' => $this->contest
                ->contestJuries()
                ->general()
                ->with('userContact.country')
                ->orderByDesc('is_president')
                ->get(),
        ];
    }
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
            :url="route('user.dashboard')" />
        <x-yapcp.header-link
            txt="Organization dashboard"
            :url="route('organization.dashboard', ['organization' => $organization])" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                @if (session('success'))
                    <div class="fyk text-2xl float-end font-medium rounded-md px-4 py-2">
                        {{ session('success') }}
                    </div>
                    <hr class="clear-both mb-4" />
                @endif

                @if ($errors->any())
                    <div class="mb-4">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li class="text-red-600">❌ {{ $error }} 👈</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <h3 class="fyk text-2xl font-medium text-gray-900">
                        {{ __('General Circuit Jury') }}
                    </h3>

                    @if ($jurors->isNotEmpty())
                        <x-yapcp.inline-link
                            txt="Add General Juror"
                            :url="route('organization.design.circuit-jury.add1', ['contest' => $contest])" />
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @forelse ($jurors as $juror)
                        <div wire:key="juror-{{ $juror->id }}" class="border border-gray-200 rounded-lg p-4 space-y-2">
                            <p class="font-medium text-gray-900">
                                {{ $juror->is_president ? __('Jury President') : __('Juror') }}
                                {{ __('From') }}
                                {{ $juror->userContact?->country?->flag_code }}
                                {{ $juror->userContact?->country?->country }}
                            </p>
                            <p class="text-gray-800">
                                {{ $juror->userContact?->last_name }},
                                {{ $juror->userContact?->first_name }}
                            </p>
                            <p class="text-sm text-gray-600">
                                {{ $juror->qualify ?: __('Juror') }}
                            </p>
                            <div class="flex flex-wrap gap-2 pt-2">
                                <x-yapcp.inline-link
                                    txt="Modify"
                                    :url="route('organization.design.circuit-jury.modify', ['contest_jury' => $juror])" />
                                <x-yapcp.inline-link
                                    txt="Remove"
                                    :url="route('organization.design.circuit-jury.remove', ['contest_jury' => $juror])" />
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full space-y-3">
                            <p class="fyk text-xl text-gray-700">
                                {{ __('Add first member of General Circuit Jury') }}
                            </p>
                            <x-yapcp.inline-link
                                txt="Add General Juror"
                                :url="route('organization.design.circuit-jury.add1', ['contest' => $contest])" />
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    <!-- -->
    <x-footer-app />
</div>
