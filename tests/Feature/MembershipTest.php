<?php

use App\Actions\SetMemberRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);
beforeEach(function () {
    $this->seed();
});

it('adds an existing user to a second tenant and audits the assigned role', function () {
    $user = demoUser('developer@tideway.example');
    app(SetMemberRole::class)->execute(demoOrg(), demoUser(), $user->email, 'viewer');
    expect($user->organizations()->count())->toBe(2);
    $this->assertDatabaseHas('audit_logs', ['action' => 'membership.viewer', 'subject' => (string) $user->id, 'user_id' => demoUser()->id]);
});

it('prevents administrator promotion, owner changes and viewer membership writes', function () {
    $update = app(SetMemberRole::class);
    expect(fn () => $update->execute(demoOrg(), demoUser('administrator@northstar.example'), 'developer@northstar.example', 'administrator'))->toThrow(HttpException::class)
        ->and(fn () => $update->execute(demoOrg(), demoUser('administrator@northstar.example'), 'owner@northstar.example', 'viewer'))->toThrow(HttpException::class)
        ->and(fn () => $update->execute(demoOrg(), demoUser('viewer@northstar.example'), 'developer@northstar.example', 'viewer'))->toThrow(AuthorizationException::class);
});
