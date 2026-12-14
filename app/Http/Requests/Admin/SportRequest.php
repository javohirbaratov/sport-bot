<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64', Rule::unique('sports', 'name')->ignore($this->route('sport'))],
            'is_active' => ['required', 'boolean'],
            'position' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nomi', 'position' => 'tartib raqami'];
    }
}
