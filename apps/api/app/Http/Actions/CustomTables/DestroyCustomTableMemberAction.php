<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\DeleteCustomTableMemberUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableMemberUserUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\DestroyCustomTableMemberRequest;
use App\Http\Responders\CustomTables\CustomTableMembersResponder;
use Illuminate\Http\JsonResponse;

final class DestroyCustomTableMemberAction
{
    public function __construct(
        private readonly DeleteCustomTableMemberUseCase $useCase,
        private readonly CustomTableMembersResponder $responder,
    ) {}

    public function __invoke(DestroyCustomTableMemberRequest $request, string $tableUuid, string $userUuid): JsonResponse
    {
        ($this->useCase)(new CustomTableUuid($tableUuid), new CustomTableMemberUserUuid($userUuid));

        return $this->responder->empty(HttpResponseCode::NO_CONTENT, 'Custom table member removed.');
    }
}
