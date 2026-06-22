<?php

namespace App\Http\Requests\Auth;

use App\Application\Auth\Dto\RegisterUserInputDto;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class RegisterRequest extends FormRequest
{
    /**
     * 登録 request の認可可否を返す。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 登録 request の validation rule を返す。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * 登録 use case の input data を返す。
     */
    public function inputData(): RegisterUserInputDto
    {
        return new RegisterUserInputDto(
            name: (string) $this->validated('name'),
            email: new AuthenticatedUserEmail((string) $this->validated('email')),
            password: (string) $this->validated('password'),
        );
    }
}
