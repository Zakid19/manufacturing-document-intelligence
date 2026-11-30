<?php

namespace App\Http\Requests\Workflow;

use Illuminate\Foundation\Http\FormRequest;

class RejectDocumentReviewRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('reviews.reject') ?? false;
  }

  public function rules(): array
  {
    return [
      'reason' => [
        'required',
        'string',
        'min:5',
        'max:5000',
      ],
    ];
  }

  public function messages(): array
  {
    return [
      'reason.required' => 'Alasan penolakan wajib diisi.',
      'reason.min' => 'Alasan penolakan minimal 5 karakter.',
      'reason.max' => 'Alasan penolakan maksimal 5000 karakter.',
    ];
  }
}
