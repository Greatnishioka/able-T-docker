<?php

namespace App\Http\Responders\Dashboards;

use App\Domain\Dashboards\Entity\DashboardMemberEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Dashboards\DashboardMembersResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class DashboardMembersResponder extends BaseResponder
{
    public function __construct(private readonly DashboardMembersResources $resources) {}

    /**
     * @param  list<DashboardMemberEntity>  $members
     */
    public function list(HttpResponseCode $code, string $message, array $members): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeListResponse($message, $members));
    }

    public function member(HttpResponseCode $code, string $message, DashboardMemberEntity $member): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeMemberResponse($message, $member));
    }

    public function empty(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeEmptyResponse($message));
    }

    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
