<?php

namespace App\Http\Requests;

use App\Services\GameSessionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegisterPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Normalise input before validation (kiosk keyboards add stray spaces). */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/', ' ', trim((string) $this->input('name'))),
            'mobile' => preg_replace('/[\s\-()]/', '', (string) $this->input('mobile')),
            'email' => filled($this->input('email')) ? strtolower(trim($this->input('email'))) : null,
            'city' => filled($this->input('city')) ? trim($this->input('city')) : null,
            'age_group' => $this->input('age_group') ?: null,
        ]);
    }

    public function rules(): array
    {
        $pattern = str_replace('/', '\/', (string) setting('mobile_regex'));

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'mobile' => ['required', 'string', 'max:20', "regex:/{$pattern}/"],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'age_group' => ['nullable', Rule::in(config('game.age_groups'))],
            'city' => ['nullable', 'string', 'max:100'],
            'consent_terms' => ['accepted'],
            'consent_marketing' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please tell us your name.',
            'name.min' => 'Your name looks a little short.',
            'mobile.required' => 'We need your mobile number.',
            'mobile.regex' => 'Enter a valid mobile number, e.g. 0712345678.',
            'email.email' => 'That email address doesn\'t look right.',
            'consent_terms.accepted' => 'Please accept the terms to play.',
        ];
    }

    /** Play-limit rules (replay / max plays per day). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('mobile')) {
                    return;
                }

                $reason = app(GameSessionService::class)->playBlockedReason($this->input('mobile'));

                if ($reason) {
                    $validator->errors()->add('mobile', $reason);
                }
            },
        ];
    }
}
