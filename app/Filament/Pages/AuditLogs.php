<?php

namespace App\Filament\Pages;

use App\Filament\WorkspacePage;

class AuditLogs extends WorkspacePage
{
    public const AREA = 'audit-logs';

    protected static ?int $navigationSort = 8;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $title = 'Audit Logs';
}
