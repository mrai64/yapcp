<?php

namespace App\Policies;

use App\Models\Contest;
use App\Models\ContestCatalogPage;
use App\Models\Organization;
use App\Models\User;

class ContestCatalogPagePolicy
{
    /**
     * Determine whether the user can view any models.
     *
     * all can
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ContestCatalogPage $contestCatalogPage): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     *
     * can: when user is member of organization who design and manage contest
     *
     * @param User $user
     * @param Contest $contest
     *
     * use: $this->authorize('create', •[Contest::class, $this->contest]);
     */
    public function create(User $user, ?Contest $contest = null): bool
    {
        // no admin

        $organizationId = ($contest) ? $contest->organization_id : null;
        $evaluate = ($organizationId && $user->isMemberOfOrganization($organizationId));
        // Log
        return $evaluate;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ContestCatalogPage $contestCatalogPage): bool
    {
        // admin: can
        if ($user->isAdmin()) {
            return true;
        }
        //
        $organizationId = $contestCatalogPage->contest->organization_id;
        $evaluate = ($organizationId && $user->isMemberOfOrganization($organizationId));
        // Log
        return $evaluate;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ContestCatalogPage $contestCatalogPage): bool
    {
        // admin: can
        if ($user->isAdmin()) {
            return true;
        }
        //
        $organizationId = $contestCatalogPage->contest->organization_id;
        $evaluate = ($organizationId && $user->isMemberOfOrganization($organizationId));
        // Log
        return $evaluate;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ContestCatalogPage $contestCatalogPage): bool
    {
        // admin: can
        if ($user->isAdmin()) {
            return true;
        }
        //
        $organizationId = $contestCatalogPage->contest->organization_id;
        $evaluate = ($organizationId && $user->isMemberOfOrganization($organizationId));
        // Log
        return $evaluate;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ContestCatalogPage $contestCatalogPage): bool
    {
        return false;
    }
}
