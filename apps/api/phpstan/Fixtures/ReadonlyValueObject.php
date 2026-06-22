<?php

namespace App\Domain\Sample\ValueObject;

/**
 * Domain ValueObject が readonly modifier を持つ合致 fixture。
 * DomainValueObjectMustBeReadonlyRule が誤検知しないことを確認するために使用される。
 */
final readonly class ReadonlyValueObject
{
    public function __construct(
        public string $value,
    ) {}
}
