<?php

namespace App\Domain\Sample\ValueObject;

/**
 * Domain ValueObject が readonly modifier を持たない違反 fixture。
 * DomainValueObjectMustBeReadonlyRule の検証対象として使用される。PHPStan paths 外に配置するため
 * `composer lint` の対象にはならない。
 */
final class NonReadonlyValueObject
{
    public function __construct(
        public string $value,
    ) {}
}
