<?php

namespace App\Filament\Pages;

use App\Filament\WorkspacePage;

class Settings extends WorkspacePage
{
    public const AREA = 'settings';

    protected static ?int $navigationSort = 9;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $title = 'Settings';
}
