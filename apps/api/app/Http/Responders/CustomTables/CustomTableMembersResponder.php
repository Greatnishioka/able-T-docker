<?php

namespace App\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableMemberEntity;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\CustomTableMembersResources;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

final class CustomTableMembersResponder extends BaseResponder
{
    public function __construct(private readonly CustomTableMembersResources $resources) {}

    /**
     * @param  list<CustomTableMemberEntity>  $members
     */
    public function list(HttpResponseCode $code, string $message, array $members): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeListResponse($message, $members));
    }

    public function member(HttpResponseCode $code, string $message, CustomTableMemberEntity $member): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeMemberResponse($message, $member));
    }

    public function empty(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, $this->resources->makeEmptyResponse($message));
    }

    /**
     * Custom table member 操作の error response を生成する。
     */
    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
