<?php

namespace App\Http\Controllers;

use App\Actions\Checkout;
use App\Domain\Ledger;
use App\Http\Requests\CreateCustomer;
use App\Http\Requests\StartCheckout;
use App\Http\Resources\LedgerRecord;
use App\Services\Audit;
use App\Services\Operations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LedgerApi
{
    public function index(Request $request, string $area)
    {
        return LedgerRecord::collection(Ledger::rows($request->attributes->get('org')->id, $area)->paginate(25));
    }

    public function show(Request $request, string $area, string $id)
    {
        return new LedgerRecord(Ledger::rows($request->attributes->get('org')->id, $area)->where('id', $id)->firstOrFail());
    }

    public function customer(CreateCustomer $request)
    {
        $id = (string) Str::uuid();
        $org = $request->attributes->get('org')->id;
        DB::transaction(function () use ($id, $org, $request) {
            DB::table('customers')->insert(['id' => $id, 'organization_id' => $org] + $request->validated());
            Audit::record($org, 'customer.created', $id, $request->user()->id);
        });

        return response()->json(['data' => ['id' => $id]], 201);
    }

    public function checkout(StartCheckout $request, Checkout $checkout)
    {
        $data = $request->validated();
        $data['amount'] = (int) $data['amount'];

        return response()->json(['data' => $checkout->start($request->attributes->get('org')->id, $request->user()->id, $data)], 201);
    }

    public function refund(Request $request, string $id, Checkout $checkout)
    {
        $checkout->refund($request->attributes->get('org')->id, $request->user()->id, $id);

        return response()->noContent(202);
    }

    public function replay(Request $request, string $id, Operations $operations)
    {
        $operations->replay($request->attributes->get('org'), $request->user(), $id);

        return response()->noContent(202);
    }

    public function mock(Request $request, Operations $operations)
    {
        return response()->json(['data' => ['id' => $operations->mock($request->attributes->get('org'), $request->user())]], 202);
    }
}
