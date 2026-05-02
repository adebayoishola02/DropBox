<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeleteDropBoxFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Add proper authorization logic as needed
    }

    public function rules(): array
    {
        return [
            'account_uuid' => 'required|string',
            'path'         => 'required|string|starts_with:/',
        ];
    }
}
