<?php

namespace App\Http\Requests\DocumentTypes;

use App\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentTypeRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('document_types.manage') ?? false;
  }

  public function rules(): array
  {
    $documentType = $this->route('documentType');

    return [
      'code' => [
        'required',
        'string',
        'max:50',
        'regex:/^[A-Z0-9_]+$/',
        Rule::unique('document_types', 'code')
          ->ignore($documentType instanceof DocumentType
            ? $documentType->id
            : null),
      ],

      'name' => [
        'required',
        'string',
        'max:100',
      ],

      'description' => [
        'nullable',
        'string',
        'max:1000',
      ],
    ];
  }

  protected function prepareForValidation(): void
  {
    if ($this->has('code')) {
      $this->merge([
        'code' => strtoupper(trim($this->input('code'))),
      ]);
    }
  }
}
