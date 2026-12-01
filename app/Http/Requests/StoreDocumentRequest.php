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
            'file.required' => 'Выберите файл для загрузки.',
            'file.file' => 'Не удалось прочитать загруженный файл.',
            'file.min' => 'Файл не должен быть пустым.',
            'file.max' => 'Размер файла не должен превышать 10 МБ.',
            'file.mimes' => 'Допускаются только документы PDF и DOCX.',
            'file.extensions' => 'Файл должен иметь расширение .pdf или .docx.',
            'file.uploaded' => 'Не удалось загрузить файл. Проверьте размер файла.',
        ];
    }
}
