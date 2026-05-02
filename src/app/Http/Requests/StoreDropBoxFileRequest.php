<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDropBoxFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Add proper authorization logic as needed
    }

    public function rules(): array
    {
        return [
            'account_uuid'          => 'required|string',
            'path'                  => 'required|string|starts_with:/', // e.g. /Documents/Reports
            'files'                 => 'required|array|min:1|max:10',           // limit to 10 files at once
            'files.*'               => 'required|file|max:50000',               // max 50MB per file (adjust)
            'autorename'            => 'boolean',                      // optional 
        ];
    }

    public function messages(): array
    {
        return [
            'files.array'   => 'You must send files as an array using files[] in Postman.',
            'files.min'     => 'Please select at least one file.',
            'files.max'     => 'You can upload maximum 10 files at once.',
            'files.*.file'  => 'Each item must be a valid file.',
        ];
    }
}
