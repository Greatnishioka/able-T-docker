<?php

namespace App\Domain\Sample\Entity;

use App\Domain\Common\Entity\Entity;

/**
 * Domain Entity が App\Domain\Common\Entity\Entity interface を実装している合致 fixture。
 * DomainEntityMustImplementEntityInterfaceRule が誤検知しないことを確認するために使用される。
 */
final readonly class EntityWithInterface implements Entity
{
    public function __construct(
        public string $id,
    ) {}
}
