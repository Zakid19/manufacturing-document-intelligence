<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
  public function authorize(): bool
  {
    $target = $this->route('user');

    return $target instanceof User
      && ($this->user()?->can('update', $target) ?? false);
  }

  public function rules(): array
  {
    $target = $this->route('user');

    return [
      'name' => [
        'required',
        'string',
        'max:255',
      ],
      'email' => [
        'required',
        'email',
        'max:255',
        Rule::unique('users', 'email')->ignore($target->id),
      ],
      'password' => [
        'nullable',
        'confirmed',
        Password::min(8),
      ],
      'role' => [
        'required',
        'string',
        Rule::exists('roles', 'name')
          ->where('guard_name', 'web'),
      ],
    ];
  }
}
