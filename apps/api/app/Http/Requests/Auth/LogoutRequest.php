<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LogoutRequest extends FormRequest
{
    /**
     * logout request の認可可否を返す。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * logout request の validation rule を返す。
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
