<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'     => ['required', 'in:open,in_progress,closed'],
            'admin_note' => ['present', 'nullable', 'string', 'max:2000'],
        ];
    }
}