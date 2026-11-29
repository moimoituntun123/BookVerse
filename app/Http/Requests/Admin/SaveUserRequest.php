<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $editingOwnAccount = $user?->is($this->user());
        $email = Rule::unique('users', 'email');

        if ($user) {
            $email->ignore($user);
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:100', $email],
            'phone_number' => ['present', 'nullable', 'string', 'max:20'],
            'password' => [$user ? 'missing' : 'required', 'string', Password::min(8), 'max:72'],
            'role' => [$editingOwnAccount ? 'missing' : 'required', 'integer', Rule::in([1, 2, 3])],
            'account_status' => [$editingOwnAccount ? 'missing' : 'required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email này đã được sử dụng.',
            'role.missing' => 'Bạn không thể thay đổi vai trò của chính mình.',
            'account_status.missing' => 'Bạn không thể thay đổi trạng thái của chính mình.',
        ];
    }
}
