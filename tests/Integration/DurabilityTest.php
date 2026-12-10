<?php

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

uses(DatabaseMigrations::class);
beforeEach(function () {
    $this->seed();
});

it('serializes concurrent work on independent PostgreSQL connections', function () {
    [$id,$key,$event,$payment] = stripeFixture();
    deliverEvent($id, $key, $event)->assertAccepted();
    $eventId = DB::table('webhook_events')->where('integration_id', $id)->value('id');
    $code = <<<'PHP'
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app->make(App\Services\ProcessEvent::class)->run($argv[1]);
PHP;
    DB::beginTransaction();
    DB::table('webhook_events')->where('id', $eventId)->lockForUpdate()->first();
    try {
        foreach ([1, 2] as $i) {
            $workers[$i] = new Process([PHP_BINARY, '-r', $code, $eventId], base_path(), ['DB_DATABASE' => config('database.connections.pgsql.database')]);
            $workers[$i]->start();
        }
        $deadline = microtime(true) + 10;
        do {
            $blocked = DB::table('pg_stat_activity')->where('datname', config('database.connections.pgsql.database'))->where('wait_event_type', 'Lock')->where('query', 'like', '%webhook_events%')->count();
            if ($blocked >= 2) {
                break;
            }
            DB::statement('SELECT pg_stat_clear_snapshot()');
            usleep(40000);
        } while (microtime(true) < $deadline);
        expect($blocked)->toBeGreaterThanOrEqual(2);
    } finally {
        DB::commit();
    }
    foreach ($workers as $worker) {
        expect($worker->wait())->toBe(0, $worker->getErrorOutput());
    }
    expect(DB::table('webhook_attempts')->where('webhook_event_id', $eventId)->count())->toBe(1);
    $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'succeeded']);
});

it('recovers an accepted event after an unavailable Redis connection', function () {
    [$id,$key,$event,$payment] = stripeFixture();
    $this->travel(2)->seconds();
    config(['queue.default' => 'unavailable_queue', 'queue.connections.unavailable_queue' => array_merge(config('queue.connections.redis'), ['connection' => 'unavailable']), 'database.redis.unavailable' => ['host' => '127.0.0.1', 'port' => 1, 'timeout' => 0.1]]);
    deliverEvent($id, $key, $event)->assertAccepted();
    expect(fn () => Artisan::call('inbox:dispatch'))->toThrow(RedisException::class);
    $this->assertDatabaseHas('webhook_events', ['integration_id' => $id, 'state' => 'pending', 'tries' => 0]);
    config(['queue.default' => 'redis']);
    $this->travel(3)->minutes();
    $this->artisan('inbox:dispatch')->assertSuccessful();
    $this->artisan('queue:work', ['connection' => 'redis', '--once' => true, '--sleep' => 0])->assertSuccessful();
    $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'succeeded']);
});
