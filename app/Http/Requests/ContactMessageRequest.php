<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    /**
     * The name of the hidden field that only bots fill in.
     */
    public const string HoneypotField = 'website';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'last_name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * Get the Dutch validation messages for the contact form.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Vul je :attribute in.',
            'string' => ':Attribute is ongeldig.',
            'max' => ':Attribute mag maximaal :max tekens bevatten.',
            'not_regex' => ':Attribute mag geen regeleinden bevatten.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'message.required' => 'Vul een bericht in.',
        ];
    }

    /**
     * Get the Dutch names of the contact form fields.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'voornaam',
            'last_name' => 'achternaam',
            'email' => 'e-mailadres',
            'message' => 'bericht',
        ];
    }

    /**
     * Determine if the hidden honeypot field was filled in, which only bots do.
     */
    public function isSpam(): bool
    {
        return $this->filled(self::HoneypotField);
    }
}
