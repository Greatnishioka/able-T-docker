<?php

namespace App\Domain\Sample\Entity;

/**
 * Domain Entity が App\Domain\Common\Entity\Entity interface を実装していない違反 fixture。
 * DomainEntityMustImplementEntityInterfaceRule の検証対象として使用される。
 */
final readonly class EntityWithoutInterface
{
    public function __construct(
        public string $id,
    ) {}
}
