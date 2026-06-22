<?php

namespace App\Http\Resources\Auth;

use App\Domain\Auth\Entity\AuthenticatedUserEntity;

final class UserResources
{
    /**
     * 認証済み user 情報の JSON response を返す。
     *
     * @return array{
     *     message: string,
     *     data: array{
     *         user: array{
     *             user_uuid: string,
     *             name: string,
     *             email: string
     *         }
     *     }
     * }
     */
    public function makeResponse(string $message, AuthenticatedUserEntity $entity): array
    {
        return ['message' => $message,
            'data' => [
                'user' => [
                    'user_uuid' => $entity->userUuid->getValue(),
                    'name' => $entity->name,
                    'email' => $entity->email->getValue(),
                ],
            ],
        ];
    }
}
