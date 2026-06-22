<?php

namespace App\Http\Resources\Dashboards;

use App\Domain\Dashboards\Entity\DashboardMemberEntity;

final class DashboardMembersResources
{
    /**
     * @param  list<DashboardMemberEntity>  $members
     * @return array{message:string,data:array{dashboard_members:list<array{user_uuid:string,role:string}>}}
     */
    public function makeListResponse(string $message, array $members): array
    {
        return [
            'message' => $message,
            'data' => [
                'dashboard_members' => array_map(static fn (DashboardMemberEntity $member): array => [
                    'user_uuid' => $member->userUuid->getValue(),
                    'role' => $member->role->getValue(),
                ], $members),
            ],
        ];
    }

    /**
     * @return array{message:string,data:array{dashboard_member:array{user_uuid:string,role:string}}}
     */
    public function makeMemberResponse(string $message, DashboardMemberEntity $member): array
    {
        return [
            'message' => $message,
            'data' => [
                'dashboard_member' => [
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
