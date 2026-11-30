<?php

namespace App\Http\Requests\Workflow;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignDocumentReviewRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('reviews.assign') ?? false;
  }

  public function rules(): array
  {
    return [
      'manager_id' => [
        'required',
        'integer',
        Rule::exists('users', 'id')
          ->where('is_active', true),
      ],
    ];
  }

  public function messages(): array
  {
    return [
      'manager_id.required' => 'Pilih Manager yang akan ditugaskan.',
      'manager_id.exists' => 'Manager yang dipilih tidak ditemukan atau akunnya tidak aktif.',
    ];
  }
}
