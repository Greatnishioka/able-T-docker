<?php

namespace App\Application\Dashboards\Dto;

use App\Domain\Dashboards\ValueObject\DashboardMemberRole;
use App\Domain\Dashboards\ValueObject\DashboardMemberUserUuid;

final readonly class UpsertDashboardMemberInputDto
{
    public function __construct(
        public DashboardMemberUserUuid $userUuid,
        public DashboardMemberRole $role,
    ) {}

    /**
     * @param  array{user_uuid:string,role:string}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            new DashboardMemberUserUuid($data['user_uuid']),
            new DashboardMemberRole($data['role']),
        );
    }
}
