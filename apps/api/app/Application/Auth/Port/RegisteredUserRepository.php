<?php

namespace App\Application\Auth\Port;

use App\Application\Auth\Dto\RegisterUserInputDto;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;

interface RegisteredUserRepository
{
    /**
     * user を作成し、email verification notification を送信する。
     */
    public function create(RegisterUserInputDto $input): AuthenticatedUserEntity;
}
