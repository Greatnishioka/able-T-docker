<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\UpsertCustomTableMemberUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\UpsertCustomTableMemberRequest;
use App\Http\Responders\CustomTables\CustomTableMembersResponder;
use Illuminate\Http\JsonResponse;

final class UpsertCustomTableMemberAction
{
    public function __construct(
        private readonly UpsertCustomTableMemberUseCase $useCase,
        private readonly CustomTableMembersResponder $responder,
    ) {}

    public function __invoke(UpsertCustomTableMemberRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->member(HttpResponseCode::OK, 'Custom table member saved.', ($this->useCase)(new CustomTableUuid($tableUuid), $request->inputData()));
    }
}
