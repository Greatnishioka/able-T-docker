<?php

namespace App\Infrastructure\Auth;

use App\Application\Auth\Dto\RegisterUserInputDto;
use App\Application\Auth\Dto\SendEmailVerificationNotificationInputDto;
use App\Application\Auth\Dto\VerifyEmailInputDto;
use App\Application\Auth\Port\AuthenticatedUserRepository;
use App\Application\Auth\Port\EmailVerificationNotificationRepository;
use App\Application\Auth\Port\EmailVerificationRepository;
use App\Application\Auth\Port\RegisteredUserRepository;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class DbEloquentAuthenticatedUserInfrastructure implements AuthenticatedUserRepository, EmailVerificationNotificationRepository, EmailVerificationRepository, RegisteredUserRepository
{
    /**
     * Eloquent から認証済み user の Domain object を取得する。
     */
    public function findById(AuthenticatedUserId $id): ?AuthenticatedUserEntity
    {
        $user = User::query()->find($id->getValue());

        if (! $user instanceof User) {
            return null;
        }

        return new AuthenticatedUserEntity(
            id: new AuthenticatedUserId($user->id),
            userUuid: new AuthenticatedUserUuid($user->user_uuid),
            name: $user->name,
            email: new AuthenticatedUserEmail($user->email),
        );
    }

    /**
     * user を作成し、email verification notification を送信する。
     */
    public function create(RegisterUserInputDto $input): AuthenticatedUserEntity
    {
        $user = User::query()->create([
            'user_uuid' => (string) Str::uuid(),
            'name' => $input->name,
            'email' => $input->email->getValue(),
            'password' => Hash::make($input->password),
        ]);

        $user->sendEmailVerificationNotification();

        return new AuthenticatedUserEntity(
            id: new AuthenticatedUserId($user->id),
            userUuid: new AuthenticatedUserUuid($user->user_uuid),
            name: $user->name,
            email: new AuthenticatedUserEmail($user->email),
        );
    }

    /**
     * user の email verification hash を検証し、email を認証済みにする。
     */
    public function verify(VerifyEmailInputDto $input): bool
    {
        $user = User::query()->find($input->id->getValue());

        if (! $user instanceof User) {
            return false;
        }

        if (! hash_equals($input->hash, sha1($user->email))) {
            return false;
        }

        if ($user->hasVerifiedEmail()) {
            return true;
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return true;
    }

    /**
     * 未認証 user に email verification notification を送信する。
     */
    public function sendIfUnverified(SendEmailVerificationNotificationInputDto $input): bool
    {
        $user = User::query()->find($input->id->getValue());

        if (! $user instanceof User || $user->hasVerifiedEmail()) {
            return false;
        }

        $user->sendEmailVerificationNotification();

        return true;
    }
}
