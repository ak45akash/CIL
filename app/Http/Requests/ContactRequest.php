<?php

namespace App\Http\Requests;

use App\Models\Site\Enquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => trim((string) $this->input('phone')) ?: null,
            'company' => trim((string) $this->input('company')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{6,40}$/'],
            'company' => ['nullable', 'string', 'max:150'],
            'topic' => ['required', Rule::in(array_keys(Enquiry::TOPICS))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            // Spam traps, checked in the controller.
            'website' => ['nullable'],
            'form_token' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a phone number using digits, spaces, +, - or brackets.',
            'message.min' => 'Please tell us a little more (at least 10 characters).',
        ];
    }

    public function attributes(): array
    {
        return ['topic' => 'subject'];
    }
}
