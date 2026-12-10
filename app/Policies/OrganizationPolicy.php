<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function view(User $user, Organization $org): bool
    {
        return $user->canAccessTenant($org);
    }

    public function operate(User $user, Organization $org): bool
    {
        return $user->organizations()->whereKey($org->id)->wherePivotIn('role', ['owner', 'administrator', 'developer'])->exists();
    }

    public function manage(User $user, Organization $org): bool
    {
        return $user->organizations()->whereKey($org->id)->wherePivotIn('role', ['owner', 'administrator'])->exists();
    }
}
