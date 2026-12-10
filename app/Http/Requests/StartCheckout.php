<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartCheckout extends FormRequest
{
    public function rules(): array
    {
        return ['request_key' => 'required|uuid', 'customer_id' => 'required|uuid', 'amount' => 'required|integer|min:50|max:99999999', 'currency' => 'required|in:usd,eur,gbp'];
    }
}
