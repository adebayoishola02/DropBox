<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDropBoxAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // You can add authorization logic here
    }

    public function rules(): array
    {
        return [
            'authorization_code' => ['required', 'string'],
            'dropbox_email' => ['required', 'email'],
            'api_key' => ['required', 'string'],
            'api_secret' => ['required', 'string'],
            'is_active' => ['boolean']
        ];
    }
}
