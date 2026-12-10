<?php

namespace App\Domain;

use Illuminate\Support\Facades\DB;

final class Ledger
{
    public const VIEWS = [
        'customers' => ['id', 'name', 'email', 'created_at'],
        'payments' => ['id', 'customer_id', 'amount', 'currency', 'status', 'refunded', 'created_at'],
        'integrations' => ['id', 'provider', 'created_at'],
        'webhook-events' => ['id', 'provider_event', 'type', 'state', 'tries', 'created_at'],
        'failed-jobs' => ['id', 'type', 'state', 'tries', 'available_at'],
        'audit-logs' => ['id', 'user_id', 'action', 'subject', 'created_at'],
    ];

    public static function rows(int $org, string $area, string $search = '')
    {
        abort_unless(isset(self::VIEWS[$area]), 404);
        $table = $area === 'failed-jobs' ? 'webhook_events' : str_replace('-', '_', $area);
        $query = DB::table($table)->where('organization_id', $org)->select(self::VIEWS[$area]);
        if ($area === 'failed-jobs') {
            $query->where('state', 'failed');
        }
        if ($search !== '') {
            $query->where(function ($query) use ($area, $search) {
                foreach (self::VIEWS[$area] as $field) {
                    $query->orWhereRaw("CAST($field AS text) ILIKE ?", ['%'.$search.'%']);
                }
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
