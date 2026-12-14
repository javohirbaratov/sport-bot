<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'title' => ['required', 'string', 'max:150'],
            // Telegram xabari 4096 belgigacha; sarlavha va qo'shimcha matnga joy qoldiramiz.
            'description' => ['required', 'string', 'max:3500'],
            'position' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'sport_id' => 'sport turi',
            'title' => 'sarlavha',
            'description' => 'topshiriq matni',
            'position' => 'tartib raqami',
        ];
    }
}
