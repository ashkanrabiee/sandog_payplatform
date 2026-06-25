<?php

namespace App\Http\Requests\Group;

use Illuminate\Foundation\Http\FormRequest;

class CreateGroupRequest extends FormRequest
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
            'name'                 => ['required', 'string', 'max:255'],
            'description'          => ['nullable', 'string', 'max:2000'],
            'capacity'             => ['required', 'integer', 'min:2', 'max:100'],
            'monthly_contribution' => ['required', 'numeric', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'                 => 'وارد کردن نام گروه الزامی است.',
            'capacity.required'             => 'وارد کردن ظرفیت گروه الزامی است.',
            'capacity.min'                  => 'ظرفیت گروه باید حداقل ۲ نفر باشد.',
            'monthly_contribution.required' => 'وارد کردن مبلغ قسط ماهانه الزامی است.',
            'monthly_contribution.min'      => 'مبلغ قسط باید بزرگ‌تر از صفر باشد.',
        ];
    }
}
