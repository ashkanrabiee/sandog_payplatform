<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            'name'        => ['required', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'regex:/^\d{10}$/', 'unique:users,national_id'],
            'phone'       => ['required', 'string', 'regex:/^09\d{9}$/', 'unique:users,phone'],
            'email'       => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'        => 'وارد کردن نام الزامی است.',
            'national_id.required' => 'وارد کردن کد ملی الزامی است.',
            'national_id.regex'    => 'کد ملی باید دقیقاً ۱۰ رقم باشد.',
            'national_id.unique'   => 'این کد ملی قبلاً ثبت شده است.',
            'phone.required'       => 'وارد کردن شماره تلفن الزامی است.',
            'phone.regex'          => 'شماره تلفن باید با ۰۹ شروع شده و ۱۱ رقم باشد.',
            'phone.unique'         => 'این شماره تلفن قبلاً ثبت شده است.',
            'email.required'       => 'وارد کردن ایمیل الزامی است.',
            'email.email'          => 'فرمت ایمیل نامعتبر است.',
            'email.unique'         => 'این ایمیل قبلاً ثبت شده است.',
            'password.required'    => 'وارد کردن رمز عبور الزامی است.',
            'password.min'         => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed'   => 'تکرار رمز عبور مطابقت ندارد.',
        ];
    }
}
