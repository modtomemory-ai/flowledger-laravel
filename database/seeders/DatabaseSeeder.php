<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        throw_unless(app()->environment('local', 'testing'), \LogicException::class, 'Demo seeding requires a local environment.');
        DB::transaction(function () {
            foreach (['Northstar Studio', 'Tideway Systems'] as $index => $name) {
                if (Organization::where('name', $name)->exists()) {
                    continue;
                }
                $org = Organization::create(['name' => $name, 'synthetic' => true]);
                $alias = $index ? 'tideway' : 'northstar';
                foreach (['owner', 'administrator', 'developer', 'viewer'] as $role) {
                    $user = User::create(['name' => ucfirst($role).' · '.$name, 'email' => "$role@$alias.example", 'password' => 'FlowLedger-demo-only!']);
                    $org->members()->attach($user, ['role' => $role]);
                }
                $mock = (string) Str::uuid();
                DB::table('integrations')->insert(['id' => $mock, 'organization_id' => $org->id, 'provider' => 'mock']);
                Audit::record($org->id, 'integration.configured', 'mock');
                foreach (['Cedar Works', 'Atlas Paper', 'Harbor Supply', 'Alto Design'] as $n => $label) {
                    $customer = (string) Str::uuid();
                    DB::table('customers')->insert(['id' => $customer, 'organization_id' => $org->id, 'name' => $label, 'email' => "orders$n@$alias.example"]);
                    foreach (range(1, 3) as $i) {
                        $id = (string) Str::uuid();
                        $status = ($i + $n) % 5 === 0 ? 'failed' : (($i + $n) % 6 === 0 ? 'pending' : 'succeeded');
                        DB::table('payments')->insert(['id' => $id, 'request_key' => (string) Str::uuid(), 'organization_id' => $org->id, 'customer_id' => $customer, 'amount' => ($n + 2) * $i * 1275, 'currency' => 'usd', 'status' => $status, 'created_at' => now()->subDays($n)->subHours($i)]);
                        Audit::record($org->id, 'payment.'.$status, $id);
                    }
                }
                $fixture = (string) Str::uuid();
                DB::table('integrations')->insert(['id' => $fixture, 'organization_id' => $org->id, 'provider' => 'fixture']);
                $samples = DB::table('payments')->where('organization_id', $org->id)->where('status', 'succeeded')->orderBy('id')->limit(3)->get();
                foreach ($samples as $index => $sample) {
                    $id = (string) Str::uuid();
                    $state = $index === 2 ? 'failed' : 'processed';
                    $payload = ['reference' => $sample->id, 'intent' => 'pi_fixture_'.$sample->id, 'amount' => (int) $sample->amount, 'currency' => $sample->currency, 'paid' => true, 'refunded' => 0];
                    DB::table('webhook_events')->insert([
                        'id' => $id, 'organization_id' => $org->id, 'integration_id' => $fixture, 'provider_event' => 'fixture_'.$id,
                        'type' => 'payment_intent.succeeded', 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'state' => $state, 'tries' => 1,
                    ]);
                    DB::table('webhook_attempts')->insert(['webhook_event_id' => $id, 'outcome' => $state === 'failed' ? 'fixture_failure' : 'processed']);
                    Audit::record($org->id, 'event.'.$state, $id);
                }
            }
        });
    }
}
