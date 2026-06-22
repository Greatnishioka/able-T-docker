<?php

namespace App\Application\CustomTables\Dto;

use App\Domain\CustomTables\ValueObject\CustomTableMemberRole;
use App\Domain\CustomTables\ValueObject\CustomTableMemberUserUuid;

final readonly class UpsertCustomTableMemberInputDto
{
    public function __construct(
        public CustomTableMemberUserUuid $userUuid,
        public CustomTableMemberRole $role,
    ) {}

    /**
     * @param  array{user_uuid:string,role:string}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            new CustomTableMemberUserUuid($data['user_uuid']),
            new CustomTableMemberRole($data['role']),
        );
    }
}
