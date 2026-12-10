<?php

namespace App\Filament\Pages;

use App\Filament\WorkspacePage;

class Overview extends WorkspacePage
{
    public const AREA = 'overview';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $title = 'Overview';
}
