<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeleteDropBoxFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Add proper authorization logic as needed
    }

    public function rules(): array
    {
        return [
            'account_uuid'          => 'required|string',
            'path'                  => 'required|string|regex:/^\/.*[^\/]$/', // Must start with / and not end with /
        ];
    }
}
