<?php



namespace App\Http\Requests;

use App\Enums\AppLocale;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactUsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('locale')) {
            $this->merge([
                'locale' => AppLocale::normalize($this->input('locale'))->value,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'locale' => ['nullable', 'string', Rule::in(AppLocale::values())],
        ] + (Turnstile::enabled() ? [
            'cf-turnstile-response' => ['bail', 'required', new Turnstile($this->ip())],
        ] : []);
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please provide your full name.',
            'name.max' => 'Name cannot exceed 255 characters.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'phone.max' => 'Phone number cannot exceed 20 characters.',
            'subject.max' => 'Subject cannot exceed 255 characters.',
            'message.required' => 'Please enter your message.',
            'message.max' => 'Message cannot exceed 5000 characters.',
            'cf-turnstile-response.required' => __('contact.captcha_required'),
        ];
    }
}
