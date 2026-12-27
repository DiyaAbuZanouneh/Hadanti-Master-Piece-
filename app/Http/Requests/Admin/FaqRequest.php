<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category'    => ['required', 'in:parents,nurseries,payment'],
            'question_ar' => ['required', 'string', 'max:255'],
            'question_en' => ['required', 'string', 'max:255'],
            'answer_ar'   => ['required', 'string', 'max:2000'],
            'answer_en'   => ['required', 'string', 'max:2000'],
            'sort_order'  => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active'   => ['required', 'boolean'],
        ];
    }
}
