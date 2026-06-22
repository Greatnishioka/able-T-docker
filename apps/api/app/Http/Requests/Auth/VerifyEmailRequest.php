<?php

namespace App\Http\Requests\Auth;

use App\Application\Auth\Dto\VerifyEmailInputDto;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

final class VerifyEmailRequest extends FormRequest
{
    /**
     * email verification request の認可可否を返す。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * email verification request の validation rule を返す。
     *
     * signed URL の改ざん検証は route middleware に委ねる。
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer'],
            'hash' => ['required', 'string'],
        ];
    }

    /**
     * route parameter を validation 対象に含める。
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [
            ...parent::validationData(),
            'id' => $this->route('id'),
            'hash' => $this->route('hash'),
        ];
    }

    /**
     * email verification use case の input data を返す。
     *
     * @throws AuthorizationException
     */
    public function inputData(): VerifyEmailInputDto
    {
        try {
            $id = AuthenticatedUserId::create((string) $this->validated('id'));
        } catch (InvalidArgumentException) {
            throw new AuthorizationException;
        }

        return new VerifyEmailInputDto(
            id: $id,
            hash: (string) $this->validated('hash'),
        );
    }
}
