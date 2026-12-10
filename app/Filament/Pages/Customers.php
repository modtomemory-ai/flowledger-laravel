<?php

namespace App\Filament\Pages;

use App\Filament\WorkspacePage;

class Customers extends WorkspacePage
{
    public const AREA = 'customers';

    protected static ?int $navigationSort = 3;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $title = 'Customers';
}
