<?php

namespace App\Http\Requests\CustomTables;

use App\Application\CustomTables\Dto\CustomCellValueInputDto;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCustomCellRequest extends FormRequest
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
            'columnUuid' => ['required', 'uuid'],
            'value' => [
                'present',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value) || is_object($value)) {
                        $fail('The '.$attribute.' field must be a scalar value or null.');
                    }
                },
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return [
            ...parent::validationData(),
            'tableUuid' => $this->route('tableUuid'),
            'rowUuid' => $this->route('rowUuid'),
            'columnUuid' => $this->route('columnUuid'),
        ];
    }

    /**
     * update cell use case の input data を返す。
     */
    public function inputData(): CustomCellValueInputDto
    {
        /** @var array{value:string|int|float|bool|null} $data */
        $data = $this->validated();

        return CustomCellValueInputDto::fromValidated($data);
    }
}
