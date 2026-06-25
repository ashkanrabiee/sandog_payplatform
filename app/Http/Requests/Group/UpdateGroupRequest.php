<?php

namespace App\Http\Requests\Group;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupRequest extends FormRequest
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
            'name'                 => ['sometimes', 'string', 'max:255'],
            'description'          => ['nullable', 'string', 'max:2000'],
            'capacity'             => ['sometimes', 'integer', 'min:2', 'max:100'],
            'monthly_contribution' => ['sometimes', 'numeric', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'capacity.min'             => 'ظرفیت گروه باید حداقل ۲ نفر باشد.',
            'monthly_contribution.min' => 'مبلغ قسط باید بزرگ‌تر از صفر باشد.',
        ];
    }
}
