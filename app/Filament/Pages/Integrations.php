<?php

namespace App\Filament\Pages;

use App\Filament\WorkspacePage;

class Integrations extends WorkspacePage
{
    public const AREA = 'integrations';

    protected static ?int $navigationSort = 6;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $title = 'Integrations';
}
