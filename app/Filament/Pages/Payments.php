<?php

namespace App\Filament\Pages;

use App\Filament\WorkspacePage;

class Payments extends WorkspacePage
{
    public const AREA = 'payments';

    protected static ?int $navigationSort = 4;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $title = 'Payments';
}
