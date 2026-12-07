<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_email' => ['nullable', 'email', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
            'expires_at' => ['required', 'date', 'after:now'],
            'max_downloads' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'password' => ['nullable', 'string', 'min:4', 'max:72'],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['file', 'max:20480'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'expires_at.after' => 'A link has to expire in the future, otherwise nobody can use it.',
            'files.required' => 'Add at least one file to deliver.',
            'files.*.max' => 'Each file is limited to 20 MB.',
        ];
    }
}
