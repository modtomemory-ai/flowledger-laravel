<?php

namespace App\Filament\Pages;

use App\Filament\WorkspacePage;

class FailedJobs extends WorkspacePage
{
    public const AREA = 'failed-jobs';

    protected static ?int $navigationSort = 7;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $title = 'Failed Jobs';
}
