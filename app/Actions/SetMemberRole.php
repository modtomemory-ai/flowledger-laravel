<?php

namespace App\Actions;

use App\Models\Organization;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SetMemberRole
{
    public function execute(Organization $org, User $actor, string $email, string $role): void
    {
        DB::transaction(function () use ($org, $actor, $email, $role) {
            $org = Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('manage', $org);
            $target = User::where('email', $email)->firstOrFail();
            $mayManageAdmins = $org->members()->whereKey($actor->id)->wherePivot('role', 'owner')->exists();
            $allowed = $mayManageAdmins ? ['administrator', 'developer', 'viewer'] : ['developer', 'viewer'];
            abort_unless(in_array($role, $allowed, true), 403);
            $current = DB::table('organization_memberships')->where(['organization_id' => $org->id, 'user_id' => $target->id])->value('role');
            abort_if($target->id === $actor->id || ($current && ! in_array($current, $allowed, true)), 403);
            $org->members()->syncWithoutDetaching([$target->id => ['role' => $role]]);
            Audit::record($org->id, 'membership.'.$role, (string) $target->id, $actor->id);
        });
    }
}
