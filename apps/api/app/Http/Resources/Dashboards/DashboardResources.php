<?php

namespace App\Http\Resources\Dashboards;

use App\Domain\Dashboards\Entity\DashboardEntity;
use App\Domain\Dashboards\Entity\DashboardOverviewEntity;

final class DashboardResources
{
    /**
     * @return array{message:string,data:array{dashboard:array{dashboard_uuid:string,name:string|null,description:string|null,visibility:string,role:string,owner:array{user_uuid:string,name:string|null,email:string|null}|null,share_token:string|null,created_at:string|null,updated_at:string|null}}}
     */
    public function makeResponse(string $message, DashboardEntity $dashboard): array
    {
        return [
            'message' => $message,
            'data' => ['dashboard' => [
                'dashboard_uuid' => $dashboard->dashboardUuid->getValue(),
                'name' => $dashboard->name,
                'description' => $dashboard->description,
                'visibility' => $dashboard->visibility->getValue(),
                'role' => $dashboard->role->getValue(),
                'owner' => $dashboard->owner === null ? null : [
                    'user_uuid' => $dashboard->owner->userUuid->getValue(),
                    'name' => $dashboard->owner->name,
                    'email' => $dashboard->owner->email,
                ],
                'share_token' => $dashboard->shareToken?->getValue(),
                'created_at' => $dashboard->createdAt,
                'updated_at' => $dashboard->updatedAt,
            ]],
        ];
    }

    /**
     * @param  list<DashboardOverviewEntity>  $dashboards
     * @return array{message:string,data:array{dashboards:list<array{dashboard_uuid:string,name:string|null,description:string|null,visibility:string,role:string,owner:array{user_uuid:string,name:string|null,email:string|null}|null,member_count:int,created_at:string|null,updated_at:string|null}>}}
     */
    public function makeListResponse(string $message, array $dashboards): array
    {
        return [
            'message' => $message,
            'data' => ['dashboards' => array_map(static fn (DashboardOverviewEntity $dashboard): array => [
                'dashboard_uuid' => $dashboard->dashboardUuid->getValue(),
                'name' => $dashboard->name,
                'description' => $dashboard->description,
                'visibility' => $dashboard->visibility->getValue(),
                'role' => $dashboard->role->getValue(),
                'owner' => $dashboard->owner === null ? null : [
                    'user_uuid' => $dashboard->owner->userUuid->getValue(),
                    'name' => $dashboard->owner->name,
                    'email' => $dashboard->owner->email,
                ],
                'member_count' => $dashboard->memberCount,
                'created_at' => $dashboard->createdAt,
                'updated_at' => $dashboard->updatedAt,
            ], $dashboards)],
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
