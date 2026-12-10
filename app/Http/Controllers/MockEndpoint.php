<?php

namespace App\Http\Controllers;

use App\Integrations\MockProvider;
use Illuminate\Http\Request;

class MockEndpoint
{
    public function __invoke(Request $request, MockProvider $provider)
    {
        $data = $request->validate(['id' => 'required|uuid', 'attempt' => 'required|integer|min:1|max:5']);
        abort_unless(hash_equals($provider->signature($data['id'], (int) $data['attempt']), (string) $request->bearerToken()), 403);

        return response()->json(['provider' => 'mock', 'accepted' => $data['attempt'] > 1], $data['attempt'] > 1 ? 200 : 503);
    }
}
