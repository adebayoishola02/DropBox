<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DropBoxListFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // You can add authorization logic here
    }

    public function rules(): array
    {
        return [
            'account_uuid'     => 'required|string',
            'path'             => 'nullable|string',
            'limit'            => 'nullable|integer|min:10|max:1000',
            'cursor'           => 'nullable|string',
            'recursive'        => 'nullable|boolean',
            'include_deleted'  => 'nullable|boolean',
        ];
    }
}
