<?php

namespace App\Http\Requests\Api;

use App\Enums\LeadSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            // تحويل الأرقام العربية/الفارسية إلى أرقام لاتينية
            $this->merge([
                'phone' => strtr(trim($this->input('phone')), [
                    '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                    '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
                    '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                    '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                    ' ' => '', "\u{200f}" => '', "\u{200e}" => '',
                ]),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $published = fn ($table, $column) => Rule::exists($table, $column)
            ->where('is_published', true)
            ->when(config('platform.shared'), fn ($rule) => $rule->where('office_id', \App\Support\Platform::officeId()));

        return [
            'office_id' => 'prohibited',
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'min:7', 'max:20', 'regex:/^[0-9+()\-]+$/'],
            'message' => ['nullable', 'string', 'max:2000'],
            'property_code' => ['nullable', 'string', 'max:20', $published('properties', 'code')],
            'project_slug' => ['nullable', 'string', 'max:191', $published('projects', 'slug')],
            'vehicle_code' => ['nullable', 'string', 'max:20', $published('vehicles', 'code')],
            'source' => ['nullable', 'string', Rule::in(LeadSource::values())],
            // مصيدة الروبوتات (Honeypot): يجب أن يبقى فارغاً
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'الرجاء إدخال الاسم.',
            'name.min' => 'الاسم قصير جداً.',
            'phone.required' => 'الرجاء إدخال رقم الهاتف.',
            'phone.regex' => 'رقم الهاتف غير صالح، أدخل أرقاماً فقط مع رمز الدولة إن أردت.',
            'phone.min' => 'رقم الهاتف غير صالح.',
            'phone.max' => 'رقم الهاتف طويل جداً.',
            'message.max' => 'الرسالة طويلة جداً (الحد الأقصى 2000 حرف).',
        ];
    }
}
