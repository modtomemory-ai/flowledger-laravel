<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class Audit
{
    public static function record(int $org, string $action, string $subject, ?int $actor = null): void
    {
        DB::table('audit_logs')->insert(['organization_id' => $org, 'action' => $action, 'subject' => $subject, 'user_id' => $actor]);
    }
}
