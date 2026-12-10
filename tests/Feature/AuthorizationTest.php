<?php

use App\Services\Operations;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);
beforeEach(function () {
    $this->seed();
});

it('serves login registration and password reset and authenticates a seeded user', function () {
    foreach (['login', 'register', 'password-reset/request'] as $path) {
        $this->get('/ops/'.$path)->assertOk();
    }
    expect(Auth::attempt(['email' => 'owner@northstar.example', 'password' => 'FlowLedger-demo-only!']))->toBeTrue();
    $this->get('/ops/'.demoOrg()->id.'/overview')->assertOk()->assertSee('Net settled volume');
    $this->post('/ops/logout')->assertRedirect();
    $this->assertGuest();
});

it('rejects unauthenticated API calls', function () {
    $this->getJson('/api/v1/payments')->assertUnauthorized();
});

it('applies the role matrix', function ($role, $operate, $manage) {
    $gate = Gate::forUser(demoUser($role.'@northstar.example'));
    expect($gate->allows('operate', demoOrg()))->toBe($operate)->and($gate->allows('manage', demoOrg()))->toBe($manage);
})->with([['owner', true, true], ['administrator', true, true], ['developer', true, false], ['viewer', false, false]]);

it('scopes reads to token membership despite organization query parameters', function () {
    $other = demoOrg('Tideway Systems');
    $id = DB::table('payments')->where('organization_id', $other->id)->value('id');
    $this->withToken(apiKey())->getJson('/api/v1/payments?organization_id='.$other->id)->assertOk()->assertJsonMissing(['id' => $id]);
    $this->getJson('/api/v1/payments/'.$id)->assertNotFound();
});

it('denies foreign Filament tenant and global Horizon', function () {
    $this->actingAs(demoUser())->get('/ops/'.demoOrg('Tideway Systems')->id.'/overview')->assertNotFound();
    $this->get('/horizon')->assertForbidden();
});

it('rechecks membership after token issue', function () {
    $token = apiKey();
    demoOrg()->members()->detach(demoUser());
    $this->withToken($token)->getJson('/api/v1/payments')->assertForbidden();
});

it('rejects writes with a read token', function () {
    $this->withToken(apiKey())->postJson('/api/v1/customers', ['name' => 'Fixture', 'email' => 'fixture@example.test'])->assertForbidden();
});

it('validates data and audits authorized creation without storing the email in audit', function () {
    $this->withToken(apiKey(scope: 'write'))->postJson('/api/v1/customers', ['email' => 'invalid'])->assertUnprocessable();
    $r = $this->postJson('/api/v1/customers', ['name' => 'Example', 'email' => 'new@example.test'])->assertCreated();
    $this->assertDatabaseHas('audit_logs', ['action' => 'customer.created', 'subject' => $r->json('data.id'), 'user_id' => demoUser()->id]);
    $this->assertDatabaseMissing('audit_logs', ['subject' => 'new@example.test']);
});

it('denies replay for a viewer and records controlled replay for an operator', function () {
    $id = DB::table('webhook_events')->where(['organization_id' => demoOrg()->id, 'state' => 'failed'])->value('id');
    expect(fn () => app(Operations::class)->replay(demoOrg(), demoUser('viewer@northstar.example'), $id))->toThrow(AuthorizationException::class);
    app(Operations::class)->replay(demoOrg(), demoUser(), $id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'event.replayed', 'subject' => $id]);
    $this->assertDatabaseHas('webhook_events', ['id' => $id, 'state' => 'pending', 'tries' => 0]);
});
