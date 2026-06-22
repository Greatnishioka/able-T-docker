<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableMemberEntity;

final class CustomTableMembersResources
{
    /**
     * @param  list<CustomTableMemberEntity>  $members
     * @return array{message:string,data:array{custom_table_members:list<array{user_uuid:string,role:string}>}}
     */
    public function makeListResponse(string $message, array $members): array
    {
        return [
            'message' => $message,
            'data' => [
                'custom_table_members' => array_map(static fn (CustomTableMemberEntity $member): array => [
                    'user_uuid' => $member->userUuid->getValue(),
                    'role' => $member->role->getValue(),
                ], $members),
            ],
        ];
    }

    /**
     * @return array{message:string,data:array{custom_table_member:array{user_uuid:string,role:string}}}
     */
    public function makeMemberResponse(string $message, CustomTableMemberEntity $member): array
    {
        return [
            'message' => $message,
            'data' => [
                'custom_table_member' => [
                    'user_uuid' => $member->userUuid->getValue(),
                    'role' => $member->role->getValue(),
                ],
            ],
        ];
    }

    /**
     * @return array{message:string,data:array<string, never>}
     */
    public function makeEmptyResponse(string $message): array
    {
        return ['message' => $message, 'data' => []];
    }
}
