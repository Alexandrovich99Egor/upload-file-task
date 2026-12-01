<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', 'min:1', 'max:10240', 'mimes:pdf,docx', 'extensions:pdf,docx'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Please select a file to upload.',
            'file.file' => 'The uploaded file could not be read.',
            'file.min' => 'The file must not be empty.',
            'file.max' => 'The file must not exceed 10 MB.',
            'file.mimes' => 'Only PDF and DOCX documents are allowed.',
            'file.extensions' => 'The file must have a .pdf or .docx extension.',
            'file.uploaded' => 'Upload failed. Please check the file size.',
        ];
    }
}
