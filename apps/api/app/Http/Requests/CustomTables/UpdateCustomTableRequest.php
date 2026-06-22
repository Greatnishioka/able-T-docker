<?php

namespace App\Http\Requests\CustomTables;

use App\Application\CustomTables\Dto\UpdateCustomTableInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCustomTableRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return [...parent::validationData(), 'tableUuid' => $this->route('tableUuid')];
    }

    /**
     * update table use case の input data を返す。
     */
    public function inputData(): UpdateCustomTableInputDto
    {
        /** @var array{name?:string,description?:string|null} $data */
        $data = $this->validated();

        return UpdateCustomTableInputDto::fromValidated($data);
    }
}
