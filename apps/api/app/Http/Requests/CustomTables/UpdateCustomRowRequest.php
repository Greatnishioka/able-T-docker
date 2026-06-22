<?php

namespace App\Http\Requests\CustomTables;

use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCustomRowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tableUuid' => ['required', 'uuid'],
            'rowUuid' => ['required', 'uuid'],
            'values' => ['required', 'array'],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return [
            ...parent::validationData(),
            'tableUuid' => $this->route('tableUuid'),
            'rowUuid' => $this->route('rowUuid'),
        ];
    }

    /**
     * update row use case の input data を返す。
     */
    public function inputData(): CustomCellValuesInputDto
    {
        /** @var array{values:array<string, string|int|float|bool|null>} $data */
        $data = $this->validated();

        return CustomCellValuesInputDto::fromValidated($data);
    }
}
