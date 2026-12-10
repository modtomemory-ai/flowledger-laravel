<?php

namespace App\Integrations;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;

final class StripeSandbox
{
    public function credentials(object $integration): array
    {
        $keys = json_decode(Crypt::decryptString($integration->credentials), true, flags: JSON_THROW_ON_ERROR);
        throw_unless(str_starts_with($keys['secret'], 'sk_test_') && str_starts_with($keys['signing'], 'whsec_'), \DomainException::class, 'Sandbox configuration required.');

        return $keys;
    }

    public function client(int $org): StripeClient
    {
        $integration = DB::table('integrations')->where(['organization_id' => $org, 'provider' => 'stripe'])->firstOrFail();

        return new StripeClient($this->credentials($integration)['secret']);
    }
}
