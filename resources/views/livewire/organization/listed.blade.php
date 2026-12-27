<?php

/**
 * organization  list - for all
 *
 * Order by country and organization name
 *
 */

use App\Models\Organization;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;


new class extends Component {
    use WithPagination;

    // mount() no
    // render() no
    // with() yes
    /**
     * list exclude all names like .admin 
     * but also .organization .federation and so on
     *
     * ascii('/') > ascii('.') 
     * @return array
     */
    public function with(): array
    {
        $user = Auth::user();
        // solo se l'utente non è admin escludo i gruppi .qualcosa
        $allOrganizationSet = Organization::query()
            ->with(['country'])
            ->when(!Auth::user()?->isAdmin(), function ($query) {
                $query->where('name', '>', '/');
            })
            ->orderBy('country_id', 'asc')
            ->orderBy('name', 'asc')
            ->paginate(10);
        // solo se utente non è admin crea un array delle organization in cui è
        $userOrgIds = $user && !$user->isAdmin()
            ? $user->activeUserRoles()->whereNotNull('organization_id')->pluck('organization_id')->toArray()
            : [];

        return [
            'allOrganizationSet' => $allOrganizationSet,
            'userOrgIds'         => $userOrgIds,
        ];
    }

}; ?>

<div>
    <x-slot name="header">
        <h2 class="fyk text-2xl font-medium text-gray-900">
            {{ __("Organisations Board") }}
        </h2>
        <p class="small">
            {{ __("Ordered by country, then Organisation name") }}<br />
            {{ __("Photography clubs, associations, groups, and anyone who organises or may organise competitions are all covered by the term ‘Organisation’") }}<br />
        </p>
        <hr class="mb-4 mt-4" />
        <x-yapcp.header-link 
            txt="Back to User dashboard" 
            url="{{ route('user.dashboard') }}" />
        <x-yapcp.header-link 
            txt="Add a new Organisation" 
            url="{{ route('organization.add') }}" />
            <!-- {{ __("Add a new Organisation")}} -->
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">

                <!-- success -->
                @if (session('success'))
                <div class="fyk text-2xl float-end font-medium rounded-md px-4 py-2">
                    {{ session('success') }}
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

                @if ($allOrganizationSet->isEmpty())
                <!-- empty set -->
                    <h3 class="fyk text-2xl font-medium text-gray-900">
                        {{ __("There are no Organizations in platform, at now. Add one?") }}
                    </h3>
                @else
                <!-- not empty / use dl dt dd instead of table tr td -->
                <dl class="space-y-6">
                    @foreach($allOrganizationSet as $organization)
                        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-500 hover:border-indigo-300 transition-colors relative">
                            <dt class="fyk text-2xl font-bold text-indigo-700">
                                {{ $organization->country?->flag_code }} {{ $organization->country?->country }} 
                                <br />
                                {{ $organization->name }}
                            </dt>

                            <dd class="mt-2">
                                {{ __('Contact') }}: &nbsp; <br/>
                                {{ ($organization->contact) ? $organization->contact : 'N\A'}}
                            </dd>

                            <dd class="mt-2 text-gray-600 flex items-center">
                                {{ __('email') }}: &nbsp; {{ $organization->email }}
                            </dd>

                            <dd class="mt-2 text-sm text-gray-500 italic flex items-center">
                                {{ __('website') }}: &nbsp;
                                <a href="{{ $organization->website }}" target="_blank" >
                                    {{ $organization->website }} &nbsp;&nbsp; ↗️
                                </a>
                            </dd>
                            <dd class="mt-2 text-sm text-gray-500 italic flex items-center">
                                @if ($organization->name > '/')
                                <!-- all normal organization -->
                                <!-- all registered user -->
                                @if (!in_array($organization->id, $userOrgIds))
                                <x-yapcp.inline-link
                                    txt="Add me to"
                                    url="{{ route('organization.user.add', ['organization' => $organization]) }}" />
                                    @endif
                                    @if (auth()->user()?->isAdmin())
                                <!-- admin only -->
                                <x-yapcp.inline-link
                                    txt="Remove"
                                    url="{{ route('organization.remove', ['organization' => $organization]) }}" />
                                    @endif
                                @endif
                                @if (auth()->user()?->isAdmin() || in_array($organization->id, $userOrgIds))
                                <!-- organization member or admin -->
                                <x-yapcp.inline-link
                                    txt="Org Dashboards"
                                    url="{{ route('organization.dashboard', ['organization' => $organization]) }}" />
                                <!-- organization member or admin -->
                                <x-yapcp.inline-link
                                    txt="Update"
                                    url="{{ route('organization.modify', ['organization' => $organization]) }}" />
                                @endif
                            </dd>

                        </div>
                    @endforeach
                </dl>

                <div class="mt-8">
                    {{ $allOrganizationSet->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
    <!-- -->
    <x-footer-app />
</div>
