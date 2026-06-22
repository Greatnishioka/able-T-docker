<?php

namespace App\Http\Requests\Auth;

use App\Application\Auth\Dto\LoginInputDto;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /**
     * ログイン request の認可可否を返す。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * ログイン request の validation rule を返す。
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * login use case の input data を返す。
     */
    public function inputData(): LoginInputDto
    {
        return new LoginInputDto(
            email: new AuthenticatedUserEmail((string) $this->validated('email')),
            password: (string) $this->validated('password'),
            remember: $this->boolean('remember'),
        );
    }
}
