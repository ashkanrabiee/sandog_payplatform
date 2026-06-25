<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class PayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_method'  => ['nullable', 'string', 'in:wallet,manual,bank_transfer'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_method.in' => 'روش پرداخت نامعتبر است.',
        ];
    }
}
