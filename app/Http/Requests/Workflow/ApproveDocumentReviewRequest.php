<?php

namespace App\Http\Requests\Workflow;

use Illuminate\Foundation\Http\FormRequest;

class ApproveDocumentReviewRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('reviews.approve') ?? false;
  }

  public function rules(): array
  {
    return [];
  }
}
