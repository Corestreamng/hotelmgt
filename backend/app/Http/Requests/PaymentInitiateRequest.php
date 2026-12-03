<?php

namespace App\Http\Requests;

use App\Domain\Billing\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentInitiateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'string', Rule::in(Payment::ALLOWED_METHODS)],
            'gateway' => ['nullable', 'string', Rule::in(['monnify', 'paystack', 'flutterwave', 'pos_terminal', 'bank_transfer'])],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'complete_immediately' => ['nullable', 'boolean'],
            'pos_terminal_ref' => ['nullable', 'string', 'max:80'],
            'terminal_id' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.in' => 'Maison Aurelia is strictly cashless. Accepted methods: card_online, card_pos, bank_transfer, or gateway_link.',
        ];
    }
}
