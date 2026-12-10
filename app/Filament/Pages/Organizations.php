<?php

namespace App\Filament\Pages;

use App\Actions\SetMemberRole;
use App\Filament\WorkspacePage;
use Filament\Notifications\Notification;

class Organizations extends WorkspacePage
{
    public const AREA = 'organizations';

    protected static ?int $navigationSort = 2;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $title = 'Organizations';

    public string $email = '';

    public string $role = 'viewer';

    public function saveMember(SetMemberRole $action): void
    {
        $this->validate(['email' => ['required', 'email', 'max:254'], 'role' => ['required', 'in:viewer,developer,administrator']]);
        $action->execute($this->organization(), auth()->user(), $this->email, $this->role);
        $this->reset('email', 'role');
        Notification::make()->title('Membership saved')->success()->send();
    }
}
