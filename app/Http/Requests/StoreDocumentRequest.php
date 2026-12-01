<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array{file: list<string|Closure>} */
    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', function (string $attribute, mixed $value, Closure $fail): void {
                if ($value->getSize() === 0) {
                    $fail('The file must not be empty.');
                }
            }, 'max:10240', 'mimes:pdf,docx', 'extensions:pdf,docx'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Please select a file to upload.',
            'file.file' => 'The uploaded file could not be read.',
            'file.max' => 'The file must not exceed 10 MB.',
            'file.mimes' => 'Only PDF and DOCX documents are allowed.',
            'file.extensions' => 'The file must have a .pdf or .docx extension.',
            'file.uploaded' => 'Upload failed. Please check the file size.',
        ];
    }
}
