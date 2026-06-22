<?php

namespace App\Infrastructure\CustomTables;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Domain\CustomTables\ValueObject\CustomTableUserId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

final class AuthCustomTableUserProvider implements CurrentCustomTableUserRepository
{
    /**
     * @throws AuthenticationException
     */
    public function currentUserId(): CustomTableUserId
    {
        $userId = Auth::id();

        if (! is_int($userId) && ! is_string($userId)) {
            throw new AuthenticationException;
        }

        try {
            return CustomTableUserId::create($userId);
        } catch (InvalidArgumentException) {
            throw new AuthenticationException;
        }
    }
}
