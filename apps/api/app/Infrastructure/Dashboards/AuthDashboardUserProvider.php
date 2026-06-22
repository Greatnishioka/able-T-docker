<?php

namespace App\Infrastructure\Dashboards;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Domain\Dashboards\ValueObject\DashboardUserId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

final class AuthDashboardUserProvider implements CurrentDashboardUserRepository
{
    /**
     * @throws AuthenticationException
     */
    public function currentUserId(): DashboardUserId
    {
        $userId = Auth::id();

        if (! is_int($userId) && ! is_string($userId)) {
            throw new AuthenticationException;
        }

        try {
            return DashboardUserId::create($userId);
        } catch (InvalidArgumentException) {
            throw new AuthenticationException;
        }
    }
}
