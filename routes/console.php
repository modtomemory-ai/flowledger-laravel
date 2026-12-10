<?php

use App\Jobs\ProcessWebhook;
use App\Services\Audit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inbox:dispatch', function () {
    $ids = DB::transaction(function () {
        $rows = DB::table('webhook_events')->where('state', 'pending')->where('available_at', '<=', now())
            ->where('dispatch_after', '<=', now())->orderBy('available_at')->limit(100)->lock('FOR UPDATE SKIP LOCKED')->pluck('id');
        DB::table('webhook_events')->whereIn('id', $rows)->update(['dispatch_after' => now()->addMinutes(2)]);

        return $rows;
    });
    foreach ($ids as $id) {
        ProcessWebhook::dispatch($id);
    }
});
Schedule::command('inbox:dispatch')->everyTenSeconds()->withoutOverlapping(1);

Artisan::command('stripe:configure {organization}', function () {
    $org = DB::table('organizations')->find($this->argument('organization'));
    if (! $org) {
        $this->error('Unknown organization.');

        return 1;
    }
    $secret = (string) $this->secret('Stripe secret test key');
    $signing = (string) $this->secret('Stripe CLI endpoint signing secret');
    if (! str_starts_with($secret, 'sk_test_') || ! str_starts_with($signing, 'whsec_')) {
        $this->error('Invalid sandbox configuration.');

        return 1;
    }
    DB::transaction(function () use ($org, $secret, $signing) {
        DB::table('integrations')->upsert([['id' => (string) Str::uuid(), 'organization_id' => $org->id, 'provider' => 'stripe', 'credentials' => Crypt::encryptString(json_encode(compact('secret', 'signing'), JSON_THROW_ON_ERROR))]], ['organization_id', 'provider'], ['credentials']);
        Audit::record($org->id, 'integration.configured', 'stripe');
    });
    $this->info('Integration ID: '.DB::table('integrations')->where(['organization_id' => $org->id, 'provider' => 'stripe'])->value('id'));

    return 0;
});
