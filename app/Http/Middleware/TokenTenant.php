<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\PersonalAccessToken;

class TokenTenant
{
    public function handle(Request $request, Closure $next, string $ability)
    {
        $token = $request->user()?->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken && $token->can($ability), 403);
        $org = Organization::findOrFail($token->getAttribute('organization_id'));
        Gate::authorize(match ($ability) {
            'read' => 'view','admin' => 'manage',default => 'operate'
        }, $org);
        $request->attributes->set('org', $org);

        return $next($request);
    }
}
