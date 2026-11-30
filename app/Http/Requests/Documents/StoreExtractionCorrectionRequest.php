<?php

namespace App\Http\Requests\Documents;

use App\Models\Document;
use App\Models\ExtractedDocumentData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExtractionCorrectionRequest extends FormRequest
{
  public function authorize(): bool
  {
    $document = $this->route('document');

    return $document instanceof Document
      && $this->user()?->can('correctExtraction', $document);
  }

  public function rules(): array
  {
    $extraction = $this->route('extraction');

    $extractionId = $extraction instanceof ExtractedDocumentData
      ? $extraction->id
      : null;

    return [
      'extraction_id' => [
        'required',
        'integer',
        Rule::in([$extractionId]),
      ],

      'document_number' => [
        'nullable',
        'string',
        'max:150',
      ],
      'document_date' => [
        'nullable',
        'date_format:Y-m-d',
      ],
      'supplier_name' => [
        'nullable',
        'string',
        'max:255',
      ],
      'supplier_address' => [
        'nullable',
        'string',
        'max:10000',
      ],
      'buyer_name' => [
        'nullable',
        'string',
        'max:255',
      ],
      'buyer_address' => [
        'nullable',
        'string',
        'max:10000',
      ],
      'currency_code' => [
        'nullable',
        'string',
        'regex:/^[A-Za-z]{3}$/',
      ],

      'subtotal' => [
        'nullable',
        'numeric',
        'min:0',
        'max:9999999999999999.9999',
      ],
      'tax_amount' => [
        'nullable',
        'numeric',
        'min:0',
        'max:9999999999999999.9999',
      ],
      'total_amount' => [
        'nullable',
        'numeric',
        'min:0',
        'max:9999999999999999.9999',
      ],

      'due_date' => [
        'nullable',
        'date_format:Y-m-d',
      ],
      'expected_delivery_date' => [
        'nullable',
        'date_format:Y-m-d',
      ],
      'payment_terms' => [
        'nullable',
        'string',
        'max:10000',
      ],

      'items' => [
        'nullable',
        'array',
        'max:500',
      ],
      'items.*' => [
        'array',
      ],
      'items.*.description' => [
        'nullable',
        'string',
        'max:10000',
      ],
      'items.*.quantity' => [
        'nullable',
        'numeric',
        'min:0',
        'max:9999999999999999.9999',
      ],
      'items.*.unit' => [
        'nullable',
        'string',
        'max:50',
      ],
      'items.*.unit_price' => [
        'nullable',
        'numeric',
        'min:0',
        'max:9999999999999999.9999',
      ],
      'items.*.line_total' => [
        'nullable',
        'numeric',
        'min:0',
        'max:9999999999999999.9999',
      ],
    ];
  }

  public function messages(): array
  {
    return [
      'extraction_id.in' => 'Extraction reference tidak sesuai dengan dokumen yang sedang dikoreksi.',
      'currency_code.regex' => 'Currency harus menggunakan kode tiga huruf, misalnya USD atau IDR.',
      'items.max' => 'Maksimal 500 line items dalam satu dokumen.',
      'items.*.quantity.min' => 'Quantity tidak boleh bernilai negatif.',
      'items.*.unit_price.min' => 'Unit price tidak boleh bernilai negatif.',
      'items.*.line_total.min' => 'Line total tidak boleh bernilai negatif.',
    ];
  }

  protected function prepareForValidation(): void
  {
    if ($this->filled('currency_code')) {
      $this->merge([
        'currency_code' => strtoupper(
          trim((string) $this->input('currency_code'))
        ),
      ]);
    }
  }
}
