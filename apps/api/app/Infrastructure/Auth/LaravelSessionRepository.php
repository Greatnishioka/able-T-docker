<?php

namespace App\Infrastructure\Auth;

use App\Application\Auth\Port\SessionRepository;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

final class LaravelSessionRepository implements SessionRepository
{
    /**
     * session store を注入する。
     */
    public function __construct(
        private readonly Store $session,
    ) {}

    /**
     * email と password を検証し、成功時に session を確立して user id を返す。
     */
    public function attempt(AuthenticatedUserEmail $email, string $password, bool $remember): ?AuthenticatedUserId
    {
        $authenticated = Auth::attempt([
            'email' => $email->getValue(),
            'password' => $password,
        ], $remember);

        if (! $authenticated) {
            return null;
        }

        $this->session->regenerate();

        return $this->currentUserId();
    }

    /**
     * 指定 user id で session を確立する。
     */
    public function loginAs(AuthenticatedUserId $id): void
    {
        Auth::loginUsingId($id->getValue());
        $this->session->regenerate();
    }

    /**
     * session を破棄してログアウトする。
     */
    public function logout(): void
    {
        Auth::guard('web')->logout();
        $this->session->invalidate();
        $this->session->regenerateToken();
    }

    /**
     * session に保存されている認証済み user id を返す。未認証時は null を返す。
     */
    public function currentUserId(): ?AuthenticatedUserId
    {
        $id = Auth::id();

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        try {
            return AuthenticatedUserId::create($id);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
