<?php

namespace App\Http\Requests\CustomTables;

use App\Application\CustomTables\Dto\UpdateCustomColumnInputDto;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCustomColumnRequest extends FormRequest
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
            'columnUuid' => ['required', 'uuid'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string'],
            'default_value' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_required' => ['sometimes', 'boolean'],
            'options' => ['sometimes', 'array'],
            'options.*.label' => ['required_with:options', 'string', 'max:255'],
            'options.*.value' => ['required_with:options', 'string', 'max:255'],
            'options.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'constraints' => ['sometimes', 'array'],
            'constraints.*.code' => ['required_with:constraints', 'string', 'max:255'],
            'constraints.*.parameters' => ['nullable', 'array'],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return [
            ...parent::validationData(),
            'tableUuid' => $this->route('tableUuid'),
            'columnUuid' => $this->route('columnUuid'),
        ];
    }

    /**
     * update column use case の input data を返す。
     *
     * @throws CustomTableValidationException
     */
    public function inputData(): UpdateCustomColumnInputDto
    {
        /** @var array{name?:string,type?:string,default_value?:string|null,sort_order?:int|null,is_required?:bool|null,options?:list<array{label:string,value:string,sort_order?:int|null}>|null,constraints?:list<array{code:string,parameters?:array<string,mixed>|null}>|null} $data */
        $data = $this->validated();

        return UpdateCustomColumnInputDto::fromValidated($data);
    }
}
