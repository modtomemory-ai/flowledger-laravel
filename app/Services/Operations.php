<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class Operations
{
    public function replay(Organization $org, User $user, string $id): void
    {
        Gate::forUser($user)->authorize('operate', $org);
        DB::transaction(function () use ($org, $user, $id) {
            $row = DB::table('webhook_events')->where(['organization_id' => $org->id, 'id' => $id])->lockForUpdate()->firstOrFail();
            abort_unless($row->state === 'failed', 409, 'Only failed events can be replayed.');
            DB::table('webhook_events')->where('id', $id)->update(['state' => 'pending', 'tries' => 0, 'dispatch_after' => now(), 'available_at' => now()]);
            Audit::record($org->id, 'event.replayed', $id, $user->id);
        });
    }

    public function mock(Organization $org, User $user): string
    {
        Gate::forUser($user)->authorize('operate', $org);

        return DB::transaction(function () use ($org, $user) {
            DB::table('integrations')->insertOrIgnore(['id' => (string) Str::uuid(), 'organization_id' => $org->id, 'provider' => 'mock']);
            $integration = DB::table('integrations')->where(['organization_id' => $org->id, 'provider' => 'mock'])->value('id');
            $id = (string) Str::uuid();
            DB::table('webhook_events')->insert(['id' => $id, 'organization_id' => $org->id, 'integration_id' => $integration, 'type' => 'mock.sync', 'provider_event' => 'mock_'.$id, 'payload' => '{}']);
            Audit::record($org->id, 'mock.requested', $id, $user->id);

            return $id;
        });
    }

    public function token(Organization $org, User $user, string $scope): string
    {
        Gate::forUser($user)->authorize(match ($scope) {
            'admin' => 'manage','write' => 'operate','read' => 'view',default => abort(422)
        }, $org);

        return DB::transaction(function () use ($org, $user, $scope) {
            $plain = Str::random(64);
            $token = $user->tokens()->make(['name' => 'operations', 'abilities' => match ($scope) {
                'admin' => ['read', 'write', 'admin'],'write' => ['read', 'write'],default => ['read']
            }, 'token' => hash('sha256', $plain), 'expires_at' => now()->addDay()]);
            $token->setAttribute('organization_id', $org->id);
            $token->save();
            Audit::record($org->id, 'token.issued', (string) $token->id, $user->id);

            return $token->id.'|'.$plain;
        });
    }
}
