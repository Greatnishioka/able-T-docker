<?php

namespace App\Http\Requests\CustomTables;

use App\Application\CustomTables\Dto\CreateCustomTableInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class StoreCustomTableRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * create table use case の input data を返す。
     */
    public function inputData(): CreateCustomTableInputDto
    {
        /** @var array{name:string,description?:string|null} $data */
        $data = $this->validated();

        return CreateCustomTableInputDto::fromValidated($data);
    }
}
