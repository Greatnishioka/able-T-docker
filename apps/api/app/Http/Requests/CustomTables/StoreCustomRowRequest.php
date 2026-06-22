<?php

namespace App\Http\Requests\CustomTables;

use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class StoreCustomRowRequest extends FormRequest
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
            'values' => ['nullable', 'array'],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return [...parent::validationData(), 'tableUuid' => $this->route('tableUuid')];
    }

    /**
     * create row use case の input data を返す。
     */
    public function inputData(): CustomCellValuesInputDto
    {
        /** @var array{values?:array<string, string|int|float|bool|null>|null} $data */
        $data = $this->validated();

        return CustomCellValuesInputDto::fromValidated($data);
    }
}
