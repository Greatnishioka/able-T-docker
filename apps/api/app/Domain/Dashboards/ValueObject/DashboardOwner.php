<?php

namespace App\Domain\Dashboards\ValueObject;

final readonly class DashboardOwner
{
    /**
     * dashboard の owner を表す。identity は user uuid で、name / email は表示用属性。
     */
    public function __construct(
        public DashboardMemberUserUuid $userUuid,
        public ?string $name,
        public ?string $email,
    ) {}
}
