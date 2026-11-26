<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChoosePizzaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pizza_id' => ['required', 'integer', Rule::exists('pizzas', 'id')->where('is_active', true)],
        ];
    }

    public function messages(): array
    {
        return ['pizza_id.required' => 'Pick a pizza to start cooking!'];
    }
}
