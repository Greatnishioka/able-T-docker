<?php

namespace App\Http\Actions\CustomTables;

use App\Application\CustomTables\UseCase\ListCustomTableMembersUseCase;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\CustomTables\IndexCustomTableMembersRequest;
use App\Http\Responders\CustomTables\CustomTableMembersResponder;
use Illuminate\Http\JsonResponse;

final class IndexCustomTableMembersAction
{
    public function __construct(
        private readonly ListCustomTableMembersUseCase $useCase,
        private readonly CustomTableMembersResponder $responder,
    ) {}

    public function __invoke(IndexCustomTableMembersRequest $request, string $tableUuid): JsonResponse
    {
        return $this->responder->list(HttpResponseCode::OK, 'Custom table members retrieved.', ($this->useCase)(new CustomTableUuid($tableUuid)));
    }
}
