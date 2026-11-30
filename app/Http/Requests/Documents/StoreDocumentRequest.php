<?php

namespace App\Http\Requests\Documents;

use App\Models\Document;
use App\Modules\Documents\Services\PdfDocumentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDocumentRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('create', Document::class) ?? false;
  }

  public function rules(): array
  {
    $maxSize = (int) config(
      'document-storage.max_file_size_kb',
      10240
    );

    return [
      'document_type_id' => [
        'required',
        'integer',
        Rule::exists('document_types', 'id')
          ->where('is_active', true),
      ],

      'file' => [
        'required',
        'file',
        'mimes:pdf',
        'mimetypes:application/pdf',
        "max:{$maxSize}",
      ],
    ];
  }

  public function after(): array
  {
    return [
      function (Validator $validator): void {
        $file = $this->file('file');

        if (
          ! $file ||
          $validator->errors()->has('file')
        ) {
          return;
        }

        if (mb_strlen($file->getClientOriginalName()) > 255) {
          $validator->errors()->add(
            'file',
            'Nama file tidak boleh melebihi 255 karakter.'
          );

          return;
        }

        $isReadable = app(PdfDocumentValidator::class)
          ->isReadable($file);

        if (! $isReadable) {
          $validator->errors()->add(
            'file',
            'File PDF tidak valid, rusak, atau tidak dapat dibaca.'
          );
        }
      },
    ];
  }
}
