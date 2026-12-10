<?php

use App\Filament\RegisterOrganization;
use App\Models\User;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Auth\Pages\Register;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);
beforeEach(function () {
    Filament::setCurrentPanel('ops');
});

it('registers through Filament and opens an organization with an owner membership', function () {
    $pass = 'local-registration-example';
    Livewire::test(Register::class)->set('data.name', 'Sample Owner')->set('data.email', 'sample@example.test')
        ->set('data.password', $pass)->set('data.passwordConfirmation', $pass)->call('register')->assertHasNoErrors();
    $user = User::where('email', 'sample@example.test')->sole();
    $this->assertAuthenticatedAs($user);
    Livewire::test(RegisterOrganization::class)->set('data.name', 'Sample Lab')->call('register')->assertHasNoErrors();
    expect($user->organizations()->sole()->pivot->role)->toBe('owner');
});

it('issues a password reset notification and consumes its token', function () {
    $this->seed();
    Notification::fake();
    $user = demoUser();
    Livewire::test(RequestPasswordReset::class)->set('data.email', $user->email)->call('request')->assertHasNoErrors();
    $notice = Notification::sent($user, \Filament\Auth\Notifications\ResetPassword::class)->sole();
    Livewire::test(ResetPassword::class, ['email' => $user->email, 'token' => $notice->token])
        ->set('password', 'new-local-password')->set('passwordConfirmation', 'new-local-password')->call('resetPassword')->assertHasNoErrors();
    expect(Hash::check('new-local-password', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
});
