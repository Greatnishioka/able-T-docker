<?php

namespace App\Http\Requests\CustomTables;

use Illuminate\Foundation\Http\FormRequest;

final class DestroyCustomRowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['tableUuid' => ['required', 'uuid'], 'rowUuid' => ['required', 'uuid']];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return [...parent::validationData(), 'tableUuid' => $this->route('tableUuid'), 'rowUuid' => $this->route('rowUuid')];
    }
}
